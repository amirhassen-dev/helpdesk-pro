<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MatchingAgentsRequest;
use App\Http\Requests\Admin\StoreAgentRequest;
use App\Http\Requests\Admin\ToggleAgentAvailabilityRequest;
use App\Http\Requests\Admin\UpdateAgentRequest;
use App\Http\Resources\AgentResource;
use App\Models\AgentProfile;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminAgentController extends Controller
{
    use ApiResponse;

    private const INACTIVE_TICKET_STATUSES = ['resolved', 'closed', 'cancelled'];

    private function agentBaseQuery(): Builder
    {
        return User::query()
            ->where('role', 'agent')
            ->with(['agentProfile', 'categories'])
            ->withCount([
                'assignedTickets as active_tickets_count' => fn (Builder $query) => $query->whereNotIn(
                    'status',
                    self::INACTIVE_TICKET_STATUSES
                ),
            ]);
    }

    public function index(): JsonResponse
    {
        $agents = $this->agentBaseQuery()
            ->orderBy('name')
            ->get();

        return $this->successResponse(
            AgentResource::collection($agents),
            'Agents retrieved successfully.'
        );
    }

    public function store(StoreAgentRequest $request): JsonResponse
    {
        $data = $request->validated();

        $agent = DB::transaction(function () use ($data): User {
            $departmentId = $data['department_id']
                ?? Department::whereIn('name', ['IT', 'IT Infrastructure'])->value('id')
                ?? Department::value('id');

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => 'agent',
                'user_type' => 'internal',
                'department_id' => $departmentId,
                'customer_organization_id' => null,
                'is_active' => true,
            ]);

            AgentProfile::create([
                'user_id' => $user->id,
                'specialization_title' => $data['specialization_title'],
                'skill_level' => $data['skill_level'],
                'max_active_tickets' => (int) $data['max_active_tickets'],
                'is_available' => (bool) ($data['is_available'] ?? true),
            ]);

            $user->categories()->sync($data['category_ids']);

            return $user;
        });

        $agent = $this->agentBaseQuery()->findOrFail($agent->id);

        return $this->successResponse(
            new AgentResource($agent),
            'Agent created successfully.',
            201
        );
    }

    public function update(UpdateAgentRequest $request, int $id): JsonResponse
    {
        $agent = User::where('role', 'agent')->findOrFail($id);
        $data = $request->validated();

        DB::transaction(function () use ($agent, $data): void {
            $userUpdates = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ];

            if (array_key_exists('department_id', $data)) {
                $userUpdates['department_id'] = $data['department_id'];
            }

            if (array_key_exists('is_active', $data) && $data['is_active'] !== null) {
                $userUpdates['is_active'] = (bool) $data['is_active'];
            }

            if (! empty($data['password'])) {
                $userUpdates['password'] = $data['password'];
            }

            $agent->update($userUpdates);

            $profile = $agent->agentProfile;
            $profileUpdates = [
                'specialization_title' => $data['specialization_title'],
                'skill_level' => $data['skill_level'],
                'max_active_tickets' => (int) $data['max_active_tickets'],
                'is_available' => array_key_exists('is_available', $data) && $data['is_available'] !== null
                    ? (bool) $data['is_available']
                    : ($profile?->is_available ?? true),
            ];

            $agent->agentProfile()->updateOrCreate(
                ['user_id' => $agent->id],
                $profileUpdates
            );

            $agent->categories()->sync($data['category_ids']);
        });

        $updated = $this->agentBaseQuery()->findOrFail($agent->id);

        return $this->successResponse(
            new AgentResource($updated),
            'Agent updated successfully.'
        );
    }

    public function toggleAvailability(ToggleAgentAvailabilityRequest $request, int $id): JsonResponse
    {
        $agent = User::where('role', 'agent')->with('agentProfile')->findOrFail($id);
        $data = $request->validated();

        DB::transaction(function () use ($agent, $data): void {
            $hasExplicitAvailable = array_key_exists('is_available', $data) && $data['is_available'] !== null;
            $hasExplicitActive = array_key_exists('is_active', $data) && $data['is_active'] !== null;

            if ($hasExplicitActive || ($data['field'] ?? null) === 'is_active') {
                $agent->update([
                    'is_active' => $hasExplicitActive ? (bool) $data['is_active'] : ! $agent->is_active,
                ]);
            }

            if ($hasExplicitAvailable || (! $hasExplicitActive && ($data['field'] ?? 'is_available') === 'is_available')) {
                $currentAvailable = (bool) ($agent->agentProfile?->is_available ?? true);
                $nextAvailable = $hasExplicitAvailable ? (bool) $data['is_available'] : ! $currentAvailable;

                $agent->agentProfile()->updateOrCreate(
                    ['user_id' => $agent->id],
                    [
                        'specialization_title' => $agent->agentProfile?->specialization_title ?? 'Support Agent',
                        'skill_level' => $agent->agentProfile?->skill_level ?? 'mid',
                        'max_active_tickets' => $agent->agentProfile?->max_active_tickets ?? 5,
                        'is_available' => $nextAvailable,
                    ]
                );
            }
        });

        $updated = $this->agentBaseQuery()->findOrFail($agent->id);

        return $this->successResponse(
            new AgentResource($updated),
            'Agent availability updated successfully.'
        );
    }

    public function matching(MatchingAgentsRequest $request): JsonResponse
    {
        $categoryId = (int) $request->validated('category_id');

        $activeAgents = $this->agentBaseQuery()
            ->where('is_active', true)
            ->get();

        $sortByWorkload = fn (User $a, User $b): int => [
            (int) $a->active_tickets_count,
            strtolower($a->name),
        ] <=> [
            (int) $b->active_tickets_count,
            strtolower($b->name),
        ];

        $recommended = $activeAgents
            ->filter(fn (User $agent): bool => (bool) ($agent->agentProfile?->is_available)
                && $agent->categories->contains('id', $categoryId))
            ->sort($sortByWorkload)
            ->values();

        $recommendedIds = $recommended->pluck('id')->all();

        $others = $activeAgents
            ->reject(fn (User $agent): bool => in_array($agent->id, $recommendedIds, true))
            ->sort($sortByWorkload)
            ->values();

        return $this->successResponse([
            'category_id' => $categoryId,
            'recommended' => AgentResource::collection($recommended),
            'others' => AgentResource::collection($others),
        ], 'Matching agents retrieved successfully.');
    }
}
