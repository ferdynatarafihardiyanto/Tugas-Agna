<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResidentController extends Controller
{
    public function __construct(private readonly MediaStorageService $media)
    {
    }

    /**
     * Ringkasan data hunian pribadi untuk dashboard penghuni.
     */
    public function dashboardSummary(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->buildSummaryForUser($request->user()->id),
        ]);
    }

    /**
     * Susun ringkasan data hunian pribadi untuk API maupun preload view dashboard penghuni.
     */
    public function buildSummaryForUser(int $userId): array
    {
        $tenancy = DB::table('tenancies')
            ->join('rooms', 'tenancies.room_id', '=', 'rooms.id')
            ->where('tenancies.user_id', $userId)
            ->where('tenancies.status', 'aktif')
            ->select(
                'tenancies.*',
                'rooms.name as room_name',
                'rooms.room_code',
                'rooms.room_type',
                'rooms.room_size',
                'rooms.slug as room_slug',
                'rooms.image_url as room_image_url'
            )
            ->orderByDesc('tenancies.id')
            ->first();

        $latestPayment = DB::table('resident_payments')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->first();

        $activeLaundry = DB::table('laundry_orders')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->first();

        $openComplaintsCount = DB::table('resident_complaints')
            ->where('user_id', $userId)
            ->where('status', '!=', 'selesai')
            ->count();

        $announcements = DB::table('announcements')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $kostProfile = DB::table('kost_profiles')->where('id', 1)->first();
        $laundryService = DB::table('laundry_services')->where('id', 1)->first();

        return [
            'tenancy' => $tenancy,
            'latest_payment' => $latestPayment,
            'active_laundry' => $activeLaundry,
            'open_complaints_count' => $openComplaintsCount,
            'announcements' => $announcements,
            'wifi' => [
                'wifi_name' => $kostProfile->wifi_name ?? null,
                'wifi_password' => $kostProfile->wifi_password ?? null,
                'quiet_hours' => $kostProfile->quiet_hours ?? null,
                'contact_phone' => $kostProfile->contact_phone ?? null,
            ],
            'laundry_service' => $laundryService,
        ];
    }

    /**
     * Daftar tagihan & riwayat pembayaran milik penghuni login.
     */
    public function payments(Request $request)
    {
        $items = DB::table('resident_payments')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * Kirim konfirmasi & bukti pembayaran tagihan oleh penghuni.
     */
    public function submitPaymentProof(Request $request, int $id)
    {
        $payment = DB::table('resident_payments')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Tagihan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'payment_method' => 'required|string|max:50',
            'proof_file' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $proofUrl = $payment->proof_url;
        if ($request->hasFile('proof_file')) {
            $newProof = $this->media->uploadImage($request->file('proof_file'), 'payments', false);
            $this->media->deleteImage($payment->proof_url);
            $proofUrl = $newProof;
        }

        DB::table('resident_payments')
            ->where('id', $id)
            ->update([
                'payment_method' => $validated['payment_method'],
                'proof_url' => $proofUrl,
                'status' => 'menunggu_verifikasi',
                'paid_at' => now(),
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Konfirmasi pembayaran berhasil dikirim. Menunggu verifikasi admin.',
        ]);
    }

    /**
     * Daftar keluhan fasilitas milik penghuni login.
     */
    public function complaints(Request $request)
    {
        $items = DB::table('resident_complaints')
            ->leftJoin('rooms', 'resident_complaints.room_id', '=', 'rooms.id')
            ->where('resident_complaints.user_id', $request->user()->id)
            ->select('resident_complaints.*', 'rooms.name as room_name', 'rooms.room_code')
            ->orderByDesc('resident_complaints.id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * Buat laporan keluhan fasilitas baru oleh penghuni.
     */
    public function storeComplaint(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|in:fasilitas,kebersihan,keamanan,listrik_air,lainnya',
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:2000',
            'photo_file' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $activeTenancy = DB::table('tenancies')
            ->where('user_id', $request->user()->id)
            ->where('status', 'aktif')
            ->orderByDesc('id')
            ->first();

        $photoUrl = null;
        if ($request->hasFile('photo_file')) {
            $photoUrl = $this->media->uploadImage($request->file('photo_file'), 'complaints', false);
        }

        $id = DB::table('resident_complaints')->insertGetId([
            'user_id' => $request->user()->id,
            'room_id' => $activeTenancy?->room_id,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'photo_url' => $photoUrl,
            'status' => 'baru',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan keluhan berhasil dikirim ke pengelola.',
            'data' => ['id' => $id],
        ], 201);
    }

    /**
     * Daftar pesanan laundry milik penghuni login beserta informasi tarif layanan.
     */
    public function laundryOrders(Request $request)
    {
        $orders = DB::table('laundry_orders')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        $service = DB::table('laundry_services')->where('id', 1)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'orders' => $orders,
                'service' => $service,
            ],
        ]);
    }

    /**
     * Ajukan permintaan laundry baru oleh penghuni login.
     */
    public function storeLaundryOrder(Request $request)
    {
        $service = DB::table('laundry_services')->where('id', 1)->first();
        $minWeight = (float) ($service->minimum_weight ?? 1);

        $validated = $request->validate([
            'weight_kg' => 'required|numeric|min:' . max(0.5, $minWeight) . '|max:50',
            'notes' => 'nullable|string|max:255',
        ]);

        $weight = (float) $validated['weight_kg'];
        $pricePerKg = (float) ($service->price_per_kg ?? 7000);
        $estimatedDays = (int) ($service->estimated_days ?? 2);

        $id = DB::table('laundry_orders')->insertGetId([
            'user_id' => $request->user()->id,
            'weight_kg' => $weight,
            'total_price' => round($weight * $pricePerKg, 2),
            'status' => 'menunggu_diambil',
            'notes' => $validated['notes'] ?? null,
            'estimated_done_at' => now()->addDays($estimatedDays)->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan laundry berhasil dicatat.',
            'data' => ['id' => $id],
        ], 201);
    }
}
