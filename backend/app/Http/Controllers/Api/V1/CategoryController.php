<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    use ApiResponse;

    public function adminIndex(): JsonResponse
    {
        $categories = Category::orderBy('name')->get();

        return $this->successResponse(
            CategoryResource::collection($categories),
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
}
