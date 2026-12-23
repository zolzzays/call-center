<?php

use App\Http\Controllers\AccessRequestController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CameraRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Settings\AccessRequestTypeController;
use App\Http\Controllers\Settings\AccessTypeController;
use App\Http\Controllers\Settings\DepartmentController;
use App\Http\Controllers\Settings\PositionController;
use App\Http\Controllers\Settings\RepairCategoryController;
use App\Http\Controllers\Settings\RepairTypeController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\SystemModuleController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\SystemAccountController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Хаягийг шууд нээх, хуудсыг дахин ачаалах үед GET хүсэлт ирдэг тул алдаа өгөхгүй дахин чиглүүлнэ.
// Гаргах үйлдлийг зөвхөн POST-оор хийнэ.
Route::get('/logout', fn () => auth()->check() ? redirect('/') : redirect()->route('login'));

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('dashboard'));

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Системийн мэдэгдэл (хонх)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::resource('tickets', TicketController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'attachment'])
        ->name('tickets.attachments.show');
    Route::put('/tickets/{ticket}/close', [TicketController::class, 'close'])->name('tickets.close');
    Route::put('/tickets/{ticket}/postpone', [TicketController::class, 'postpone'])->name('tickets.postpone');
    Route::put('/tickets/{ticket}/return', [TicketController::class, 'returnToReporter'])->name('tickets.return');
    Route::put('/tickets/{ticket}/resubmit', [TicketController::class, 'resubmit'])->name('tickets.resubmit');

    // Хүсэлтийн тайлан (админ, гүйцэтгэгч)
    Route::get('/reports/tickets', [TicketReportController::class, 'index'])->name('reports.tickets');
    Route::get('/reports/tickets/export', [TicketReportController::class, 'export'])->name('reports.tickets.export');

    // МАБ-ын хандах эрхийн хүсэлт (audit нь {access_request}-ээс өмнө байна)
    Route::get('/access-requests/audit', [AccessRequestController::class, 'audit'])->name('access-requests.audit');
    Route::resource('access-requests', AccessRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::put('/access-requests/{access_request}/review', [AccessRequestController::class, 'review'])->name('access-requests.review');
    Route::put('/access-requests/{access_request}/revoke', [AccessRequestController::class, 'revoke'])->name('access-requests.revoke');
    Route::put('/access-requests/{access_request}/approve', [AccessRequestController::class, 'approve'])->name('access-requests.approve');
    Route::put('/access-requests/{access_request}/reject', [AccessRequestController::class, 'reject'])->name('access-requests.reject');
    Route::put('/access-requests/{access_request}/execute', [AccessRequestController::class, 'execute'])->name('access-requests.execute');
    Route::put('/access-requests/{access_request}/post-review', [AccessRequestController::class, 'postReview'])->name('access-requests.post-review');

    // МАБ · Хөрөнгийн бүртгэл (export нь {asset}-ээс өмнө байна)
    Route::get('/assets/export', [AssetController::class, 'export'])->name('assets.export');
    Route::resource('assets', AssetController::class)->except(['show']);

    // МАБ · Хэрэглэгчийн бүртгэл (систем бүрийн данс, Excel-ээр оруулах)
    Route::get('/system-accounts/template', [SystemAccountController::class, 'template'])->name('system-accounts.template');
    Route::post('/system-accounts/import', [SystemAccountController::class, 'import'])->name('system-accounts.import');
    Route::resource('system-accounts', SystemAccountController::class)->except(['show']);

    // МАБ · Хяналтын камерын бичлэг шүүх хүсэлт (report нь {camera_request}-ээс өмнө байна)
    Route::get('/camera-requests/report', [CameraRequestController::class, 'report'])->name('camera-requests.report');
    Route::resource('camera-requests', CameraRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::put('/camera-requests/{camera_request}/decide', [CameraRequestController::class, 'decide'])->name('camera-requests.decide');
    Route::put('/camera-requests/{camera_request}/complete', [CameraRequestController::class, 'complete'])->name('camera-requests.complete');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', DashboardController::class)->name('admin.dashboard');

        Route::put('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::redirect('/', '/settings/users');
            Route::resource('users', UserController::class)->except('show');
            Route::resource('roles', RoleController::class)->except('show');
            Route::resource('positions', PositionController::class)->except('show');
            Route::resource('departments', DepartmentController::class)->except('show');
            Route::resource('repair-types', RepairTypeController::class)->except('show');
            Route::resource('repair-categories', RepairCategoryController::class)->except('show');
            Route::resource('system-modules', SystemModuleController::class)->except('show');
            Route::resource('access-types', AccessTypeController::class)->except('show');
            Route::resource('access-request-types', AccessRequestTypeController::class)->except('show');
        });
    });
});
