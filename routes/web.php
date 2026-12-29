<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\DatabaseControlController;
use App\Http\Controllers\Admin\EnrollmentReviewController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FreeResourceController as AdminFreeResourceController;
use App\Http\Controllers\Admin\LearningMaterialController as AdminLearningMaterialController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\ParentAccessController;
use App\Http\Controllers\Admin\ScreeningQuestionController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WorkshopManagementController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Parent\DashboardController as ParentDashboardController;
use App\Http\Controllers\Parent\MaterialDownloadController;
use App\Http\Controllers\Parent\SavedResourceController;
use App\Http\Controllers\Parent\ScreeningSubmissionController;
use App\Http\Controllers\Parent\SessionJoinController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\FreeResourceController as PublicFreeResourceController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PaymentWebhookController;
use App\Http\Middleware\ValidateVerificationSignature;
use Illuminate\Support\Facades\Route;

Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
    ->middleware([ValidateVerificationSignature::class, 'throttle:6,1'])
    ->name('verification.verify');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/free-resources', [PublicFreeResourceController::class, 'index'])->name('free-resources.index');
Route::get('/free-resources/{freeResource}/file', [PublicFreeResourceController::class, 'file'])->name('free-resources.file');
Route::post('/contact', [HomeController::class, 'contact'])->name('contact.store');

