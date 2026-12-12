<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\StoreCommentRequest;
use App\Http\Requests\Comments\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    use ApiResponse;

    public function index(Request $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('view', $ticket);

        $query = Comment::where('ticket_id', $ticket->id)
            ->with('user')
            ->oldest('id');

        if ($request->user()->role === 'requester') {
            $query->where('is_internal', false);
        }

        return $this->successResponse(
            CommentResource::collection($query->get()),
            'Comments retrieved successfully.'
        );
    }

    public function store(StoreCommentRequest $request, NotificationService $notifications, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('view', $ticket);

        if ($ticket->status === 'closed') {
            return $this->errorResponse('Cannot add comments to a closed ticket.', 422);
        }

        $user = $request->user();
        $data = $request->validated();

        // Security rule: Requesters can never create internal notes
        $isInternal = $user->role === 'requester'
            ? false
            : (bool) ($data['is_internal'] ?? false);

        $comment = Comment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => $data['message'],
            'is_internal' => $isInternal,
        ]);

        $comment->load('user');

        $notifications->notifyPublicComment($comment, $user);

        return $this->successResponse(
            new CommentResource($comment),
            'Comment added successfully.',
            201
        );
    }

    public function update(UpdateCommentRequest $request, int $id): JsonResponse
    {
        $comment = Comment::with('ticket')->findOrFail($id);
        $user = $request->user();

        if ((int) $comment->user_id !== (int) $user->id && $user->role !== 'admin') {
            return $this->errorResponse('Forbidden. You cannot edit this comment.', 403);
        }

        if ($comment->ticket->status === 'closed') {
            return $this->errorResponse('Cannot edit comments on a closed ticket.', 422);
        }

        $comment->update([
            'message' => $request->validated('message'),
        ]);

        $comment->load('user');

        return $this->successResponse(
            new CommentResource($comment),
            'Comment updated successfully.'
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $comment = Comment::with('ticket')->findOrFail($id);
        $user = $request->user();

        if ((int) $comment->user_id !== (int) $user->id && $user->role !== 'admin') {
            return $this->errorResponse('Forbidden. You cannot delete this comment.', 403);
        }

        if ($comment->ticket->status === 'closed') {
            return $this->errorResponse('Cannot delete comments on a closed ticket.', 422);
        }

        $comment->delete();

        return $this->successResponse(null, 'Comment deleted successfully.');
    }
}
