<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\TranslationGroup\StoreTranslationGroupRequest;
use App\Http\Requests\TranslationGroup\UpdateTranslationGroupRequest;
use App\Http\Resources\TranslationGroupResource;
use App\Http\Traits\ApiResponseTrait;
use App\Services\Contracts\TranslationGroupServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TranslationGroupController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly TranslationGroupServiceInterface $groupService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/translation-groups",
     *     tags={"Translation Groups"},
     *     summary="List translation groups (paginated, filterable)",
     *     operationId="translationGroupIndex",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="tag",      in="query", description="Filter by platform tag",   @OA\Schema(ref="#/components/schemas/TagType")),
     *     @OA\Parameter(name="key",      in="query", description="Partial match on key name", @OA\Schema(type="string", example="auth")),
     *     @OA\Parameter(name="page",     in="query", description="Page number",              @OA\Schema(type="integer", default=1)),
     *     @OA\Parameter(name="per_page", in="query", description="Items per page",           @OA\Schema(type="integer", default=15)),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Paginated translation group list",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Translation groups retrieved successfully."),
     *             @OA\Property(property="data",    type="array",   @OA\Items(ref="#/components/schemas/TranslationGroup")),
     *             @OA\Property(property="meta",    ref="#/components/schemas/PaginationMeta")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'tag' => $request->query('tag'),
            'key' => $request->query('key'),
        ]);

        if (! empty($filters)) {
            $groups = $this->groupService->search($filters);
        } else {
            $groups = $this->groupService->getAll();
        }

        return $this->paginated(TranslationGroupResource::collection($groups), 'Translation groups retrieved successfully.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/translation-groups",
     *     tags={"Translation Groups"},
     *     summary="Create a translation group",
     *     operationId="translationGroupStore",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"keys","tag"},
     *
     *             @OA\Property(property="keys",      type="string",  maxLength=255, example="auth.login"),
     *             @OA\Property(property="tag",       ref="#/components/schemas/TagType"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=201, description="Group created",    @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/TranslationGroup"))),
     *     @OA\Response(response=401, description="Unauthenticated",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed", @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse"))
     * )
     */
    public function store(StoreTranslationGroupRequest $request): JsonResponse
    {
        $group = $this->groupService->create($request->validated());

        return $this->success(new TranslationGroupResource($group), 'Translation group created successfully.', 201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/translation-groups/{id}",
     *     tags={"Translation Groups"},
     *     summary="Get a single translation group",
     *     operationId="translationGroupShow",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Group ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\Response(response=200, description="Group data",        @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/TranslationGroup"))),
     *     @OA\Response(response=401, description="Unauthenticated",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(int $translation_group): JsonResponse
    {
        $group = $this->groupService->getById($translation_group);

        return $this->success(new TranslationGroupResource($group), 'Translation group retrieved successfully.');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/translation-groups/{id}",
     *     tags={"Translation Groups"},
     *     summary="Update a translation group",
     *     operationId="translationGroupUpdate",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Group ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\RequestBody(
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="keys",      type="string",  example="auth.login.v2"),
     *             @OA\Property(property="tag",       ref="#/components/schemas/TagType"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Group updated",     @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/TranslationGroup"))),
     *     @OA\Response(response=401, description="Unauthenticated",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed",  @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse"))
     * )
     */
    public function update(UpdateTranslationGroupRequest $request, int $translation_group): JsonResponse
    {
        $group = $this->groupService->update($request->validated(), $translation_group);

        return $this->success(new TranslationGroupResource($group), 'Translation group updated successfully.');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/translation-groups/{id}",
     *     tags={"Translation Groups"},
     *     summary="Delete a translation group (cascades to all its translations)",
     *     operationId="translationGroupDestroy",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Group ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\Response(response=200, description="Group deleted",     @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/TranslationGroup"))),
     *     @OA\Response(response=401, description="Unauthenticated",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function destroy(int $translation_group): JsonResponse
    {
        $group = $this->groupService->delete($translation_group);

        return $this->success(new TranslationGroupResource($group), 'Translation group deleted successfully.');
    }
}
