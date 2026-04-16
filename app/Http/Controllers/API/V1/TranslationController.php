<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Translation\SearchTranslationRequest;
use App\Http\Requests\Translation\StoreTranslationRequest;
use App\Http\Requests\Translation\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Http\Traits\ApiResponseTrait;
use App\Services\Contracts\TranslationServiceInterface;
use Illuminate\Http\JsonResponse;

class TranslationController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly TranslationServiceInterface $translationService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/translations",
     *     tags={"Translations"},
     *     summary="List or search translations (paginated)",
     *     description="Returns all translations when no filters are provided. When any filter is present, search mode is activated: `tag` = exact match, `key` = partial match on group key, `content` = full-text search, `locale_id` = exact locale.",
     *     operationId="translationIndex",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="tag",       in="query", description="Filter by platform tag (exact)",             @OA\Schema(ref="#/components/schemas/TagType")),
     *     @OA\Parameter(name="key",       in="query", description="Partial match on translation group key",    @OA\Schema(type="string", example="auth")),
     *     @OA\Parameter(name="content",   in="query", description="Full-text search on translation content",  @OA\Schema(type="string", example="Login")),
     *     @OA\Parameter(name="locale_id", in="query", description="Filter by locale ID",                      @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="translation_group_id", in="query", description="Filter by translation group ID", @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="per_page",  in="query", description="Items per page (1–100)",                   @OA\Schema(type="integer", default=15, minimum=1, maximum=100)),
     *     @OA\Parameter(name="page",      in="query", description="Page number",                              @OA\Schema(type="integer", default=1)),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Paginated translation list",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Translations retrieved successfully."),
     *             @OA\Property(property="data",    type="array",   @OA\Items(ref="#/components/schemas/Translation")),
     *             @OA\Property(property="meta",    ref="#/components/schemas/PaginationMeta")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed", @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse"))
     * )
     */
    public function index(SearchTranslationRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        $hasFilters = ! empty($filters['tag'])
            || ! empty($filters['key'])
            || ! empty($filters['content'])
            || ! empty($filters['locale_id'])
            || ! empty($filters['translation_group_id']);

        if ($hasFilters) {
            $translations = $this->translationService->search($filters, $perPage);
        } else {
            $translations = $this->translationService->getAll($perPage);
        }

        return $this->paginated(TranslationResource::collection($translations), 'Translations retrieved successfully.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/translations",
     *     tags={"Translations"},
     *     summary="Create a translation",
     *     operationId="translationStore",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"locale_id","translation_group_id","tag","content"},
     *
     *             @OA\Property(property="locale_id",            type="integer", example=1),
     *             @OA\Property(property="translation_group_id", type="integer", example=1),
     *             @OA\Property(property="tag",                  ref="#/components/schemas/TagType"),
     *             @OA\Property(property="content",              type="string",  example="Login"),
     *             @OA\Property(property="is_active",            type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=201, description="Translation created",  @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Translation"))),
     *     @OA\Response(response=401, description="Unauthenticated",      @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed",     @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse"))
     * )
     */
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translation = $this->translationService->create($request->validated());

        return $this->success(new TranslationResource($translation), 'Translation created successfully.', 201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/translations/{id}",
     *     tags={"Translations"},
     *     summary="Get a single translation",
     *     operationId="translationShow",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Translation ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\Response(response=200, description="Translation data",    @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Translation"))),
     *     @OA\Response(response=401, description="Unauthenticated",     @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",           @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(int $translation): JsonResponse
    {
        $translation = $this->translationService->getById($translation);

        return $this->success(new TranslationResource($translation), 'Translation retrieved successfully.');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/translations/{id}",
     *     tags={"Translations"},
     *     summary="Update a translation",
     *     operationId="translationUpdate",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Translation ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\RequestBody(
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="tag",       ref="#/components/schemas/TagType"),
     *             @OA\Property(property="content",   type="string",  example="Se connecter"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Translation updated",  @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Translation"))),
     *     @OA\Response(response=401, description="Unauthenticated",      @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",            @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed",     @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse"))
     * )
     */
    public function update(UpdateTranslationRequest $request, int $translation): JsonResponse
    {
        $translation = $this->translationService->update($request->validated(), $translation);

        return $this->success(new TranslationResource($translation), 'Translation updated successfully.');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/translations/{id}",
     *     tags={"Translations"},
     *     summary="Delete a translation",
     *     operationId="translationDestroy",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Translation ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\Response(response=200, description="Translation deleted",  @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Translation"))),
     *     @OA\Response(response=401, description="Unauthenticated",      @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",            @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function destroy(int $translation): JsonResponse
    {
        $translation = $this->translationService->delete($translation);

        return $this->success(new TranslationResource($translation), 'Translation deleted successfully.');
    }
}
