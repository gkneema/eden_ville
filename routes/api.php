<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicSiteController;
use App\Services\AccessControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'health']);
Route::get('/ready', [HealthController::class, 'ready']);
Route::get('/news', [PublicSiteController::class, 'apiNews'])->middleware('throttle:web-read');
Route::get('/documents', [PublicSiteController::class, 'apiDocuments'])->middleware('throttle:web-read');
Route::get('/documents/{document}/download', [PublicSiteController::class, 'downloadPublicDocument'])->middleware('throttle:web-read');

Route::middleware('throttle:public-submit')->group(function () {
    Route::post('/leads', [PublicSiteController::class, 'submitLead']);
    Route::post('/quotes', [PublicSiteController::class, 'submitQuote']);
    Route::post('/applications', [PublicSiteController::class, 'submitApplication']);
});

Route::middleware('web')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
        Route::get('/me', [AuthController::class, 'me']);

        Route::middleware(['auth', 'efios.auth'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
        });
    });

    Route::middleware(['auth', 'efios.auth'])->group(function () {
        Route::get('/projects', function (Request $request, AccessControlService $access) {
            $projects = $access->accessibleProjectsQuery($request->user())
                ->orderByDesc('id')
                ->get();

            return response()->json(['items' => $projects]);
        });

        Route::middleware('efios.org_admin')->prefix('admin')->group(function () {
            Route::get('/context', function (Request $request) {
                $org = $request->attributes->get('efios_active_org');

                return response()->json([
                    'organization' => [
                        'id' => $org->id,
                        'name' => $org->name,
                        'slug' => $org->slug,
                    ],
                ]);
            });
        });
    });
});
