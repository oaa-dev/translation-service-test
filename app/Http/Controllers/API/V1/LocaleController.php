<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Locale\StoreLocaleRequest;
use App\Http\Requests\Locale\UpdateLocaleRequest;
use App\Http\Resources\LocaleResource;
use App\Http\Traits\ApiResponseTrait;
use App\Services\Contracts\LocaleServiceInterface;
use Illuminate\Http\JsonResponse;

class LocaleController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly LocaleServiceInterface $localeService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/locales",
     *     tags={"Locales"},
     *     summary="List all locales (paginated)",
     *     operationId="localeIndex",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="page",     in="query", description="Page number",    @OA\Schema(type="integer", default=1)),
     *     @OA\Parameter(name="per_page", in="query", description="Items per page", @OA\Schema(type="integer", default=15, maximum=100)),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Paginated locale list",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Locales retrieved successfully."),
     *             @OA\Property(property="data",    type="array",   @OA\Items(ref="#/components/schemas/Locale")),
     *             @OA\Property(property="meta",    ref="#/components/schemas/PaginationMeta")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(): JsonResponse
    {
        $locales = $this->localeService->getAll();

        return $this->paginated(LocaleResource::collection($locales), 'Locales retrieved successfully.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/locales",
     *     tags={"Locales"},
     *     summary="Create a new locale",
     *     operationId="localeStore",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"name","code"},
     *
     *             @OA\Property(property="name",      type="string",  maxLength=60,  example="German"),
     *             @OA\Property(property="code",      type="string",  maxLength=10,  example="de"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=201, description="Locale created",    @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Locale"))),
     *     @OA\Response(response=401, description="Unauthenticated",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed",  @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse"))
     * )
     */
    public function store(StoreLocaleRequest $request): JsonResponse
    {
        $locale = $this->localeService->create($request->validated());

        return $this->success(new LocaleResource($locale), 'Locale created successfully.', 201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/locales/{id}",
     *     tags={"Locales"},
     *     summary="Get a single locale",
     *     operationId="localeShow",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Locale ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\Response(response=200, description="Locale data",       @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Locale"))),
     *     @OA\Response(response=401, description="Unauthenticated",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(int $locale): JsonResponse
    {
        $locale = $this->localeService->getById($locale);

        return $this->success(new LocaleResource($locale), 'Locale retrieved successfully.');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/locales/{id}",
     *     tags={"Locales"},
     *     summary="Update a locale",
     *     operationId="localeUpdate",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Locale ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\RequestBody(
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="name",      type="string",  example="Deutsch"),
     *             @OA\Property(property="code",      type="string",  example="de"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Locale updated",    @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Locale"))),
     *     @OA\Response(response=401, description="Unauthenticated",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed",  @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse"))
     * )
     */
    public function update(UpdateLocaleRequest $request, int $locale): JsonResponse
    {
        $locale = $this->localeService->update($request->validated(), $locale);

        return $this->success(new LocaleResource($locale), 'Locale updated successfully.');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/locales/{id}",
     *     tags={"Locales"},
     *     summary="Delete a locale",
     *     operationId="localeDestroy",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Locale ID", @OA\Schema(type="integer", example=1)),
     *
     *     @OA\Response(response=200, description="Locale deleted",    @OA\JsonContent(@OA\Property(property="success", type="boolean", example=true), @OA\Property(property="data", ref="#/components/schemas/Locale"))),
     *     @OA\Response(response=401, description="Unauthenticated",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function destroy(int $locale): JsonResponse
    {
        $locale = $this->localeService->delete($locale);

        return $this->success(new LocaleResource($locale), 'Locale deleted successfully.');
    }
}
