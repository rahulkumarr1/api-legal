<?php

use App\Http\Controllers\Api\V1\AgreementController;
use App\Http\Controllers\Api\V1\AgreementEmailController;
use App\Http\Controllers\Api\V1\ApprovalController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\MailTestController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| The agreement portal is a bearer-token (Sanctum) API. The Vue client sends
| `Authorization: Bearer <token>` after calling POST /api/v1/auth/login.
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('/agreement-meta', [MetaController::class, 'index'])->name('agreement.meta');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');

        Route::get('/agreements/stats', [AgreementController::class, 'stats'])->name('agreements.stats');
        Route::get('/agreements', [AgreementController::class, 'index'])->name('agreements.index');
        Route::post('/agreements', [AgreementController::class, 'store'])->name('agreements.store');

        Route::post('/agreements/draft', [AgreementController::class, 'saveDraft'])->name('agreements.draft.store');

        Route::get('/agreements/{agreement}', [AgreementController::class, 'show'])->name('agreements.show');
        Route::match(['put', 'patch'], '/agreements/{agreement}/draft', [AgreementController::class, 'updateDraft'])
            ->name('agreements.draft.update');
        Route::post('/agreements/{agreement}/draft/submit', [AgreementController::class, 'submitDraft'])
            ->name('agreements.draft.submit');
        Route::match(['put', 'patch'], '/agreements/{agreement}/resubmit', [AgreementController::class, 'resubmit'])
            ->name('agreements.resubmit');

        Route::post('/agreements/{agreement}/approve', [AgreementController::class, 'approve'])->name('agreements.approve');
        Route::post('/agreements/{agreement}/reject', [AgreementController::class, 'reject'])->name('agreements.reject');
        Route::post('/agreements/{agreement}/return-for-edit', [AgreementController::class, 'returnForEdit'])
            ->name('agreements.return-for-edit');

        Route::get('/agreements/{agreement}/attachment', [AgreementController::class, 'attachment'])
            ->name('agreements.attachment');
        Route::post('/agreements/{agreement}/legal-document', [AgreementController::class, 'uploadLegalDocument'])
            ->name('agreements.legal-document.store');
        Route::get('/agreements/{agreement}/legal-document', [AgreementController::class, 'legalDocument'])
            ->name('agreements.legal-document.show');
        Route::post('/agreements/{agreement}/signed-file', [AgreementController::class, 'uploadSignedFile'])
            ->name('agreements.signed-file.store');
        Route::get('/agreements/{agreement}/signed-file', [AgreementController::class, 'signedFile'])
            ->name('agreements.signed-file.show');

        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/transfer-agreements', [UserController::class, 'transferAgreements'])
            ->name('users.transfer-agreements');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Diagnostic endpoint used to verify the configured mail transport.
        Route::post('/mail/test', [MailTestController::class, 'send'])->name('mail.test');

        // Direct notification endpoints retained for integrations that build
        // the email payload themselves. The workflow service normally queues
        // these emails automatically.
        Route::post('/agreements/emails/completed', [AgreementEmailController::class, 'completed'])
            ->name('agreements.emails.completed');
        Route::post('/agreements/emails/rejected', [AgreementEmailController::class, 'rejected'])
            ->name('agreements.emails.rejected');
    });
});
