<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Services\Contracts\LocaleServiceInterface;
use App\Services\Contracts\TranslationServiceInterface;
use Illuminate\Http\JsonResponse;

class ExportController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly TranslationServiceInterface $translationService,
        private readonly LocaleServiceInterface $localeService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/export/{locale}",
     *     tags={"Export"},
     *     summary="Export all active translations for a locale as a flat JSON map",
     *     description="Returns a flat `{key: content}` object for direct use by frontend frameworks (Vue.js, React, etc.). Responses are cached using a version-counter strategy and invalidated automatically on any write. Rate limited to 30 requests/minute. Cold cache: <500ms. Warm cache: <100ms.",
     *     operationId="translationExport",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="locale",
     *         in="path",
     *         required=true,
     *         description="Locale code (e.g. en, fr, es)",
     *
     *         @OA\Schema(type="string", example="en")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Flat key→content translation map",
     *
     *         @OA\JsonContent(
     *             type="object",
     *             additionalProperties={"type":"string"},
     *             example={"auth.login":"Login","nav.home":"Home","errors.required":"This field is required"}
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated",          @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Locale not found/inactive", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=429, description="Rate limit exceeded (30 req/min)")
     * )
     */
    public function __invoke(string $locale): JsonResponse
    {
        $localeModel = $this->localeService->getByCode($locale);

        if ($localeModel === null || ! $localeModel->is_active) {
            return $this->error('Locale not found or inactive.', null, 404);
        }

        $translations = $this->translationService->export($locale);

        return response()->json($translations);
    }
}
