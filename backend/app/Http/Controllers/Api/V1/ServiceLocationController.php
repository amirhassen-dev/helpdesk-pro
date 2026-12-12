<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceLocations\StoreServiceLocationRequest;
use App\Http\Requests\ServiceLocations\UpdateServiceLocationRequest;
use App\Http\Resources\ServiceLocationResource;
use App\Models\ServiceLocation;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ServiceLocationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $locations = ServiceLocation::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return $this->successResponse(
            ServiceLocationResource::collection($locations),
            'Service locations retrieved successfully.'
        );
    }

    public function store(StoreServiceLocationRequest $request): JsonResponse
    {
        $location = ServiceLocation::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return $this->successResponse(
            new ServiceLocationResource($location),
            'Service location created successfully.',
            201
        );
    }

    public function update(UpdateServiceLocationRequest $request, int $id): JsonResponse
    {
        $location = ServiceLocation::findOrFail($id);
        $user = $request->user();

        if ((int) $location->user_id !== (int) $user->id && $user->role !== 'admin') {
            return $this->errorResponse('Forbidden. You do not own this service location.', 403);
        }

        $location->update($request->validated());

        return $this->successResponse(
            new ServiceLocationResource($location),
            'Service location updated successfully.'
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $location = ServiceLocation::findOrFail($id);
        $user = $request->user();

        if ((int) $location->user_id !== (int) $user->id && $user->role !== 'admin') {
            return $this->errorResponse('Forbidden. You do not own this service location.', 403);
        }

        if ($location->appointments()->exists()) {
            return $this->errorResponse(
                'Cannot delete a service location linked to existing appointments.',
                422
            );
        }

        $location->delete();

        return $this->successResponse(null, 'Service location deleted successfully.');
    }

    public function requesterLocations(int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        $locations = ServiceLocation::where('user_id', $ticket->requester_id)
            ->latest()
            ->get();

        return $this->successResponse(
            ServiceLocationResource::collection($locations),
            'Requester service locations retrieved successfully.'
        );
    }
}
