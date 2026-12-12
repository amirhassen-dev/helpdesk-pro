<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\WorkLogs\StoreWorkLogRequest;
use App\Http\Resources\WorkLogResource;
use App\Models\Ticket;
use App\Models\WorkLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class WorkLogController extends Controller
{
    use ApiResponse;

    public function index(int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        $logs = WorkLog::where('ticket_id', $ticket->id)
            ->with('user')
            ->latest('id')
            ->get();

        return $this->successResponse([
            'items' => WorkLogResource::collection($logs),
            'total_time_spent_minutes' => (int) $logs->sum('time_spent_minutes'),
        ], 'Work logs retrieved successfully.');
    }

    public function store(StoreWorkLogRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        $data = $request->validated();

        $workLog = WorkLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'work_description' => $data['work_description'],
            'work_type' => $data['work_type'],
            'time_spent_minutes' => (int) $data['time_spent_minutes'],
        ]);

        $workLog->load('user');

        return $this->successResponse(
            new WorkLogResource($workLog),
            'Work log added successfully.',
            201
        );
    }
}
