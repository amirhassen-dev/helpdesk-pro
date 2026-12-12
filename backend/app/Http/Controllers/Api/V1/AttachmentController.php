<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attachments\StoreAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    use ApiResponse;

    public function index(int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('view', $ticket);

        $attachments = Attachment::where('ticket_id', $ticket->id)
            ->with('user')
            ->latest('id')
            ->get();

        return $this->successResponse(
            AttachmentResource::collection($attachments),
            'Attachments retrieved successfully.'
        );
    }

    public function store(StoreAttachmentRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('view', $ticket);

        if ($ticket->status === 'closed') {
            return $this->errorResponse('Cannot upload attachments to a closed ticket.', 422);
        }

        $file = $request->file('file');
        $path = $file->store('ticket_attachments', 'local');

        try {
            $attachment = Attachment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $request->user()->id,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'file_size' => (int) $file->getSize(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        $attachment->load('user');

        return $this->successResponse(
            new AttachmentResource($attachment),
            'Attachment uploaded successfully.',
            201
        );
    }

    public function download(int $id): StreamedResponse|JsonResponse
    {
        $attachment = Attachment::with('ticket')->findOrFail($id);

        Gate::authorize('view', $attachment->ticket);

        if (! $attachment->file_path || ! Storage::disk('local')->exists($attachment->file_path)) {
            return $this->errorResponse('Attachment file not found.', 404);
        }

        return Storage::disk('local')->download($attachment->file_path, $attachment->file_name);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $attachment = Attachment::with('ticket')->findOrFail($id);
        $user = $request->user();

        $isAdmin = $user->role === 'admin';
        $isUploader = (int) $attachment->user_id === (int) $user->id;

        if (! $isAdmin && ! $isUploader) {
            return $this->errorResponse('Forbidden. You cannot delete this attachment.', 403);
        }

        if (! $isAdmin && $attachment->ticket->status === 'closed') {
            return $this->errorResponse('Cannot delete attachments from a closed ticket.', 422);
        }

        if ($attachment->file_path) {
            Storage::disk('local')->delete($attachment->file_path);
        }

        $attachment->delete();

        return $this->successResponse(null, 'Attachment deleted successfully.');
    }
}
