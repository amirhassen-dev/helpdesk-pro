<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\ToggleStatusRequest;
use App\Http\Requests\Admin\UpdateAdminUserRequest;
use App\Http\Resources\UserResource;
use App\Models\AgentProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminUserController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->with(['department', 'customerOrganization', 'agentProfile'])
            ->orderByDesc('created_at');

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        if ($userType = $request->query('user_type')) {
            $query->where('user_type', $userType);
        }

        $rawActive = $request->query('is_active');
        if ($rawActive !== null && $rawActive !== '') {
            $activeFilter = filter_var($rawActive, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($activeFilter !== null) {
                $query->where('is_active', $activeFilter);
            }
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = $query->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            UserResource::collection($paginator->items()),
            'Users retrieved successfully.'
        );
    }

    public function store(StoreAdminUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => $data['role'],
                'user_type' => $data['user_type'],
                'department_id' => $data['user_type'] === 'internal' ? ($data['department_id'] ?? null) : null,
                'customer_organization_id' => $data['user_type'] === 'external'
                    ? ($data['customer_organization_id'] ?? null)
                    : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if ($user->role === 'agent') {
                AgentProfile::create([
                    'user_id' => $user->id,
                    'specialization_title' => 'General Support Specialist',
                    'skill_level' => 'mid',
                    'max_active_tickets' => 5,
                    'is_available' => true,
                ]);
            }

            return $user;
        });

        $user->load(['department', 'customerOrganization', 'agentProfile']);

        return $this->successResponse(
            new UserResource($user),
            'User created successfully.',
            201
        );
    }

    public function update(UpdateAdminUserRequest $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $data = $request->validated();
        $isSelf = (int) $user->id === (int) $request->user()->id;

        if ($isSelf && $data['role'] !== 'admin') {
            return $this->errorResponse('You cannot change your own admin role.', 422);
        }

        if ($isSelf && array_key_exists('is_active', $data) && $data['is_active'] !== null && ! (bool) $data['is_active']) {
            return $this->errorResponse('You cannot deactivate your own account.', 422);
        }

        DB::transaction(function () use ($user, $data): void {
            $updates = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => $data['role'],
                'user_type' => $data['user_type'],
                'department_id' => $data['user_type'] === 'internal' ? ($data['department_id'] ?? null) : null,
                'customer_organization_id' => $data['user_type'] === 'external'
                    ? ($data['customer_organization_id'] ?? null)
                    : null,
            ];

            if (array_key_exists('is_active', $data) && $data['is_active'] !== null) {
                $updates['is_active'] = (bool) $data['is_active'];
            }

            if (! empty($data['password'])) {
                $updates['password'] = $data['password'];
            }

            $user->update($updates);

            if ($user->role === 'agent' && ! $user->agentProfile()->exists()) {
                AgentProfile::create([
                    'user_id' => $user->id,
                    'specialization_title' => 'General Support Specialist',
                    'skill_level' => 'mid',
                    'max_active_tickets' => 5,
                    'is_available' => true,
                ]);
            }

            if (! $user->is_active) {
                $user->tokens()->delete();
            }
        });

        $user->load(['department', 'customerOrganization', 'agentProfile']);

        return $this->successResponse(
            new UserResource($user),
            'User updated successfully.'
        );
    }

    public function toggleStatus(ToggleStatusRequest $request, int $id): JsonResponse
    {
        $user = User::with(['department', 'customerOrganization', 'agentProfile'])->findOrFail($id);
        $validated = $request->validated();

        $nextActive = array_key_exists('is_active', $validated) && $validated['is_active'] !== null
            ? (bool) $validated['is_active']
            : ! $user->is_active;

        if ((int) $user->id === (int) $request->user()->id && ! $nextActive) {
            return $this->errorResponse('You cannot deactivate your own account.', 422);
        }

        $user->update(['is_active' => $nextActive]);

        if (! $nextActive) {
            $user->tokens()->delete();
        }

        return $this->successResponse(
            new UserResource($user),
            $nextActive ? 'User activated successfully.' : 'User deactivated successfully.'
        );
    }
}
