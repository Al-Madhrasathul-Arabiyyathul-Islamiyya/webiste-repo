<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NewsController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\DownloadController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\RoleTemplateController;
use App\Http\Controllers\Api\V1\ResourceRoleController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// CSRF Cookie (for SPA authentication)
Route::get('/csrf-cookie', function () {
    return response()->noContent();
})->name('sanctum.csrf-cookie');

Route::prefix('v1')->group(function () {
    
    // Authentication Routes
    Route::post('/auth/google/callback', [AuthController::class, 'googleCallback']);
    
    // Protected Authentication Routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/user', [AuthController::class, 'user']);
        Route::get('/me', [AuthController::class, 'user']);
    });

    // Public Content Routes (no authentication required)
    Route::apiResource('news', NewsController::class)->only(['index', 'show']);
    Route::apiResource('events', EventController::class)->only(['index', 'show']);
    Route::apiResource('activities', ActivityController::class)->only(['index', 'show']);
    Route::apiResource('galleries', GalleryController::class)->only(['index', 'show']);
    Route::apiResource('downloads', DownloadController::class)->only(['index', 'show']);
    Route::apiResource('pages', PageController::class)->only(['index', 'show']);
    Route::apiResource('announcements', AnnouncementController::class)->only(['index', 'show']);
    
    // Public nested routes for activity posts
    Route::get('/activities/{activity}/posts', [ActivityController::class, 'posts']);
    Route::get('/activities/{activity}/posts/{post}', [ActivityController::class, 'showPost']);
    
    // Download tracking (public access)
    Route::post('/downloads/{download}/track', [DownloadController::class, 'trackDownload']);
    
    // Media (public access for viewing)
    Route::get('/media', [MediaController::class, 'index']);
    Route::get('/media/{id}', [MediaController::class, 'show']);

    // Protected Routes (require authentication)
    Route::middleware('auth:sanctum')->group(function () {
        
        // Content Management Routes
        Route::apiResource('news', NewsController::class)->except(['index', 'show']);
        Route::apiResource('events', EventController::class)->except(['index', 'show']);
        Route::apiResource('activities', ActivityController::class)->except(['index', 'show']);
        Route::apiResource('galleries', GalleryController::class)->except(['index', 'show']);
        Route::apiResource('downloads', DownloadController::class)->except(['index', 'show']);
        Route::apiResource('pages', PageController::class)->except(['index', 'show']);
        Route::apiResource('announcements', AnnouncementController::class)->except(['index', 'show']);
        
        // Announcement specific actions
        Route::post('/announcements/{announcement}/pin', [AnnouncementController::class, 'pin']);
        Route::delete('/announcements/{announcement}/pin', [AnnouncementController::class, 'unpin']);
        
        // Activity posts management (nested routes)
        Route::post('/activities/{activity}/posts', [ActivityController::class, 'storePost']);
        Route::put('/activities/{activity}/posts/{post}', [ActivityController::class, 'updatePost']);
        Route::delete('/activities/{activity}/posts/{post}', [ActivityController::class, 'destroyPost']);
        
        // Media Management
        Route::post('/media/upload', [MediaController::class, 'store']);
        Route::put('/media/{id}', [MediaController::class, 'update']);
        Route::delete('/media/{id}', [MediaController::class, 'destroy']);
        
        // Universal Permission System Routes
        
        // User Management with Universal Roles
        Route::apiResource('users', UserController::class);
        Route::get('/users/{user}/roles', [UserController::class, 'getRoles']);
        Route::post('/users/{user}/roles', [UserController::class, 'assignRoles']);
        
        // Role Template Management
        Route::apiResource('role-templates', RoleTemplateController::class);
        Route::get('/role-templates/{roleTemplate}/permissions', [RoleTemplateController::class, 'getAvailablePermissions']);
        Route::post('/role-templates/{roleTemplate}/duplicate', [RoleTemplateController::class, 'duplicateTemplate']);
        Route::get('/permissions', [RoleTemplateController::class, 'getAvailablePermissions']);
        
        // Universal Resource Role Management
        Route::get('/resources/{resourceType}/{resourceId}/roles', [ResourceRoleController::class, 'index']);
        Route::post('/resources/{resourceType}/{resourceId}/roles/{user}', [ResourceRoleController::class, 'store']);
        Route::put('/resources/{resourceType}/{resourceId}/roles/{user}', [ResourceRoleController::class, 'update']);
        Route::delete('/resources/{resourceType}/{resourceId}/roles/{user}', [ResourceRoleController::class, 'destroy']);
    });
});