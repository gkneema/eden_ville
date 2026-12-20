<?php

use App\Http\Controllers\Admin\AdminCrmController;
use App\Http\Controllers\Admin\AdminWorkspaceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentVaultController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:web-read')->group(function () {
    Route::get('/', [PublicSiteController::class, 'home'])->name('home');
    Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
    Route::get('/about.html', [PublicSiteController::class, 'about']);

    Route::get('/services', [PublicSiteController::class, 'servicesIndex'])->name('services.index');
    Route::get('/services/index.html', [PublicSiteController::class, 'servicesIndex']);
    Route::get('/services/{slug}', [PublicSiteController::class, 'serviceDetail'])->name('services.show');

    Route::get('/projects', [PublicSiteController::class, 'projects'])->name('projects');
    Route::get('/projects/index.html', [PublicSiteController::class, 'projects']);

    Route::get('/library', [PublicSiteController::class, 'library'])->name('library');
    Route::get('/library.html', [PublicSiteController::class, 'library']);
    Route::get('/library/released/{document}/download', [PublicSiteController::class, 'downloadPublicDocument'])->name('library.released.download');
    Route::get('/library/{slug}/download', [PublicSiteController::class, 'downloadLibraryPdf'])->name('library.download');

    Route::get('/insights', [PublicSiteController::class, 'insights'])->name('insights');
    Route::get('/insights.html', [PublicSiteController::class, 'insights']);

    Route::get('/news', [PublicSiteController::class, 'news'])->name('news');
    Route::get('/news.html', [PublicSiteController::class, 'news']);

    Route::get('/procurement', [PublicSiteController::class, 'procurement'])->name('procurement');
    Route::get('/procurement.html', [PublicSiteController::class, 'procurement']);

    Route::get('/quality-safety-sustainability', [PublicSiteController::class, 'quality'])->name('quality');
    Route::get('/quality-safety-sustainability.html', [PublicSiteController::class, 'quality']);

    Route::get('/careers', [PublicSiteController::class, 'careers'])->name('careers');
    Route::get('/careers.html', [PublicSiteController::class, 'careers']);

    Route::get('/contact', [PublicSiteController::class, 'contact'])->name('contact');
    Route::get('/contact.html', [PublicSiteController::class, 'contact']);

    Route::get('/shop', [PublicSiteController::class, 'shop'])->name('shop');
    Route::get('/shop.html', [PublicSiteController::class, 'shop']);

    Route::get('/privacy-terms.html', [PublicSiteController::class, 'privacyTerms'])->name('privacy-terms');
    Route::get('/privacy-terms', [PublicSiteController::class, 'privacyTerms']);
});

Route::middleware('throttle:public-submit')->group(function () {
    Route::post('/contact/enquiry', [PublicSiteController::class, 'submitLead'])->name('public.leads.store');
    Route::post('/shop/quote', [PublicSiteController::class, 'submitQuote'])->name('public.quotes.store');
    Route::post('/careers/apply', [PublicSiteController::class, 'submitApplication'])->name('public.applications.store');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::middleware(['auth', 'efios.auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/account/change-password', [AuthController::class, 'changePassword'])->name('account.password');

    Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
    Route::get('/portal/projects/{project}', [PortalController::class, 'showProject'])->name('portal.projects.show');

    Route::prefix('vault/documents')->name('vault.documents.')->group(function () {
        Route::get('/{document}', [DocumentVaultController::class, 'show'])->name('show');
        Route::post('/{document}/start-review', [DocumentVaultController::class, 'startReview'])->name('start-review');
        Route::post('/{document}/decision', [DocumentVaultController::class, 'decideReview'])->name('decision');
        Route::post('/{document}/release', [DocumentVaultController::class, 'release'])->name('release');
        Route::get('/{document}/download', [DocumentVaultController::class, 'download'])->name('download');
        Route::get('/{document}/review-download', [DocumentVaultController::class, 'reviewDownload'])->name('review-download');
    });

    Route::middleware('efios.staff')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/leads', [AdminCrmController::class, 'leads'])->name('leads.index');
            Route::patch('/leads/{lead}', [AdminCrmController::class, 'updateLead'])->name('leads.update');
            Route::patch('/applications/{application}', [AdminCrmController::class, 'updateApplication'])->name('applications.update');
            Route::get('/attachments/{attachment}/download', [AdminCrmController::class, 'downloadAttachment'])->name('attachments.download');
            Route::post('/attachments/{attachment}/scan', [AdminCrmController::class, 'rescanAttachment'])->name('attachments.scan');

            Route::get('/documents', [DocumentVaultController::class, 'index'])->name('documents.index');
            Route::post('/documents', [DocumentVaultController::class, 'store'])->name('documents.store');
            Route::patch('/documents/{document}', [DocumentVaultController::class, 'updateMetadata'])->name('documents.update');
            Route::post('/documents/{document}/scan', [DocumentVaultController::class, 'rescan'])->name('documents.scan');
            Route::post('/documents/{document}/submit', [DocumentVaultController::class, 'submit'])->name('documents.submit');
            Route::post('/documents/{document}/assign-reviewer', [DocumentVaultController::class, 'assignReviewer'])->name('documents.assign-reviewer');

            Route::get('/news', [AdminCrmController::class, 'news'])->name('news.index');
            Route::post('/news/items', [AdminCrmController::class, 'storeNewsItem'])->name('news.items.store');
            Route::patch('/news/items/{item}', [AdminCrmController::class, 'updateNewsItemStatus'])->name('news.items.update');
        });

    Route::middleware('efios.org_admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/', [AdminWorkspaceController::class, 'dashboard'])->name('dashboard');
            Route::post('/organization/switch', [AdminWorkspaceController::class, 'switchOrganization'])->name('organizations.switch');

            Route::get('/organizations', [AdminWorkspaceController::class, 'organizations'])->name('organizations.index');
            Route::post('/organizations', [AdminWorkspaceController::class, 'storeOrganization'])->name('organizations.store');
            Route::patch('/organizations/{organization}', [AdminWorkspaceController::class, 'updateOrganizationHierarchy'])->name('organizations.update');

            Route::post('/clients', [AdminWorkspaceController::class, 'storeClient'])->name('clients.store');
            Route::post('/projects', [AdminWorkspaceController::class, 'storeProject'])->name('projects.store');

            Route::get('/users', [AdminWorkspaceController::class, 'users'])->name('users.index');
            Route::post('/users', [AdminWorkspaceController::class, 'storeUser'])->name('users.store');
            Route::patch('/users/{user}', [AdminWorkspaceController::class, 'updateUser'])->name('users.update');
            Route::post('/users/{user}/reset-password', [AdminWorkspaceController::class, 'resetUserPassword'])->name('users.reset-password');
            Route::post('/project-memberships', [AdminWorkspaceController::class, 'grantProjectMembership'])->name('project-memberships.store');

            Route::post('/news/sources', [AdminCrmController::class, 'storeNewsSource'])->name('news.sources.store');
            Route::post('/news/sources/{source}/fetch', [AdminCrmController::class, 'fetchNewsSource'])->name('news.sources.fetch');
            Route::delete('/news/sources/{source}', [AdminCrmController::class, 'destroyNewsSource'])->name('news.sources.destroy');

            Route::get('/audit-logs', [AdminWorkspaceController::class, 'auditLogs'])->name('audit.index');
        });
});
