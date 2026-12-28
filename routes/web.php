<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\SkillController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\SavedSearchController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceDetailController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\TransactionDashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\NegotiationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WorkProgressController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\ModerasiKontenController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ServiceCategoryController;
use App\Http\Controllers\Admin\VoucherController;

/*
|--------------------------------------------------------------------------
| SKENA – Web Routes
|--------------------------------------------------------------------------
*/

// ── Guest ──────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register'); // FR-01
    Route::post('/register', [RegisterController::class, 'register']);
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');                 // FR-02
    Route::post('/login', [LoginController::class, 'login']);
    Route::post('/login/demo/{peran}', [LoginController::class, 'demoLogin'])
        ->whereIn('peran', array_keys(LoginController::DEMO_ACCOUNTS))
        ->middleware('throttle:20,1')
        ->name('login.demo');
});

// ── Publik ─────────────────────────────────────────────────────────────────
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');                          // FR-04 – halaman awal (tamu & pengguna)
Route::get('/jelajahi', [SearchController::class, 'index'])->name('home');                          // FR-25 – katalog jasa
Route::permanentRedirect('/beranda', '/');                                                          // URL lama
Route::permanentRedirect('/dashboard', '/');                                                        // URL lama
Route::get('/services/{service}', [ServiceDetailController::class, 'show'])->whereNumber('service')->name('services.show'); // FR-26
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ── Authenticated ──────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/transaksi', [TransactionDashboardController::class, 'index'])->name('transactions.index');          // FR-04
    Route::get('/transaksi/unduh', [TransactionDashboardController::class, 'export'])->name('transactions.export');   // FR-04
    Route::resource('profile', ProfileController::class)->only(['index', 'edit', 'update']);        // PBI-01
    Route::resource('experiences', ExperienceController::class);                                    // PBI-01
    Route::patch('skills/{skill}/featured', [SkillController::class, 'toggleFeatured'])->name('skills.featured'); // PBI-02
    Route::resource('skills', SkillController::class)->only(['index', 'create', 'store', 'update', 'destroy'])
        ->middlewareFor(['store', 'update'], 'verified.student');                                   // PBI-02
    Route::patch('services/{service}/status', [ServiceController::class, 'toggleStatus'])->middleware('verified.student')->name('services.status'); // PBI-04
    Route::resource('services', ServiceController::class)->except(['show'])
        ->middlewareFor(['create', 'store', 'edit', 'update'], 'verified.student');                     // PBI-04
    Route::patch('portfolios/{portfolio}/status', [PortfolioController::class, 'toggleStatus'])->middleware('verified.student')->name('portfolios.status'); // PBI-06
    Route::resource('portfolios', PortfolioController::class)->except(['show'])
        ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'verified.student');                     // PBI-06
    Route::resource('favorites', FavoriteController::class)->only(['index', 'store', 'update', 'destroy']);   // PBI-07
    Route::resource('saved-searches', SavedSearchController::class)->only(['index', 'store', 'update', 'destroy']); // PBI-08
    Route::resource('requests', ServiceRequestController::class)
        ->middlewareFor(['create', 'store', 'edit', 'update'], 'verified.student');                                // PBI-10
    Route::get('orders/incoming-requests', [OrderController::class, 'incomingRequests'])
        ->name('orders.incoming');
    Route::post('requests/{id}/accept', [OrderController::class, 'acceptRequest'])
        ->whereNumber('id')->middleware('verified.student')
        ->name('requests.accept');
    Route::post('requests/{id}/reject', [OrderController::class, 'rejectRequest'])
        ->whereNumber('id')->middleware('verified.student')
        ->name('requests.reject');
    Route::resource('orders', OrderController::class)->only(['index', 'show', 'update'])
        ->middlewareFor('update', 'verified.student');          // PBI-11
    Route::get('negotiations', [NegotiationController::class, 'dashboard'])
        ->name('negotiations.dashboard');                                                         // PBI-12
    Route::resource('orders.negotiations', NegotiationController::class)->shallow()
        ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'verified.student');    // PBI-12
    Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show', 'update', 'destroy'])
        ->middlewareFor(['create', 'store', 'update'], 'verified.student'); // PBI-13
    Route::resource('work-progress', WorkProgressController::class)->only(['index', 'show', 'update']); // PBI-14
    Route::patch('work-progress/notes/{progress}', [WorkProgressController::class, 'updateNote'])->name('work-progress.notes.update');
    Route::delete('work-progress/notes/{progress}', [WorkProgressController::class, 'destroyNote'])->name('work-progress.notes.destroy');
    Route::post('work-progress/{order}/hasil', [WorkProgressController::class, 'deliver'])->name('work-progress.deliver');
    Route::post('work-progress/{order}/setujui', [WorkProgressController::class, 'approve'])->name('work-progress.approve');
    Route::post('work-progress/{order}/revisi', [WorkProgressController::class, 'requestRevision'])->name('work-progress.revision');
    Route::get('work-progress/lampiran/{progress}', [WorkProgressController::class, 'download'])->name('work-progress.download');
    Route::resource('messages', MessageController::class)->only(['index', 'store', 'update', 'destroy']); // PBI-15
    Route::resource('reviews', ReviewController::class)->only(['index', 'store', 'update', 'destroy'])
        ->middlewareFor(['store', 'update'], 'verified.student');                                   // PBI-16
    // ── PBI-17 Notification ─────────────────────────────────────────────
    Route::get('notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::patch('notifications/{id}', [NotificationController::class, 'update'])
        ->whereNumber('id')
        ->name('notifications.update');

    Route::patch('notifications-read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.readAll');

    Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])
        ->whereNumber('id')
        ->name('notifications.destroy');

    Route::delete('notifications-read', [NotificationController::class, 'destroyRead'])
        ->name('notifications.destroyRead');

    // ── PBI-18 Manajemen Laporan ────────────────────────────────────────
    Route::resource('reports', ReportController::class);
});

// ── Admin ──────────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardAdminController::class, 'index'])->name('dashboard');       // FR-03
    Route::post('/users/{id}/verify', [UserController::class, 'verifyStudent'])->name('users.verify');
    Route::patch('/users/{id}/status', [UserController::class, 'toggleStatus'])->name('users.status');   // TIM-E
    Route::resource('users', UserController::class);                                               // FR-05
    Route::resource('roles', RoleController::class);                                               // FR-06
    Route::resource('logs', AdminLogController::class)->only(['index', 'show']);                   // PBI-03
    Route::resource('moderasi', ModerasiKontenController::class);                                  // PBI-03
    Route::resource('categories', ServiceCategoryController::class);                               // PBI-05
    Route::resource('vouchers', VoucherController::class);                                         // PBI-09
    Route::resource('reports', AdminReportController::class)->only(['index', 'show', 'update']);   // PBI-18
});