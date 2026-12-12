<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\ToggleStatusRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ApiResponse;

    public function adminIndex(Request $request): JsonResponse
    {
        $query = Category::query()
            ->withCount(['tickets', 'allAgents as agents_count'])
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
                CategoryResource::collection($paginator->items()),
                'Categories retrieved successfully.'
            );
        }

        return $this->successResponse(
            CategoryResource::collection($query->get()),
            'Categories retrieved successfully.'
        );
    }

    public function activeIndex(): JsonResponse
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return $this->successResponse(
            CategoryResource::collection($categories),
            'Active categories retrieved successfully.'
        );
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $data = $request->validated();

        $category = Category::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $category->loadCount(['tickets', 'allAgents as agents_count']);

        return $this->successResponse(
            new CategoryResource($category),
            'Category created successfully.',
            201
        );
    }

    public function update(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $category = Category::findOrFail($id);
        $data = $request->validated();

        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => array_key_exists('is_active', $data) && $data['is_active'] !== null
                ? (bool) $data['is_active']
                : $category->is_active,
        ]);

        $category->loadCount(['tickets', 'allAgents as agents_count']);

        return $this->successResponse(
            new CategoryResource($category),
            'Category updated successfully.'
        );
    }

    public function toggleStatus(ToggleStatusRequest $request, int $id): JsonResponse
    {
        $category = Category::findOrFail($id);
        $validated = $request->validated();

        $nextActive = array_key_exists('is_active', $validated) && $validated['is_active'] !== null
            ? (bool) $validated['is_active']
            : ! $category->is_active;

        $category->update(['is_active' => $nextActive]);
        $category->loadCount(['tickets', 'allAgents as agents_count']);

        return $this->successResponse(
            new CategoryResource($category),
            $nextActive ? 'Category activated successfully.' : 'Category deactivated successfully.'
        );
    }
}
