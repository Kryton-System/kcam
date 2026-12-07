<?php

declare(strict_types=1);

use App\Http\Controllers\AccountsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredSchoolController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ClassRoutineController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamRoutineController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\SchoolSettingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TranscriptController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\TransportVehicleController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public home page (authenticated users go straight to dashboard)
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('home');

// Public features overview
Route::view('/features', 'features')->name('features');

// Language-prefixed links (/en/features, /bn/features) set the session language, then show the page
Route::get('/{locale}/features', function (Request $request, string $locale) {
    $request->session()->put('locale', $locale);

    return redirect()->route('features');
})->whereIn('locale', ['en', 'bn'])->name('features.localized');

// Health check endpoint for uptime monitoring & Gate E
Route::get('/health', HealthCheckController::class)->name('health');

// Language switch (English / Bangla), available to guests and signed-in users
Route::get('/language/{locale}', LocaleController::class)->whereIn('locale', ['en', 'bn'])->name('locale.switch');

// PWA Offline fallback
Route::view('/offline', 'offline')->name('offline');

// Guest / Authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1');

    Route::get('/register', [RegisteredSchoolController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredSchoolController::class, 'store'])->middleware('throttle:5,1');
});

// Authenticated school routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Own profile (every role)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:10,1')->name('profile.password');
    Route::get('/profile/avatar/{account}', [ProfileController::class, 'avatar'])->name('profile.avatar');

    // School logins (owner)
    Route::prefix('users')->name('users.')->middleware('can:manage-users')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{account}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{account}', [UserController::class, 'update'])->name('update');
        Route::post('/{account}/toggle', [UserController::class, 'toggle'])->name('toggle');
        Route::put('/{account}/password', [UserController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password');
    });

    // School settings (owner); the logo is readable by every user of the school
    Route::get('/settings', [SchoolSettingsController::class, 'edit'])->middleware('can:manage-school')->name('settings.edit');
    Route::put('/settings', [SchoolSettingsController::class, 'update'])->middleware('can:manage-school')->name('settings.update');
    Route::get('/settings/logo', [SchoolSettingsController::class, 'logo'])->name('settings.logo');

    // Every route below needs a permission: being logged in is never enough.

    // Students
    Route::prefix('students')->name('students.')->middleware('module:students')->group(function (): void {
        Route::get('/', [StudentController::class, 'index'])->middleware('can:view-students')->name('index');
        Route::get('/create', [StudentController::class, 'create'])->middleware('can:create-students')->name('create');
        Route::post('/', [StudentController::class, 'store'])->middleware('can:create-students')->name('store');
        Route::get('/{student}/photo', [StudentController::class, 'photo'])->middleware('can:view-students')->name('photo');
        Route::get('/{student}/certificates', [CertificateController::class, 'forStudent'])->middleware('can:view-students')->name('certificates');
        Route::get('/{student}/guardian-nid/{side}', [StudentController::class, 'guardianNid'])
            ->whereIn('side', ['front', 'back'])
            ->middleware('can:view-students')
            ->name('guardian-nid');
        Route::get('/{student}', [StudentController::class, 'show'])->middleware('can:view-students')->name('show');
        Route::get('/{student}/edit', [StudentController::class, 'edit'])->middleware('can:edit-students')->name('edit');
        Route::put('/{student}', [StudentController::class, 'update'])->middleware('can:edit-students')->name('update');
    });

    // Attendance
    Route::prefix('attendance')->name('attendance.')->middleware('module:attendance')->group(function (): void {
        Route::get('/', [AttendanceController::class, 'index'])->middleware('can:take-attendance')->name('index');
        Route::post('/', [AttendanceController::class, 'store'])->middleware('can:take-attendance')->name('store');
    });

    // Fees & Collection (staff only; parents get their own portal routes later)
    Route::prefix('fees')->name('fees.')->middleware('module:fees')->group(function (): void {
        Route::get('/', [FeeController::class, 'index'])->middleware('can:collect-fees')->name('index');
        Route::post('/{invoice}/collect', [FeeController::class, 'collect'])->middleware('can:collect-fees')->name('collect');
        Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->middleware('can:collect-fees')->name('receipts.show');
    });

    // Certificates (issued per student, under students module)
    Route::prefix('certificates')->name('certificates.')->middleware('module:students')->group(function (): void {
        Route::get('/', [CertificateController::class, 'index'])->middleware('can:view-students')->name('index');
        Route::post('/', [CertificateController::class, 'store'])->middleware('can:create-students')->name('store');
        Route::get('/{certificate}', [CertificateController::class, 'show'])->middleware('can:view-students')->name('show');
        Route::get('/{certificate}/document', [CertificateController::class, 'document'])->middleware('can:view-students')->name('document');
        Route::get('/{certificate}/pdf', [CertificateController::class, 'pdf'])->middleware('can:view-students')->name('pdf');
    });

    // Exams & Results
    Route::prefix('exams')->name('exams.')->middleware('module:exams')->group(function (): void {
        Route::get('/', [ExamController::class, 'index'])->middleware('can:view-exams')->name('index');
        Route::post('/', [ExamController::class, 'store'])->middleware('can:manage-exams')->name('store');
        Route::get('/{exam}', [ExamController::class, 'show'])->middleware('can:view-exams')->name('show');
        Route::put('/{exam}', [ExamController::class, 'update'])->middleware('can:manage-exams')->name('update');
        Route::post('/{exam}/publish', [ExamController::class, 'publish'])->middleware('can:publish-results')->name('publish');
        Route::post('/{exam}/unpublish', [ExamController::class, 'unpublish'])->middleware('can:publish-results')->name('unpublish');
        Route::get('/{exam}/results/pdf', [ExamController::class, 'exportResultsPdf'])->middleware('can:view-exams')->name('results.pdf');
        Route::get('/{exam}/routine', [ExamRoutineController::class, 'show'])->middleware('can:view-exams')->name('routine');
        Route::put('/{exam}/routine', [ExamRoutineController::class, 'update'])->middleware('can:manage-exams')->name('routine.update');
        Route::get('/{exam}/routine/print', [ExamRoutineController::class, 'print'])->middleware('can:view-exams')->name('routine.print');
        Route::get('/{exam}/admit-cards', [ExamRoutineController::class, 'admitCards'])->middleware('can:manage-exams')->name('admit-cards');
        Route::get('/{exam}/marks', [ExamController::class, 'editMarks'])->middleware('can:enter-marks')->name('marks.edit');
        Route::put('/{exam}/marks', [ExamController::class, 'updateMarks'])->middleware('can:enter-marks')->name('marks.update');
    });

    // Student Academic Transcripts & PDF Export
    Route::middleware(['module:exams', 'can:view-exams'])->group(function (): void {
        Route::get('/students/{student}/transcript', [TranscriptController::class, 'show'])->name('students.transcript.show');
        Route::get('/students/{student}/transcript/pdf', [TranscriptController::class, 'pdf'])->name('students.transcript.pdf');
    });

    // Notices & SMS
    Route::prefix('routines')->name('routines.')->group(function (): void {
        Route::get('/', [ClassRoutineController::class, 'index'])->middleware('can:view-students')->name('index');
        Route::put('/', [ClassRoutineController::class, 'update'])->middleware('can:manage-classes')->name('update');
        Route::get('/{section}/print', [ClassRoutineController::class, 'print'])->middleware('can:view-students')->name('print');
    });

    Route::prefix('notices')->name('notices.')->middleware('module:notices')->group(function (): void {
        Route::get('/', [NoticeController::class, 'index'])->middleware('can:view-notices')->name('index');
        Route::post('/', [NoticeController::class, 'store'])->middleware('can:send-notices')->name('store');
    });

    // Parent portal (read only, own children only)
    Route::prefix('portal')->name('portal.')->middleware('module:portal')->group(function (): void {
        Route::get('/', [PortalController::class, 'index'])->middleware('can:view-portal')->name('index');
        Route::get('/children/{student}', [PortalController::class, 'show'])->middleware('can:view-portal')->name('children.show');
        Route::get('/children/{student}/transcript/pdf', [PortalController::class, 'transcriptPdf'])->middleware('can:view-portal')->name('children.transcript.pdf');
    });

    // Accounts: expenses, monthly summary, daily cash book
    Route::prefix('accounts')->name('accounts.')->middleware('module:accounts')->group(function (): void {
        Route::get('/', [AccountsController::class, 'index'])->middleware('can:view-accounts')->name('index');
        Route::get('/expenses', [AccountsController::class, 'expenses'])->middleware('can:view-accounts')->name('expenses');
        Route::post('/expenses', [AccountsController::class, 'storeExpense'])->middleware('can:manage-expenses')->name('expenses.store');
        Route::post('/expenses/{expense}/void', [AccountsController::class, 'voidExpense'])->middleware('can:manage-expenses')->name('expenses.void');
        Route::post('/categories', [AccountsController::class, 'storeCategory'])->middleware('can:manage-expenses')->name('categories.store');
        Route::get('/cash-book', [AccountsController::class, 'cashBook'])->middleware('can:view-accounts')->name('cash-book');
    });

    // Inventory (owner and accountant)
    Route::prefix('inventory')->name('inventory.')->middleware('module:inventory')->group(function (): void {
        Route::get('/', [InventoryController::class, 'index'])->middleware('can:manage-inventory')->name('index');
        Route::post('/', [InventoryController::class, 'store'])->middleware('can:manage-inventory')->name('store');
        Route::get('/{item}', [InventoryController::class, 'show'])->middleware('can:manage-inventory')->name('show');
        Route::post('/{item}/movements', [InventoryController::class, 'storeMovement'])->middleware('can:manage-inventory')->name('movements.store');
    });

    // Staff (owner only)
    Route::prefix('staff')->name('staff.')->middleware('module:payroll')->group(function (): void {
        Route::get('/', [StaffController::class, 'index'])->middleware('can:manage-staff')->name('index');
        Route::get('/create', [StaffController::class, 'create'])->middleware('can:manage-staff')->name('create');
        Route::post('/', [StaffController::class, 'store'])->middleware('can:manage-staff')->name('store');
        Route::get('/{staff}/edit', [StaffController::class, 'edit'])->middleware('can:manage-staff')->name('edit');
        Route::put('/{staff}', [StaffController::class, 'update'])->middleware('can:manage-staff')->name('update');
    });

    // Payroll (owner only)
    Route::prefix('payroll')->name('payroll.')->middleware('module:payroll')->group(function (): void {
        Route::get('/', [PayrollController::class, 'index'])->middleware('can:manage-payroll')->name('index');
        Route::post('/generate', [PayrollController::class, 'generate'])->middleware('can:manage-payroll')->name('generate');
        Route::get('/{payslip}', [PayrollController::class, 'show'])->middleware('can:manage-payroll')->name('show');
        Route::get('/{payslip}/document', [PayrollController::class, 'document'])->middleware('can:manage-payroll')->name('document');
        Route::put('/{payslip}', [PayrollController::class, 'update'])->middleware('can:manage-payroll')->name('update');
        Route::post('/{payslip}/pay', [PayrollController::class, 'pay'])->middleware('can:manage-payroll')->name('pay');
    });

    // Transport: routes, vehicles and student assignments
    Route::prefix('transport')->name('transport.')->middleware('module:transport')->group(function (): void {
        Route::get('/', [TransportController::class, 'index'])->middleware('can:view-transport')->name('index');
        Route::get('/routes/create', [TransportController::class, 'create'])->middleware('can:manage-transport')->name('routes.create');
        Route::post('/routes', [TransportController::class, 'store'])->middleware('can:manage-transport')->name('routes.store');
        Route::get('/routes/{transportRoute}', [TransportController::class, 'show'])->middleware('can:view-transport')->name('routes.show');
        Route::get('/routes/{transportRoute}/print', [TransportController::class, 'print'])->middleware('can:view-transport')->name('routes.print');
        Route::get('/routes/{transportRoute}/edit', [TransportController::class, 'edit'])->middleware('can:manage-transport')->name('routes.edit');
        Route::put('/routes/{transportRoute}', [TransportController::class, 'update'])->middleware('can:manage-transport')->name('routes.update');
        Route::post('/routes/{transportRoute}/students', [TransportController::class, 'assign'])->middleware('can:manage-transport')->name('routes.assign');
        Route::delete('/assignments/{assignment}', [TransportController::class, 'unassign'])->middleware('can:manage-transport')->name('assignments.destroy');

        Route::get('/vehicles/create', [TransportVehicleController::class, 'create'])->middleware('can:manage-transport')->name('vehicles.create');
        Route::post('/vehicles', [TransportVehicleController::class, 'store'])->middleware('can:manage-transport')->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [TransportVehicleController::class, 'edit'])->middleware('can:manage-transport')->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [TransportVehicleController::class, 'update'])->middleware('can:manage-transport')->name('vehicles.update');
    });
});
