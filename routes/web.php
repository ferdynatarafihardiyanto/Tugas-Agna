<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\RoomController;
use App\Http\Controllers\Auth\AuthController;
use App\Services\PublicCatalogService;

/*
|--------------------------------------------------------------------------
| ROUTE UTAMA (LANDING PAGE)
|--------------------------------------------------------------------------
*/

Route::get('/', function (PublicCatalogService $catalog) {
    return view('landing', $catalog->getLandingSummary());
})->name('home');


/*
|--------------------------------------------------------------------------
| ROUTE LOGIN TERPADU (ADMIN & PENGHUNI)
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    if (Auth::check()) {
        if (in_array(Auth::user()->role, ['admin', 'super_admin'], true)) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('user.dashboard');
    }

    return view('welcome', ['isAdminLogin' => false]);
})->name('login');

Route::get('/admin', function () {
    if (Auth::check() && in_array(Auth::user()->role, ['admin', 'super_admin'], true)) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('admin.login');


/*
|--------------------------------------------------------------------------
| ROUTE LOGIN / LOGOUT AJAX (SESSION LARAVEL)
|--------------------------------------------------------------------------
*/

Route::post('/api/login', [AuthController::class, 'login']);

Route::post('/api/logout', [AuthController::class, 'logout']);


/*
|--------------------------------------------------------------------------
| ROUTE ADMIN (DIPROTEKSI AUTH + ROLE ADMIN)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/rooms', function () {
        return view('rooms');
    })->name('admin.rooms');

    Route::get('/facilities', function () {
        return view('facilities');
    })->name('admin.facilities');

    Route::get('/information', function () {
        return view('information');
    })->name('admin.information');

    Route::get('/laundry', function () {
        return view('laundry');
    })->name('admin.laundry');

    Route::get('/chatbot', function () {
        return view('chatbot');
    })->name('admin.chatbot');

    Route::get('/questions', function () {
        return view('questions');
    })->name('admin.questions');

    Route::get('/settings', function () {
        return view('settings');
    })->name('settings');
});


/*
|--------------------------------------------------------------------------
| ROUTE USER (PENGHUNI) — WAJIB LOGIN SEPERTI ADMIN
|--------------------------------------------------------------------------
*/

Route::prefix('user')
    ->name('user.')
    ->middleware(['auth'])
    ->group(function () {
        // Dashboard User (ter-cache + preload agar cepat)
        Route::get('/dashboard', function (PublicCatalogService $catalog) {
            return view('user.dashboard', [
                'initialCatalog' => $catalog->getUserDashboardPayload(),
            ]);
        })->name('dashboard');

        // Informasi Kost (ter-cache + preload agar cepat)
        Route::get('/informasi-kost', function (PublicCatalogService $catalog) {
            return view('user.inform', [
                'initialCatalog' => $catalog->getUserInformationPayload(),
            ]);
        })->name('inform');

        // Kamar dan Fasilitas — DINAMIS dari database
        Route::get('/rooms', [RoomController::class, 'index'])
            ->name('rooms');

        // Detail kamar — dinamis berdasarkan slug
        Route::get('/rooms/{slug}', [RoomController::class, 'show'])
            ->name('rooms.show');

        // Chatbot AI
        Route::view('/chatbot', 'user.chatbot')
            ->name('chatbot');

        // Profil User
        Route::get('/profile', [ProfileController::class, 'index'])
            ->name('profile');

        Route::patch('/profile', [ProfileController::class, 'update'])
            ->name('profile.update');

        Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])
            ->name('profile.photo');

        Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
            ->name('profile.password');
    });


/*
|--------------------------------------------------------------------------
| ROUTE LOGOUT
|--------------------------------------------------------------------------
*/

Route::post('/logout', function () {
    Auth::logout();

    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/')
        ->with('success', 'Berhasil logout.');
})->middleware('auth')->name('logout');


/*
|--------------------------------------------------------------------------
| ROUTE RESET PASSWORD
|--------------------------------------------------------------------------
*/

Route::get('/reset-password/{token}', function ($token) {
    return view('reset-password', [
        'token' => $token
    ]);
})->name('password.reset');
