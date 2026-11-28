<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\RoomController;
use App\Http\Controllers\Auth\AuthController;

/*
|--------------------------------------------------------------------------
| ROUTE UTAMA (LANDING PAGE)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $kostProfile = null;
    $totalRooms = 21;
    $totalRoomTypes = 3;
    $laundry = null;

    try {
        $kostProfile = DB::table('kost_profiles')->first();
        $activeRoomsCount = DB::table('rooms')->where('is_active', true)->count();
        if ($activeRoomsCount > 0) {
            $totalRooms = $activeRoomsCount;
        }
        $typeCount = DB::table('rooms')->where('is_active', true)->distinct('room_type')->count('room_type');
        if ($typeCount > 0) {
            $totalRoomTypes = $typeCount;
        }
        $laundry = DB::table('laundry_services')->where('id', 1)->first();
    } catch (\Throwable $e) {
        // Fallback ke konten default landing page jika tabel belum dimigrasi
    }

    return view('landing', compact('kostProfile', 'totalRooms', 'totalRoomTypes', 'laundry'));
})->name('home');


/*
|--------------------------------------------------------------------------
| ROUTE LOGIN PENGHUNI & LOGIN ADMIN (/admin)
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

    return view('welcome', ['isAdminLogin' => true]);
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
| ROUTE USER (PENGHUNI) — AKSES LANGSUNG TANPA LOGIN DARI LANDING PAGE
|--------------------------------------------------------------------------
*/

Route::prefix('user')
    ->name('user.')
    ->group(function () {
        // Dashboard User (tanpa login)
        Route::view('/dashboard', 'user.dashboard')
            ->name('dashboard');

        // Informasi Kost (tanpa login)
        Route::view('/informasi-kost', 'user.inform')
            ->name('inform');

        // Kamar dan Fasilitas — DINAMIS dari database (tanpa login)
        Route::get('/rooms', [RoomController::class, 'index'])
            ->name('rooms');

        // Detail kamar — dinamis berdasarkan slug (tanpa login)
        Route::get('/rooms/{slug}', [RoomController::class, 'show'])
            ->name('rooms.show');

        // Chatbot AI (tanpa login)
        Route::view('/chatbot', 'user.chatbot')
            ->name('chatbot');

        /*
        |------------------------------------------------------------------
        | PROFIL USER — TETAP BUTUH LOGIN
        |------------------------------------------------------------------
        */
        Route::middleware(['auth'])->group(function () {
            Route::get('/profile', [ProfileController::class, 'index'])
                ->name('profile');

            Route::patch('/profile', [ProfileController::class, 'update'])
                ->name('profile.update');

            Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])
                ->name('profile.photo');

            Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
                ->name('profile.password');
        });
    });


/*
|--------------------------------------------------------------------------
| ROUTE LOGOUT
|--------------------------------------------------------------------------
*/

Route::post('/logout', function () {
    $wasAdmin = in_array(Auth::user()?->role, ['admin', 'super_admin'], true);

    Auth::logout();

    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect($wasAdmin ? route('admin.login') : '/')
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
