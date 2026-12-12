<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDepartmentRequest;
use App\Http\Requests\Admin\ToggleStatusRequest;
use App\Http\Requests\Admin\UpdateDepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDepartmentController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Department::query()
            ->withCount('users')
            ->orderBy('name');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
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
                DepartmentResource::collection($paginator->items()),
                'Departments retrieved successfully.'
            );
        }

        return $this->successResponse(
            DepartmentResource::collection($query->get()),
            'Departments retrieved successfully.'
        );
    }

    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();

        $department = Department::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $department->loadCount('users');

        return $this->successResponse(
            new DepartmentResource($department),
            'Department created successfully.',
            201
        );
    }

    public function update(UpdateDepartmentRequest $request, int $id): JsonResponse
    {
        $department = Department::findOrFail($id);
        $data = $request->validated();

        $department->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => array_key_exists('is_active', $data) && $data['is_active'] !== null
                ? (bool) $data['is_active']
                : $department->is_active,
        ]);

        $department->loadCount('users');

        return $this->successResponse(
            new DepartmentResource($department),
            'Department updated successfully.'
        );
    }

    public function toggleStatus(ToggleStatusRequest $request, int $id): JsonResponse
    {
        $department = Department::findOrFail($id);
        $validated = $request->validated();

        $nextActive = array_key_exists('is_active', $validated) && $validated['is_active'] !== null
            ? (bool) $validated['is_active']
            : ! $department->is_active;

        $department->update(['is_active' => $nextActive]);
        $department->loadCount('users');

        return $this->successResponse(
            new DepartmentResource($department),
            $nextActive ? 'Department activated successfully.' : 'Department deactivated successfully.'
        );
    }
}
