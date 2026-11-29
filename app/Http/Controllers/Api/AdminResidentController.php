<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PublicCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminResidentController extends Controller
{
    public function __construct(private readonly PublicCatalogService $catalog)
    {
    }

    /**
     * Ambil seluruh data operasional penghuni, tagihan, keluhan, laundry, pengumuman, dan Wi-Fi untuk admin.
     */
    public function overview()
    {
        $users = DB::table('users')
            ->whereIn('role', ['penghuni', 'user', 'pengunjung'])
            ->select('id', 'name', 'email', 'role', 'phone', 'occupation', 'created_at')
            ->orderByDesc('id')
            ->get();

        $tenancies = DB::table('tenancies')
            ->join('users', 'tenancies.user_id', '=', 'users.id')
            ->join('rooms', 'tenancies.room_id', '=', 'rooms.id')
            ->select(
                'tenancies.*',
                'users.name as user_name',
                'users.email as user_email',
                'rooms.name as room_name',
                'rooms.room_code'
            )
            ->orderByDesc('tenancies.id')
            ->get();

        $payments = DB::table('resident_payments')
            ->join('users', 'resident_payments.user_id', '=', 'users.id')
            ->leftJoin('tenancies', 'resident_payments.tenancy_id', '=', 'tenancies.id')
            ->leftJoin('rooms', 'tenancies.room_id', '=', 'rooms.id')
            ->select(
                'resident_payments.*',
                'users.name as user_name',
                'users.email as user_email',
                'tenancies.room_number',
                'rooms.name as room_name'
            )
            ->orderByDesc('resident_payments.id')
            ->get();

        $complaints = DB::table('resident_complaints')
            ->join('users', 'resident_complaints.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'resident_complaints.room_id', '=', 'rooms.id')
            ->select(
                'resident_complaints.*',
                'users.name as user_name',
                'users.email as user_email',
                'rooms.name as room_name',
                'rooms.room_code'
            )
            ->orderByDesc('resident_complaints.id')
            ->get();

        $laundryOrders = DB::table('laundry_orders')
            ->join('users', 'laundry_orders.user_id', '=', 'users.id')
            ->select('laundry_orders.*', 'users.name as user_name', 'users.email as user_email')
            ->orderByDesc('laundry_orders.id')
            ->get();

        $announcements = DB::table('announcements')
            ->orderByDesc('id')
            ->get();

        $rooms = DB::table('rooms')
            ->where('is_active', true)
            ->select('id', 'room_code', 'name', 'monthly_price')
            ->orderBy('room_code')
            ->get();

        $profile = DB::table('kost_profiles')->where('id', 1)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
                'tenancies' => $tenancies,
                'payments' => $payments,
                'complaints' => $complaints,
                'laundry_orders' => $laundryOrders,
                'announcements' => $announcements,
                'rooms' => $rooms,
                'wifi' => [
                    'wifi_name' => $profile->wifi_name ?? null,
                    'wifi_password' => $profile->wifi_password ?? null,
                ],
            ],
        ]);
    }

    /**
     * Ubah peran akun antara pengunjung dan penghuni oleh admin.
     */
    public function updateUserRole(Request $request, int $id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        if (!$user || in_array($user->role, ['admin', 'super_admin'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengguna tidak ditemukan atau tidak dapat diubah.',
            ], 404);
        }

        $validated = $request->validate([
            'role' => 'required|in:penghuni,pengunjung',
        ]);

        DB::table('users')
            ->where('id', $id)
            ->update([
                'role' => $validated['role'],
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Peran pengguna berhasil diperbarui.',
        ]);
    }

    /**
     * Tetapkan penghuni ke kamar dan jadwal jatuh tempo sewa.
     */
    public function storeTenancy(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'room_id' => 'required|integer|exists:rooms,id',
            'room_number' => 'nullable|string|max:30',
            'start_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:start_date',
            'monthly_rent' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $targetUser = DB::table('users')->where('id', $validated['user_id'])->first();
        if (!$targetUser || in_array($targetUser->role, ['admin', 'super_admin'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak dapat dijadikan penghuni kamar.',
            ], 422);
        }

        if ($targetUser->role !== 'penghuni') {
            DB::table('users')
                ->where('id', $targetUser->id)
                ->update(['role' => 'penghuni', 'updated_at' => now()]);
        }

        DB::table('tenancies')
            ->where('user_id', $validated['user_id'])
            ->where('status', 'aktif')
            ->update(['status' => 'selesai', 'updated_at' => now()]);

        $id = DB::table('tenancies')->insertGetId([
            'user_id' => $validated['user_id'],
            'room_id' => $validated['room_id'],
            'room_number' => $validated['room_number'] ?? null,
            'start_date' => $validated['start_date'],
            'due_date' => $validated['due_date'],
            'monthly_rent' => $validated['monthly_rent'],
            'status' => 'aktif',
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Penempatan kamar penghuni berhasil disimpan.',
            'data' => ['id' => $id],
        ], 201);
    }

    /**
     * Tandai masa sewa penghuni selesai.
     */
    public function endTenancy(int $id)
    {
        $tenancy = DB::table('tenancies')->where('id', $id)->first();
        if (!$tenancy) {
            return response()->json([
                'success' => false,
                'message' => 'Data hunian tidak ditemukan.',
            ], 404);
        }

        DB::table('tenancies')
            ->where('id', $id)
            ->update(['status' => 'selesai', 'updated_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Masa sewa penghuni ditandai selesai.',
        ]);
    }

    /**
     * Buat tagihan sewa untuk penghuni.
     */
    public function storePayment(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'billing_month' => 'required|string|max:40',
            'amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'status' => 'nullable|in:belum_lunas,lunas',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $tenancy = DB::table('tenancies')
            ->where('user_id', $validated['user_id'])
            ->where('status', 'aktif')
            ->orderByDesc('id')
            ->first();

        $status = $validated['status'] ?? 'belum_lunas';

        $id = DB::table('resident_payments')->insertGetId([
            'tenancy_id' => $tenancy?->id,
            'user_id' => $validated['user_id'],
            'billing_month' => $validated['billing_month'],
            'amount' => $validated['amount'],
            'due_date' => $validated['due_date'],
            'status' => $status,
            'paid_at' => $status === 'lunas' ? now() : null,
            'admin_note' => $validated['admin_note'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tagihan penghuni berhasil dibuat.',
            'data' => ['id' => $id],
        ], 201);
    }

    /**
     * Verifikasi atau ubah status pembayaran tagihan penghuni.
     */
    public function updatePaymentStatus(Request $request, int $id)
    {
        $payment = DB::table('resident_payments')->where('id', $id)->first();
        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Tagihan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:belum_lunas,menunggu_verifikasi,lunas,ditolak',
            'admin_note' => 'nullable|string|max:500',
        ]);

        DB::table('resident_payments')
            ->where('id', $id)
            ->update([
                'status' => $validated['status'],
                'admin_note' => $validated['admin_note'] ?? $payment->admin_note,
                'paid_at' => $validated['status'] === 'lunas' ? ($payment->paid_at ?? now()) : $payment->paid_at,
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Status pembayaran berhasil diperbarui.',
        ]);
    }

    /**
     * Perbarui status dan tanggapan laporan keluhan penghuni.
     */
    public function updateComplaintStatus(Request $request, int $id)
    {
        $complaint = DB::table('resident_complaints')->where('id', $id)->first();
        if (!$complaint) {
            return response()->json([
                'success' => false,
                'message' => 'Keluhan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:baru,diproses,selesai',
            'admin_response' => 'nullable|string|max:1000',
        ]);

        DB::table('resident_complaints')
            ->where('id', $id)
            ->update([
                'status' => $validated['status'],
                'admin_response' => $validated['admin_response'] ?? $complaint->admin_response,
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Status keluhan berhasil diperbarui.',
        ]);
    }

    /**
     * Perbarui status order laundry penghuni.
     */
    public function updateLaundryOrderStatus(Request $request, int $id)
    {
        $order = DB::table('laundry_orders')->where('id', $id)->first();
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order laundry tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:menunggu_diambil,dicuci,siap_diambil,selesai',
            'weight_kg' => 'nullable|numeric|min:0.5|max:50',
            'total_price' => 'nullable|numeric|min:0',
        ]);

        DB::table('laundry_orders')
            ->where('id', $id)
            ->update([
                'status' => $validated['status'],
                'weight_kg' => $validated['weight_kg'] ?? $order->weight_kg,
                'total_price' => $validated['total_price'] ?? $order->total_price,
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Status order laundry berhasil diperbarui.',
        ]);
    }

    /**
     * Terbitkan pengumuman baru untuk penghuni.
     */
    public function storeAnnouncement(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|string|max:2000',
            'category' => 'required|in:umum,tagihan,perawatan,aturan',
        ]);

        $id = DB::table('announcements')->insertGetId([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil diterbitkan.',
            'data' => ['id' => $id],
        ], 201);
    }

    /**
     * Hapus pengumuman.
     */
    public function deleteAnnouncement(int $id)
    {
        DB::table('announcements')->where('id', $id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil dihapus.',
        ]);
    }

    /**
     * Perbarui informasi Wi-Fi khusus penghuni.
     */
    public function updateWifi(Request $request)
    {
        $validated = $request->validate([
            'wifi_name' => 'nullable|string|max:80',
            'wifi_password' => 'nullable|string|max:80',
        ]);

        DB::table('kost_profiles')
            ->where('id', 1)
            ->update([
                'wifi_name' => $validated['wifi_name'] ?? null,
                'wifi_password' => $validated['wifi_password'] ?? null,
                'updated_at' => now(),
            ]);

        $this->catalog->forgetCatalogCache();

        return response()->json([
            'success' => true,
            'message' => 'Informasi Wi-Fi penghuni berhasil disimpan.',
        ]);
    }
}
