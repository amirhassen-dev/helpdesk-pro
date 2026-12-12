<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\StoreCallLogRequest;
use App\Http\Resources\CallLogResource;
use App\Models\CallLog;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CallLogController extends Controller
{
    use ApiResponse;

    public function index(int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        $callLogs = CallLog::where('ticket_id', $ticket->id)
            ->with('user')
            ->latest('called_at')
            ->latest('id')
            ->get();

        return $this->successResponse(
            CallLogResource::collection($callLogs),
            'Call logs retrieved successfully.'
        );
    }

    public function store(StoreCallLogRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        $data = $request->validated();

        $callLog = CallLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'phone_number' => $data['phone_number'],
            'call_purpose' => $data['call_purpose'],
            'call_summary' => $data['call_summary'],
            'called_at' => $data['called_at'] ?? now(),
        ]);

        $callLog->load('user');

        return $this->successResponse(
            new CallLogResource($callLog),
            'Phone call logged successfully.',
            201
        );
    }
}
