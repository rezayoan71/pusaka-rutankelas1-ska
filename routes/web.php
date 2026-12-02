<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\FolderController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ArchiveFileController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsSuperadmin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Hanya untuk tamu (belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

// Hanya untuk user yang sudah login dan akunnya aktif
Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Pegawai per divisi: employees.index / create / store / show / edit / update / destroy
    Route::resource('pegawai', EmployeeController::class)
        ->parameters(['pegawai' => 'employee'])
        ->names('employees');

    // Arsip: archives.index / create / store / show / edit / update / destroy
    Route::resource('arsip', ArchiveController::class)
        ->parameters(['arsip' => 'archive'])
        ->names('archives');

    // Lihat & unduh PDF. scopeBindings: {file} harus milik {archive}
    Route::scopeBindings()->group(function () {
        Route::get('arsip/{archive}/file/{file}', [ArchiveFileController::class, 'show'])
            ->name('archives.files.show');
        Route::get('arsip/{archive}/file/{file}/unduh', [ArchiveFileController::class, 'download'])
            ->name('archives.files.download');
    });

    // Khusus superadmin: /admin/...
    Route::middleware(EnsureUserIsSuperadmin::class)
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('folder', FolderController::class)
                ->parameters(['folder' => 'folder'])->names('folders')->except('show');

            Route::resource('divisi', DivisionController::class)
                ->parameters(['divisi' => 'division'])->names('divisions')->except('show');

            Route::resource('user', UserController::class)
                ->parameters(['user' => 'user'])->names('users')->except('show');
            Route::patch('user/{user}/status', [UserController::class, 'toggle'])->name('users.toggle');

            Route::get('log', [ActivityLogController::class, 'index'])->name('logs.index');
        });
});
