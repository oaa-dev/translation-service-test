<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     title="Translation Management Service API",
 *     version="1.0.0",
 *     description="High-performance API for managing multi-locale translations. Supports tagging by platform context (web, mobile, desktop), full-text search, and a cached JSON export endpoint optimised for frontend consumption (Vue.js, etc.).",
 *
 *     @OA\Contact(email="admin@example.com")
 * )
 *
 * @OA\Server(url=L5_SWAGGER_CONST_HOST, description="Local Docker environment (port 8080)")
 * @OA\Server(url="http://localhost:8000", description="Local artisan serve (port 8000)")
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Token",
 *     description="Sanctum API token. Obtain via POST /api/v1/auth/login"
 * )
 *
 * @OA\Tag(name="Auth",               description="API token authentication")
 * @OA\Tag(name="Locales",            description="Locale (language) management")
 * @OA\Tag(name="Translation Groups", description="Translation key group management")
 * @OA\Tag(name="Translations",       description="Translation content CRUD and search")
 * @OA\Tag(name="Export",             description="Frontend-ready cached JSON export")
 *
 * @OA\Schema(
 *     schema="TagType",
 *     type="string",
 *     enum={"web","mobile","desktop"},
 *     example="web",
 *     description="Platform context tag"
 * )
 * @OA\Schema(
 *     schema="PaginationMeta",
 *     type="object",
 *
 *     @OA\Property(property="current_page", type="integer", example=1),
 *     @OA\Property(property="per_page",     type="integer", example=15),
 *     @OA\Property(property="total",        type="integer", example=100000),
 *     @OA\Property(property="last_page",    type="integer", example=6667)
 * )
 *
 * @OA\Schema(
 *     schema="Locale",
 *     type="object",
 *
 *     @OA\Property(property="id",         type="integer", example=1),
 *     @OA\Property(property="name",       type="string",  example="English"),
 *     @OA\Property(property="code",       type="string",  example="en"),
 *     @OA\Property(property="is_active",  type="boolean", example=true),
 *     @OA\Property(property="created_at", type="string",  format="date-time"),
 *     @OA\Property(property="updated_at", type="string",  format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="TranslationGroup",
 *     type="object",
 *
 *     @OA\Property(property="id",         type="integer", example=1),
 *     @OA\Property(property="keys",       type="string",  example="auth.login"),
 *     @OA\Property(property="tag",        ref="#/components/schemas/TagType"),
 *     @OA\Property(property="is_active",  type="boolean", example=true),
 *     @OA\Property(property="created_at", type="string",  format="date-time"),
 *     @OA\Property(property="updated_at", type="string",  format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="Translation",
 *     type="object",
 *
 *     @OA\Property(property="id",                   type="integer", example=1),
 *     @OA\Property(property="locale_id",            type="integer", example=1),
 *     @OA\Property(property="translation_group_id", type="integer", example=1),
 *     @OA\Property(property="tag",                  ref="#/components/schemas/TagType"),
 *     @OA\Property(property="content",              type="string",  example="Login"),
 *     @OA\Property(property="is_active",            type="boolean", example=true),
 *     @OA\Property(property="created_at",           type="string",  format="date-time"),
 *     @OA\Property(property="updated_at",           type="string",  format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string",  example="Resource not found.")
 * )
 *
 * @OA\Schema(
 *     schema="ValidationErrorResponse",
 *     type="object",
 *
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string",  example="Validation failed."),
 *     @OA\Property(
 *         property="errors",
 *         type="object",
 *
 *         @OA\AdditionalProperties(
 *             type="array",
 *
 *             @OA\Items(type="string")
 *         )
 *     )
 * )
 */
class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}
