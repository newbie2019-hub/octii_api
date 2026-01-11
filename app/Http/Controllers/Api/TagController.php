<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Http\Resources\TagResource;
use App\Services\TagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function __construct(
        private readonly TagService $tagService
    ) {}

    /**
     * Display a listing of the user's tags.
     */
    public function index(Request $request): JsonResponse
    {
        $tags = $this->tagService->getUserTags(
            userId: $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => TagResource::collection($tags),
        ]);
    }

    /**
     * Store a newly created tag.
     */
    public function store(StoreTagRequest $request): JsonResponse
    {
        $tag = $this->tagService->createTag(
            userId: $request->user()->id,
            data: $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Tag created successfully',
            'data' => new TagResource($tag),
        ], 201);
    }

    /**
     * Display the specified tag.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $tag = $this->tagService->getTag(
            tagId: $id,
            userId: $request->user()->id
        );

        if (!$tag) {
            return response()->json([
                'success' => false,
                'message' => 'Tag not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new TagResource($tag),
        ]);
    }

    /**
     * Update the specified tag.
     */
    public function update(UpdateTagRequest $request, int $id): JsonResponse
    {
        $tag = $this->tagService->updateTag(
            tagId: $id,
            userId: $request->user()->id,
            data: $request->validated()
        );

        if (!$tag) {
            return response()->json([
                'success' => false,
                'message' => 'Tag not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tag updated successfully',
            'data' => new TagResource($tag),
        ]);
    }

    /**
     * Remove the specified tag.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $deleted = $this->tagService->deleteTag(
            tagId: $id,
            userId: $request->user()->id
        );

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Tag not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tag deleted successfully',
        ]);
    }
}
