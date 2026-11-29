<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminResidentController;
use App\Http\Controllers\Api\OmahAmahController;
use App\Http\Controllers\Api\ResidentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// API Publik (Read-only Katalog & Info Kost)
Route::get('/rooms', [OmahAmahController::class, 'rooms']);
Route::get('/rooms/{slug}', [OmahAmahController::class, 'roomDetail']);
Route::get('/facilities', [OmahAmahController::class, 'facilities']);
Route::get('/faqs', [OmahAmahController::class, 'faqs']);
Route::get('/profile', [OmahAmahController::class, 'profile']);
Route::get('/laundry', [OmahAmahController::class, 'getLaundry']);

// API Publik Interaktif (Pesan, Chatbot, Register, Reset Password)
Route::post('/inquiries', [OmahAmahController::class, 'storeInquiry']);
Route::post('/chatbot', [OmahAmahController::class, 'askChatbot']);
Route::post('/register', [OmahAmahController::class, 'registerUser']);
Route::post('/forgot-password', [OmahAmahController::class, 'forgotPassword']);
Route::post('/reset-password', [OmahAmahController::class, 'resetPassword']);

// API Khusus Administrator (Wajib Login & Role Admin/Super Admin)
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    // CRUD Kamar
    Route::get('/rooms/id/{id}', [OmahAmahController::class, 'showRoom']);
    Route::post('/rooms', [OmahAmahController::class, 'storeRoom']);
    Route::put('/rooms/{id}', [OmahAmahController::class, 'updateRoom']);
    Route::delete('/rooms/{id}', [OmahAmahController::class, 'destroyRoom']);

    // CRUD Fasilitas
    Route::post('/facilities', [OmahAmahController::class, 'storeFacility']);
    Route::put('/facilities/{id}', [OmahAmahController::class, 'updateFacility']);
    Route::delete('/facilities/{id}', [OmahAmahController::class, 'destroyFacility']);

    // Informasi Kost
    Route::put('/profile', [OmahAmahController::class, 'updateProfile']);

    // Layanan Laundry
    Route::put('/laundry/{id}', [OmahAmahController::class, 'updateLaundry']);

    // Pesan dan Pertanyaan
    Route::get('/inquiries', [OmahAmahController::class, 'getInquiries']);
    Route::put('/inquiries/{id}', [OmahAmahController::class, 'updateInquiryStatus']);

    // Pengaturan Admin
    Route::get('/admin-profile', [OmahAmahController::class, 'getAdminProfile']);
    Route::post('/admin-profile', [OmahAmahController::class, 'updateAdminProfile']);
    Route::post('/admin/password', [OmahAmahController::class, 'updateAdminPassword']);
    Route::get('/notification-settings', [OmahAmahController::class, 'getNotificationSettings']);
    Route::post('/notification-settings', [OmahAmahController::class, 'updateNotificationSettings']);

    // Kelola Penghuni, Tagihan, Keluhan, Laundry Penghuni, Pengumuman & Wi-Fi
    Route::get('/admin/residents/overview', [AdminResidentController::class, 'overview']);
    Route::put('/admin/users/{id}/role', [AdminResidentController::class, 'updateUserRole']);
    Route::post('/admin/tenancies', [AdminResidentController::class, 'storeTenancy']);
    Route::put('/admin/tenancies/{id}/end', [AdminResidentController::class, 'endTenancy']);
    Route::post('/admin/payments', [AdminResidentController::class, 'storePayment']);
    Route::put('/admin/payments/{id}', [AdminResidentController::class, 'updatePaymentStatus']);
    Route::put('/admin/complaints/{id}', [AdminResidentController::class, 'updateComplaintStatus']);
    Route::put('/admin/laundry-orders/{id}', [AdminResidentController::class, 'updateLaundryOrderStatus']);
    Route::post('/admin/announcements', [AdminResidentController::class, 'storeAnnouncement']);
    Route::delete('/admin/announcements/{id}', [AdminResidentController::class, 'deleteAnnouncement']);
    Route::put('/admin/wifi', [AdminResidentController::class, 'updateWifi']);
});

// API Khusus Penghuni Kos (Wajib Login Role Penghuni)
Route::middleware(['auth:sanctum', 'role:penghuni,user'])
    ->prefix('resident')
    ->group(function () {
        Route::get('/dashboard-summary', [ResidentController::class, 'dashboardSummary']);
        Route::get('/payments', [ResidentController::class, 'payments']);
        Route::post('/payments/{id}/proof', [ResidentController::class, 'submitPaymentProof']);
        Route::get('/complaints', [ResidentController::class, 'complaints']);
        Route::post('/complaints', [ResidentController::class, 'storeComplaint']);
        Route::get('/laundry-orders', [ResidentController::class, 'laundryOrders']);
        Route::post('/laundry-orders', [ResidentController::class, 'storeLaundryOrder']);
    });

// API User (Sanctum)
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