Route::get('/workshops/{workshop:slug}/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/payment-qr', [CheckoutController::class, 'qrImage'])->name('checkout.qr-image');
Route::post('/webhooks/payment', PaymentWebhookController::class)->name('webhooks.payment');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/checkout/orders/{order}', [CheckoutController::class, 'order'])->name('checkout.order');
    Route::post('/checkout/orders/{order}/verify', [CheckoutController::class, 'verify'])->name('checkout.verify');

    Route::get('/dashboard', [ParentDashboardController::class, 'index'])->name('dashboard');
    Route::post('/enrollments/{enrollment}/screening', [ScreeningSubmissionController::class, 'store'])->name('enrollments.screening.store');
    Route::post('/enrollments/{enrollment}/screening/upload-chunk', [ScreeningSubmissionController::class, 'uploadChunk'])->name('enrollments.screening.upload-chunk');
    Route::get('/sessions/{session}/join', SessionJoinController::class)->name('sessions.join');
    Route::get('/materials/{material}/download', MaterialDownloadController::class)->name('materials.download');
    Route::post('/resources/{material}/toggle-save', [SavedResourceController::class, 'toggle'])->name('resources.toggle-save');
});

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/enrollments/{enrollment}/assign-group', [EnrollmentReviewController::class, 'assignGroup'])
            ->middleware('admin.permission:reviews,update')
            ->name('enrollments.assign');
        Route::get('/enrollments/{enrollment}/screening-file/{questionId}', [EnrollmentReviewController::class, 'screeningFile'])
            ->middleware('admin.permission:reviews,read')
            ->name('enrollments.screening-file');

        Route::post('/workshops', [WorkshopManagementController::class, 'storeWorkshop'])
            ->middleware('admin.permission:workshops,write')
            ->name('workshops.store');
        Route::put('/workshops/{workshop}', [WorkshopManagementController::class, 'updateWorkshop'])
            ->middleware('admin.permission:workshops,update')
            ->name('workshops.update');
        Route::post('/groups', [WorkshopManagementController::class, 'storeGroup'])
            ->middleware('admin.permission:workshops,write')
            ->name('groups.store');
        Route::put('/groups/{group}', [WorkshopManagementController::class, 'updateGroup'])
            ->middleware('admin.permission:workshops,update')
            ->name('groups.update');
        Route::post('/sessions', [WorkshopManagementController::class, 'storeSession'])
            ->middleware('admin.permission:workshops,write')
            ->name('sessions.store');
        Route::put('/sessions/{session}', [WorkshopManagementController::class, 'updateSession'])
            ->middleware('admin.permission:workshops,update')
            ->name('sessions.update');
        Route::delete('/sessions/{session}', [WorkshopManagementController::class, 'destroySession'])
            ->middleware('admin.permission:workshops,delete')
            ->name('sessions.destroy');
        Route::post('/variants', [WorkshopManagementController::class, 'storeVariant'])
            ->middleware('admin.permission:workshops,write')
            ->name('variants.store');
        Route::put('/variants/{variant}', [WorkshopManagementController::class, 'updateVariant'])
            ->middleware('admin.permission:workshops,update')
            ->name('variants.update');
        Route::delete('/variants/{variant}', [WorkshopManagementController::class, 'destroyVariant'])
            ->middleware('admin.permission:workshops,delete')
            ->name('variants.destroy');
        Route::post('/workshops/{workshop}/copy-variants', [WorkshopManagementController::class, 'copyVariants'])
            ->middleware('admin.permission:workshops,write')
            ->name('workshops.copy-variants');

        Route::post('/materials', [AdminLearningMaterialController::class, 'store'])
            ->middleware('admin.permission:materials,write')
            ->name('materials.store');
        Route::put('/materials/{material}', [AdminLearningMaterialController::class, 'update'])
            ->middleware('admin.permission:materials,update')
            ->name('materials.update');
        Route::delete('/materials/{material}', [AdminLearningMaterialController::class, 'destroy'])
            ->middleware('admin.permission:materials,delete')
            ->name('materials.destroy');
        Route::post('/materials/{material}/upload-chunk', [AdminLearningMaterialController::class, 'uploadChunk'])
            ->middleware('admin.permission:materials,update')
            ->name('materials.upload-chunk');
        Route::get('/materials/{material}/upload-status', [AdminLearningMaterialController::class, 'uploadStatus'])
            ->middleware('admin.permission:materials,read')
            ->name('materials.upload-status');

        Route::post('/free-resources', [AdminFreeResourceController::class, 'store'])
            ->middleware('admin.permission:materials,write')
            ->name('free-resources.store');
        Route::put('/free-resources/{freeResource}', [AdminFreeResourceController::class, 'update'])
            ->middleware('admin.permission:materials,update')
            ->name('free-resources.update');
        Route::delete('/free-resources/{freeResource}', [AdminFreeResourceController::class, 'destroy'])
            ->middleware('admin.permission:materials,delete')
            ->name('free-resources.destroy');
        Route::post('/free-resources/{freeResource}/upload-chunk', [AdminFreeResourceController::class, 'uploadChunk'])
            ->middleware('admin.permission:materials,update')
            ->name('free-resources.upload-chunk');
        Route::get('/free-resources/{freeResource}/upload-status', [AdminFreeResourceController::class, 'uploadStatus'])
            ->middleware('admin.permission:materials,read')
            ->name('free-resources.upload-status');

        Route::post('/orders/{order}/verify', [OrderManagementController::class, 'verify'])
            ->middleware('admin.permission:orders,update')
            ->name('orders.verify');
        Route::post('/payment-control', [OrderManagementController::class, 'updatePaymentControl'])
            ->middleware('admin.permission:orders,update')
            ->name('payment-control.update');

        Route::post('/screening-questions', [ScreeningQuestionController::class, 'store'])
            ->middleware('admin.permission:forms,write')
            ->name('screening-questions.store');
        Route::put('/screening-questions/{question}', [ScreeningQuestionController::class, 'update'])
            ->middleware('admin.permission:forms,update')
            ->name('screening-questions.update');
        Route::delete('/screening-questions/{question}', [ScreeningQuestionController::class, 'destroy'])
            ->middleware('admin.permission:forms,delete')
            ->name('screening-questions.destroy');

        Route::post('/social-links', [SocialLinkController::class, 'store'])
            ->middleware('admin.permission:social_links,write')
            ->name('social-links.store');
        Route::put('/social-links/{socialLink}', [SocialLinkController::class, 'update'])
            ->middleware('admin.permission:social_links,update')
            ->name('social-links.update');
        Route::delete('/social-links/{socialLink}', [SocialLinkController::class, 'destroy'])
            ->middleware('admin.permission:social_links,delete')
            ->name('social-links.destroy');

        Route::post('/faqs', [FaqController::class, 'store'])
            ->middleware('admin.permission:faqs,write')
            ->name('faqs.store');
        Route::put('/faqs/{faq}', [FaqController::class, 'update'])
            ->middleware('admin.permission:faqs,update')
            ->name('faqs.update');
        Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])
            ->middleware('admin.permission:faqs,delete')
            ->name('faqs.destroy');

        Route::post('/users', [UserManagementController::class, 'store'])
            ->middleware('admin.permission:users,write')
            ->name('users.store');
        Route::post('/parent-access/{user}/reset-password', [ParentAccessController::class, 'resetPassword'])
            ->middleware('admin.permission:parent_access,update')
            ->name('parent-access.reset-password');
        Route::post('/parent-access/{user}/verify-email', [ParentAccessController::class, 'verifyEmail'])
            ->middleware('admin.permission:parent_access,update')
            ->name('parent-access.verify-email');
        Route::put('/parent-access/{user}/lock', [ParentAccessController::class, 'setLocked'])
            ->middleware('admin.permission:parent_access,update')
            ->name('parent-access.lock');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])
            ->middleware('admin.permission:users,update')
            ->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
            ->middleware('admin.permission:users,delete')
            ->name('users.destroy');
        Route::post('/users/{user}/verify-email', [UserManagementController::class, 'verifyEmail'])
            ->middleware('super_admin')
            ->name('users.verify-email');

        Route::middleware('super_admin')->group(function () {
            Route::post('/database/truncate', [DatabaseControlController::class, 'truncate'])
                ->name('database.truncate');
            Route::post('/database/dump', [DatabaseControlController::class, 'dump'])
                ->name('database.dump');
        });
    });

require __DIR__.'/settings.php';
