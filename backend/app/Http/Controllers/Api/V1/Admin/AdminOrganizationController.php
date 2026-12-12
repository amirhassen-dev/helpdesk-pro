<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrganizationRequest;
use App\Http\Requests\Admin\ToggleStatusRequest;
use App\Http\Requests\Admin\UpdateOrganizationRequest;
use App\Http\Resources\CustomerOrganizationResource;
use App\Models\CustomerOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOrganizationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = CustomerOrganization::query()
            ->withCount(['users', 'tickets'])
            ->orderBy('organization_name');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($sub) use ($search): void {
                $sub->where('organization_name', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%")
                    ->orWhere('contact_phone', 'like', "%{$search}%");
            });
        }

        $rawActive = $request->query('is_active');
        if ($rawActive !== null && $rawActive !== '') {
            $activeFilter = filter_var($rawActive, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($activeFilter !== null) {
                $query->where('is_active', $activeFilter);
            }
        }

        if ($request->has('page') || $request->has('per_page')) {
            $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
            $paginator = $query->paginate($perPage);

            return $this->paginatedResponse(
                $paginator,
                CustomerOrganizationResource::collection($paginator->items()),
                'Customer organizations retrieved successfully.'
            );
        }

        return $this->successResponse(
            CustomerOrganizationResource::collection($query->get()),
            'Customer organizations retrieved successfully.'
        );
    }

    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $organization = CustomerOrganization::create([
            'organization_name' => $data['organization_name'],
            'contact_email' => $data['contact_email'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'address' => $data['address'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $organization->loadCount(['users', 'tickets']);

        return $this->successResponse(
            new CustomerOrganizationResource($organization),
            'Customer organization created successfully.',
            201
        );
    }

    public function update(UpdateOrganizationRequest $request, int $id): JsonResponse
    {
        $organization = CustomerOrganization::findOrFail($id);
        $data = $request->validated();

        $organization->update([
            'organization_name' => $data['organization_name'],
            'contact_email' => $data['contact_email'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'address' => $data['address'] ?? null,
            'is_active' => array_key_exists('is_active', $data) && $data['is_active'] !== null
                ? (bool) $data['is_active']
                : $organization->is_active,
        ]);

        $organization->loadCount(['users', 'tickets']);

        return $this->successResponse(
            new CustomerOrganizationResource($organization),
            'Customer organization updated successfully.'
        );
    }

    public function toggleStatus(ToggleStatusRequest $request, int $id): JsonResponse
    {
        $organization = CustomerOrganization::findOrFail($id);
        $validated = $request->validated();

        $nextActive = array_key_exists('is_active', $validated) && $validated['is_active'] !== null
            ? (bool) $validated['is_active']
            : ! $organization->is_active;

        $organization->update(['is_active' => $nextActive]);
        $organization->loadCount(['users', 'tickets']);

        return $this->successResponse(
            new CustomerOrganizationResource($organization),
            $nextActive
                ? 'Customer organization activated successfully.'
                : 'Customer organization deactivated successfully.'
        );
    }
}
