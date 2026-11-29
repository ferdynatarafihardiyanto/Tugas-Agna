<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MediaStorageService;
use App\Services\PublicCatalogService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class OmahAmahController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $media,
        private readonly PublicCatalogService $catalog
    ) {
    }
    // =========================================================
    // 1. API KAMAR
    // =========================================================

    public function rooms()
    {
        $rooms = $this->catalog->getRoomsWithFacilities();

        return response()->json([
            'success' => true,
            'message' => 'Data kamar berhasil ditampilkan',
            'data' => $rooms
        ]);
    }

    public function roomDetail($slug)
    {
        $room = $this->catalog->getRoomDetailBySlug((string) $slug);

        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Kamar tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $room
        ]);
    }

    public function storeRoom(Request $request)
    {
        $validated = $request->validate([
            'room_code' => 'required|string|max:20|unique:rooms,room_code',
            'name' => 'required|string|max:100',
            'room_type' => 'required|string|max:40',
            'description' => 'nullable|string',
            'room_size' => 'nullable|string|max:50',
            'monthly_price' => 'nullable|numeric|min:0',
            'availability' => 'required|in:tersedia,penuh,perlu_konfirmasi',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'facilities' => 'nullable|array',
            'facilities.*' => 'integer|exists:facilities,id',
        ]);

        $slug = Str::slug($validated['name']);
        $originalSlug = $slug;
        $counter = 1;

        while (DB::table('rooms')->where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        $imagePath = null;

        if ($request->hasFile('image_file')) {
            try {
                $imagePath = $this->media->uploadImage($request->file('image_file'), 'rooms', true);
            } catch (\Throwable $e) {
                report($e);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengunggah gambar kamar.',
                ], 500);
            }
        }

        $id = DB::table('rooms')->insertGetId([
            'room_code' => $validated['room_code'],
            'name' => $validated['name'],
            'slug' => $slug,
            'room_type' => $validated['room_type'],
            'description' => $validated['description'] ?? null,
            'room_size' => $validated['room_size'] ?? null,
            'monthly_price' => $validated['monthly_price'] ?? null,
            'availability' => $validated['availability'],
            'image_url' => $imagePath,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!empty($validated['facilities'])) {
            foreach (array_unique($validated['facilities']) as $facilityId) {
                DB::table('room_facility')->insert([
                    'room_id' => $id,
                    'facility_id' => $facilityId,
                ]);
            }
        }

        $this->catalog->forgetCatalogCache($slug);

        return response()->json([
            'success' => true,
            'message' => 'Data kamar berhasil disimpan.',
            'data' => ['id' => $id]
        ], 201);
    }

    public function showRoom($id)
    {
        $room = DB::table('rooms')->where('id', $id)->first();

        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Kamar tidak ditemukan'
            ], 404);
        }

        $room->facilities = DB::table('facilities')
            ->join('room_facility', 'facilities.id', '=', 'room_facility.facility_id')
            ->where('room_facility.room_id', $room->id)
            ->select('facilities.id', 'facilities.name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $room
        ]);
    }

    public function updateRoom(Request $request, $id)
    {
        $room = DB::table('rooms')->where('id', $id)->first();

        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Kamar tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'room_code' => 'required|string|max:20|unique:rooms,room_code,' . $id,
            'name' => 'required|string|max:100',
            'room_type' => 'required|string|max:40',
            'description' => 'nullable|string',
            'room_size' => 'nullable|string|max:50',
            'monthly_price' => 'nullable|numeric|min:0',
            'availability' => 'required|in:tersedia,penuh,perlu_konfirmasi',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'facilities' => 'nullable|array',
            'facilities.*' => 'integer|exists:facilities,id',
        ]);

        $imagePath = $room->image_url;

        if ($request->hasFile('image_file')) {
            try {
                $newImagePath = $this->media->uploadImage($request->file('image_file'), 'rooms', true);
                $this->media->deleteImage($room->image_url);
                $imagePath = $newImagePath;
            } catch (\Throwable $e) {
                report($e);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengunggah gambar kamar.',
                ], 500);
            }
        }

        DB::table('rooms')
            ->where('id', $id)
            ->update([
                'room_code' => $validated['room_code'],
                'name' => $validated['name'],
                'room_type' => $validated['room_type'],
                'description' => array_key_exists('description', $validated) ? $validated['description'] : $room->description,
                'room_size' => array_key_exists('room_size', $validated) ? $validated['room_size'] : $room->room_size,
                'monthly_price' => $validated['monthly_price'] ?? null,
                'availability' => $validated['availability'],
                'image_url' => $imagePath,
                'updated_at' => now(),
            ]);

        if ($request->has('facilities') && is_array($request->facilities)) {
            DB::table('room_facility')->where('room_id', $id)->delete();
            foreach (array_unique($validated['facilities'] ?? []) as $facilityId) {
                DB::table('room_facility')->insert([
                    'room_id' => $id,
                    'facility_id' => $facilityId,
                ]);
            }
        }

        $this->catalog->forgetCatalogCache($room->slug ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Data kamar berhasil diperbarui.'
        ]);
    }

    public function destroyRoom($id)
    {
        $room = DB::table('rooms')->where('id', $id)->first();

        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Kamar tidak ditemukan.'
            ], 404);
        }

        $this->media->deleteImage($room->image_url);

        DB::table('room_facility')->where('room_id', $id)->delete();
        DB::table('rooms')->where('id', $id)->delete();

        $this->catalog->forgetCatalogCache($room->slug ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Kamar telah dihapus.'
        ]);
    }

    // =========================================================
    // 2. API FASILITAS
    // =========================================================

    public function facilities()
    {
        $data = $this->catalog->getActiveFacilities();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function storeFacility(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:facilities,name',
            'category' => 'required|in:kamar,bersama,layanan',
            'description' => 'nullable|string',
        ]);

        $id = DB::table('facilities')->insertGetId([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->catalog->forgetCatalogCache();

        return response()->json([
            'success' => true,
            'message' => 'Fasilitas berhasil disimpan.',
            'data' => ['id' => $id]
        ], 201);
    }

    public function updateFacility(Request $request, $id)
    {
        $facility = DB::table('facilities')->where('id', $id)->first();

        if (!$facility) {
            return response()->json([
                'success' => false,
                'message' => 'Fasilitas tidak ditemukan.'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:facilities,name,' . $id,
            'category' => 'required|in:kamar,bersama,layanan',
            'description' => 'nullable|string',
        ]);

        DB::table('facilities')
            ->where('id', $id)
            ->update([
                'name' => $validated['name'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
                'updated_at' => now(),
            ]);

        $this->catalog->forgetCatalogCache();

        return response()->json([
            'success' => true,
            'message' => 'Data fasilitas berhasil diperbarui.'
        ]);
    }

    public function destroyFacility($id)
    {
        $facility = DB::table('facilities')->where('id', $id)->first();

        if (!$facility) {
            return response()->json([
                'success' => false,
                'message' => 'Fasilitas tidak ditemukan.'
            ], 404);
        }

        DB::table('room_facility')->where('facility_id', $id)->delete();
        DB::table('facilities')->where('id', $id)->delete();

        $this->catalog->forgetCatalogCache();

        return response()->json([
            'success' => true,
            'message' => 'Fasilitas berhasil dihapus.'
        ]);
    }

    // =========================================================
    // 3. API INFORMASI KOST DAN FAQ
    // =========================================================

    public function profile()
    {
        $data = $this->catalog->getKostProfile();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'address' => 'nullable|string',
            'description' => 'nullable|string',
            'contact_name' => 'nullable|string|max:100',
            'contact_phone' => 'nullable|string|max:30',
            'visit_hours' => 'nullable|string|max:50',
            'quiet_hours' => 'nullable|string|max:50',
            'maps_link' => 'nullable|string',
        ]);

        $existing = DB::table('kost_profiles')->where('id', 1)->first();

        $payload = [
            'name' => $validated['name'],
            'address' => array_key_exists('address', $validated) ? $validated['address'] : ($existing->address ?? null),
            'description' => array_key_exists('description', $validated) ? $validated['description'] : ($existing->description ?? null),
            'contact_name' => array_key_exists('contact_name', $validated) ? $validated['contact_name'] : ($existing->contact_name ?? null),
            'contact_phone' => array_key_exists('contact_phone', $validated) ? $validated['contact_phone'] : ($existing->contact_phone ?? null),
            'visit_hours' => array_key_exists('visit_hours', $validated) ? $validated['visit_hours'] : ($existing->visit_hours ?? null),
            'quiet_hours' => array_key_exists('quiet_hours', $validated) ? $validated['quiet_hours'] : ($existing->quiet_hours ?? null),
            'maps_link' => array_key_exists('maps_link', $validated) ? $validated['maps_link'] : ($existing->maps_link ?? null),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('kost_profiles')->where('id', 1)->update($payload);
        } else {
            $payload['id'] = 1;
            $payload['created_at'] = now();
            DB::table('kost_profiles')->insert($payload);
        }

        $this->catalog->forgetCatalogCache();

        return response()->json([
            'success' => true,
            'message' => 'Informasi kost berhasil diperbarui.'
        ]);
    }

    public function faqs()
    {
        $data = $this->catalog->getActiveFaqs();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    // =========================================================
    // 4. API PESAN DAN PERTANYAAN
    // =========================================================

    public function storeInquiry(Request $request)
    {
        $validated = $request->validate([
            'sender_name' => 'required|string|max:120',
            'category' => 'required|in:kamar,harga,fasilitas,laundry,lainnya',
            'question' => 'required|string',
        ]);

        $id = DB::table('inquiries')->insertGetId([
            'sender_name' => $validated['sender_name'],
            'category' => $validated['category'],
            'source' => 'website',
            'question' => $validated['question'],
            'status' => 'baru',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pertanyaan berhasil dikirim.',
            'data' => ['id' => $id]
        ], 201);
    }

    public function getInquiries(Request $request)
    {
        $query = DB::table('inquiries')->orderBy('created_at', 'desc');

        if ($request->filled('source')) {
            $query->where('source', $request->query('source'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        $inquiries = $query->get();

        return response()->json([
            'success' => true,
            'data' => $inquiries
        ]);
    }

    public function updateInquiryStatus(Request $request, $id)
    {
        $inquiry = DB::table('inquiries')->where('id', $id)->first();

        if (!$inquiry) {
            return response()->json([
                'success' => false,
                'message' => 'Pertanyaan tidak ditemukan.'
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:baru,diproses,selesai',
            'answer' => 'nullable|string'
        ]);

        DB::table('inquiries')
            ->where('id', $id)
            ->update([
                'status' => $validated['status'],
                'answer' => $validated['answer'] ?? null,
                'updated_at' => now()
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Status pertanyaan telah diperbarui.'
        ]);
    }

    // =========================================================
    // 5. API LAUNDRY
    // =========================================================

    public function getLaundry()
    {
        $data = $this->catalog->getPrimaryLaundry();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function updateLaundry(Request $request, $id)
    {
        $validated = $request->validate([
            'service_name' => 'required|string|max:120',
            'price_per_kg' => 'nullable|numeric|min:0',
            'estimated_days' => 'nullable|integer|min:1',
            'minimum_weight' => 'nullable|numeric|min:0.1',
            'is_active' => 'required|boolean',
            'notes' => 'nullable|string',
            'contact_name' => 'nullable|string|max:100',
            'contact_wa' => 'nullable|string|max:30',
        ]);

        $existing = DB::table('laundry_services')->where('id', $id)->first();

        $payload = [
            'service_name' => $validated['service_name'],
            'price_per_kg' => $validated['price_per_kg'] ?? null,
            'estimated_days' => $validated['estimated_days'] ?? null,
            'minimum_weight' => $validated['minimum_weight'] ?? 3.0,
            'is_active' => $validated['is_active'],
            'notes' => $validated['notes'] ?? null,
            'contact_name' => array_key_exists('contact_name', $validated) ? $validated['contact_name'] : ($existing->contact_name ?? null),
            'contact_wa' => array_key_exists('contact_wa', $validated) ? $validated['contact_wa'] : ($existing->contact_wa ?? null),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('laundry_services')->where('id', $id)->update($payload);
        } else {
            $payload['id'] = $id;
            $payload['created_at'] = now();
            DB::table('laundry_services')->insert($payload);
        }

        $this->catalog->forgetCatalogCache();

        return response()->json([
            'success' => true,
            'message' => 'Informasi laundry berhasil diperbarui.'
        ]);
    }

    // =========================================================
    // 6. API CHATBOT
    // =========================================================

    public function askChatbot(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'sender_name' => 'nullable|string|max:120'
        ]);

        $message = strtolower(trim($validated['message']));
        $reply = '';
        $category = 'lainnya';

        // 1. LAUNDRY
        // Harus diperiksa sebelum harga kamar.
        if (
            str_contains($message, 'laundry') ||
            str_contains($message, 'cuci baju') ||
            str_contains($message, 'cuci pakaian') ||
            str_contains($message, 'cuci')
        ) {
            $laundry = DB::table('laundry_services')
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            if ($laundry && $laundry->price_per_kg !== null) {
                $harga = number_format(
                    $laundry->price_per_kg,
                    0,
                    ',',
                    '.'
                );

                $reply = "Layanan laundry Omah Amah tersedia dengan tarif Rp{$harga} per kg.";

                if ($laundry->estimated_days) {
                    $reply .= " Estimasi pengerjaan sekitar {$laundry->estimated_days} hari.";
                }

                if ($laundry->minimum_weight) {
                    $reply .= " Minimal berat cucian {$laundry->minimum_weight} kg.";
                }

                if (!empty($laundry->notes)) {
                    $reply .= " " . $laundry->notes;
                }
            } else {
                $reply = "Informasi harga laundry belum tersedia. Silakan hubungi pengelola Omah Amah.";
            }

            $category = 'laundry';
        }

        // 2. HARGA KAMAR
        elseif (
            str_contains($message, 'harga') ||
            str_contains($message, 'biaya') ||
            str_contains($message, 'tarif') ||
            str_contains($message, 'sewa') ||
            str_contains($message, 'bayar')
        ) {
            if (
                str_contains($message, 'non ac') ||
                str_contains($message, 'non-ac') ||
                str_contains($message, 'tanpa ac')
            ) {
                $reply = "Harga kamar non-AC di Omah Amah berkisar Rp900.000 sampai Rp1.600.000 per bulan.";

            } elseif (
                str_contains($message, 'kamar mandi bersama') ||
                str_contains($message, 'kamar mandi luar')
            ) {
                $reply = "Harga kamar dengan kamar mandi bersama berkisar Rp900.000 sampai Rp1.200.000 per bulan.";

            } elseif (
                str_contains($message, 'kamar mandi dalam') ||
                str_contains($message, 'kamar mandi privat')
            ) {
                $reply = "Harga kamar dengan kamar mandi dalam berkisar Rp1.300.000 sampai Rp2.000.000 per bulan.";

            } elseif (preg_match('/\bac\b/i', $message)) {
                $reply = "Harga kamar dengan AC di Omah Amah berkisar Rp1.600.000 sampai Rp2.000.000 per bulan.";

            } else {
                $reply = "Berikut daftar harga kamar Omah Amah:\n\n"
                    . "1. Non-AC: Rp900.000 - Rp1.600.000 per bulan.\n"
                    . "2. AC: Rp1.600.000 - Rp2.000.000 per bulan.\n"
                    . "3. Kamar mandi bersama: Rp900.000 - Rp1.200.000 per bulan.\n"
                    . "4. Kamar mandi dalam: Rp1.300.000 - Rp2.000.000 per bulan.\n\n"
                    . "Harga menyesuaikan tipe kamar dan fasilitas.";
            }

            $category = 'harga';
        }

        // 3. JUMLAH KAMAR
        elseif (
            str_contains($message, 'jumlah kamar') ||
            str_contains($message, 'total kamar') ||
            str_contains($message, 'berapa kamar')
        ) {
            $jumlah = DB::table('rooms')
                ->where('is_active', true)
                ->count();

            $reply = "Saat ini terdapat {$jumlah} data kamar aktif yang tercatat di database Omah Amah.";

            $category = 'kamar';
        }

        // 4. KETERSEDIAAN KAMAR
        elseif (
            str_contains($message, 'kamar kosong') ||
            str_contains($message, 'kamar tersedia') ||
            str_contains($message, 'ketersediaan kamar') ||
            str_contains($message, 'ada kamar') ||
            str_contains($message, 'masih ada kamar') ||
            str_contains($message, 'kamar yang kosong')
        ) {
            $tersedia = DB::table('rooms')
                ->where('is_active', true)
                ->where('availability', 'tersedia')
                ->orderBy('room_code')
                ->get();

            $konfirmasi = DB::table('rooms')
                ->where('is_active', true)
                ->where('availability', 'perlu_konfirmasi')
                ->count();

            if ($tersedia->isEmpty()) {
                $reply = "Saat ini belum ada kamar yang tercatat tersedia di database Omah Amah.";
            } else {
                $reply = "Berikut kamar yang tercatat tersedia:\n\n";

                foreach ($tersedia as $kamar) {
                    $reply .= "- {$kamar->room_code} - {$kamar->name}\n";
                }

                $reply .= "\nTotal kamar tersedia: {$tersedia->count()} kamar.";

                if ($konfirmasi > 0) {
                    $reply .= "\nAda {$konfirmasi} kamar yang masih perlu dikonfirmasi kepada pengelola.";
                }
            }

            $category = 'kamar';
        }

        // 5. LOKASI
        elseif (
            str_contains($message, 'alamat') ||
            str_contains($message, 'lokasi') ||
            str_contains($message, 'dimana') ||
            str_contains($message, 'di mana')
        ) {
            $profile = DB::table('kost_profiles')->first();

            $alamat = $profile->address ?? 'Alamat belum tersedia';

            $reply = "Omah Amah beralamat di {$alamat}.";

            if ($profile && !empty($profile->maps_link)) {
                $reply .= "\nGoogle Maps: " . $profile->maps_link;
            }

            $category = 'lainnya';
        }

        // 6. KAMAR MANDI
        elseif (
            str_contains($message, 'kamar mandi') ||
            str_contains($message, 'toilet')
        ) {
            $reply = "Omah Amah menyediakan pilihan kamar dengan kamar mandi bersama dan kamar mandi dalam. Silakan hubungi pengelola untuk memastikan ketersediaan tipe kamar.";

            $category = 'fasilitas';
        }

        // 7. KULKAS
        elseif (str_contains($message, 'kulkas')) {
            $reply = "Omah Amah menyediakan kulkas bersama yang dapat digunakan oleh penghuni.";

            $category = 'fasilitas';
        }

        // 8. DAPUR
        elseif (str_contains($message, 'dapur')) {
            $reply = "Omah Amah menyediakan dapur bersama yang dapat digunakan oleh penghuni.";

            $category = 'fasilitas';
        }

        // 9. FASILITAS UMUM
        elseif (
            str_contains($message, 'fasilitas') ||
            str_contains($message, 'wifi') ||
            str_contains($message, 'lemari') ||
            str_contains($message, 'meja') ||
            str_contains($message, 'kasur')
        ) {
            $fasilitas = DB::table('facilities')
                ->where('is_active', true)
                ->orderBy('category')
                ->get();

            if ($fasilitas->isEmpty()) {
                $reply = "Informasi fasilitas belum tersedia di database.";
            } else {
                $reply = "Berikut fasilitas yang tercatat di database Omah Amah:\n\n";

                foreach ($fasilitas as $item) {
                    $reply .= "- {$item->name}\n";
                }

                $reply .= "\nSelain itu, tersedia kulkas dan dapur bersama untuk penghuni.";
            }

            $category = 'fasilitas';
        }

        // 10. SAPAAN
        elseif (
            str_contains($message, 'halo') ||
            str_contains($message, 'hai') ||
            str_contains($message, 'selamat pagi') ||
            str_contains($message, 'selamat siang') ||
            str_contains($message, 'selamat sore') ||
            str_contains($message, 'selamat malam')
        ) {
            $reply = "Halo! Saya Amah AI, asisten virtual Omah Amah. Ada yang bisa saya bantu mengenai kamar, harga, fasilitas, lokasi, atau laundry?";
        }

        // 11. JAWABAN DEFAULT
        else {
            $reply = "Mohon maaf, saya belum memahami pertanyaan tersebut. Silakan tanyakan tentang harga kamar, kamar kosong, fasilitas, lokasi, atau laundry Omah Amah.";
        }

        // SIMPAN RIWAYAT CHAT
        DB::table('inquiries')->insert([
            'sender_name' => $validated['sender_name'] ?? 'Anonim',
            'category' => $category,
            'source' => 'chatbot_ai',
            'question' => $validated['message'],
            'answer' => $reply,
            'status' => 'selesai',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'reply' => $reply
        ]);
    }

    // =========================================================
    // 7. PENGATURAN ADMIN
    // =========================================================

    public function getAdminProfile()
    {
        $data = DB::table('admin_profiles')
            ->where('id', 1)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function updateAdminProfile(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:120',
            'email' => 'required|email',
            'telepon' => 'nullable|string|max:30',
            'peran' => 'required|string',
            'foto_file' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $profile = DB::table('admin_profiles')
            ->where('id', 1)
            ->first();

        $fotoPath = $profile ? $profile->foto_url : null;

        if ($request->hasFile('foto_file')) {
            try {
                $newFotoPath = $this->media->uploadImage($request->file('foto_file'), 'profiles', true);
                if ($profile && !empty($profile->foto_url)) {
                    $this->media->deleteImage($profile->foto_url);
                }
                $fotoPath = $newFotoPath;
            } catch (\Throwable $e) {
                report($e);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengunggah foto profil admin.',
                ], 500);
            }
        }

        $exists = DB::table('admin_profiles')
            ->where('id', 1)
            ->exists();

        $data = [
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'] ?? null,
            'peran' => $validated['peran'],
            'foto_url' => $fotoPath,
            'updated_at' => now()
        ];

        if ($exists) {
            DB::table('admin_profiles')->where('id', 1)->update($data);
        } else {
            $data['id'] = 1;
            $data['created_at'] = now();

            DB::table('admin_profiles')->insert($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'foto_url' => $fotoPath
        ]);
    }

    public function getNotificationSettings()
    {
        $data = DB::table('notification_settings')
            ->where('id', 1)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function updateNotificationSettings(Request $request)
    {
        $exists = DB::table('notification_settings')
            ->where('id', 1)
            ->exists();

        $data = [
            'notif_penghuni' => $request->input('penghuni_baru', false),
            'notif_pembayaran' => $request->input('pembayaran', false),
            'notif_jatuh_tempo' => $request->input('jatuh_tempo', false),
            'notif_pengumuman' => $request->input('pengumuman', false),
            'updated_at' => now()
        ];

        if ($exists) {
            DB::table('notification_settings')->where('id', 1)->update($data);
        } else {
            $data['id'] = 1;
            $data['created_at'] = now();

            DB::table('notification_settings')->insert($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan notifikasi disimpan.'
        ]);
    }

    public function updateAdminPassword(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.'
            ], 401);
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini tidak cocok.'
            ], 422);
        }

        if ($validated['new_password'] === $validated['current_password']) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.'
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.'
        ]);
    }

    // =========================================================
    // 8. REGISTER PENGHUNI
    // =========================================================

    public function registerUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'nullable|in:penghuni',
        ]);

        $role = 'penghuni';

        $id = DB::table('users')->insertGetId([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Akun berhasil dibuat. Silakan masuk.',
            'data' => ['id' => $id, 'role' => $role]
        ], 201);
    }

    // =========================================================
    // 10. LUPA PASSWORD
    // =========================================================

    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        if (!$this->isMailTransportReady()) {
            if (!app()->environment('production')) {
                $user = User::where('email', $validated['email'])->first();

                if (!$user) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Email tidak terdaftar dalam sistem.'
                    ], 404);
                }

                $token = Password::broker('users')->createToken($user);
                $resetUrl = $request->getSchemeAndHttpHost() . route('password.reset', [
                    'token' => $token,
                    'email' => $user->email,
                ], false);

                Log::info('Local password reset link generated', [
                    'email' => $user->email,
                    'reset_url' => $resetUrl,
                ]);

                return response()->json([
                    'success' => true,
                    'delivery_mode' => 'local_preview',
                    'reset_url' => $resetUrl,
                    'message' => 'Tautan reset kata sandi berhasil dibuat. Karena email lokal belum memakai SMTP, silakan klik tombol reset di bawah ini.'
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Layanan email reset kata sandi belum dikonfigurasi pada server. Silakan hubungi administrator kost.'
            ], 503);
        }

        try {
            $status = Password::broker('users')->sendResetLink([
                'email' => $validated['email'],
            ]);

            if ($status === Password::RESET_LINK_SENT) {
                return response()->json([
                    'success' => true,
                    'delivery_mode' => 'email',
                    'message' => 'Tautan reset password berhasil dikirim. Silakan periksa inbox atau folder spam email Anda.'
                ], 200);
            }

            $httpStatus = $status === Password::INVALID_USER ? 404 : 400;

            return response()->json([
                'success' => false,
                'message' => $this->translatePasswordStatus($status)
            ], $httpStatus);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Email reset gagal dikirim. Periksa konfigurasi email server.'
            ], 500);
        }
    }

    // =========================================================
    // 11. RESET PASSWORD
    // =========================================================

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        try {
            $status = Password::broker('users')->reset(
                [
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'password_confirmation' => $request->input('password_confirmation'),
                    'token' => $validated['token'],
                ],
                function ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])->save();
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui. Silakan login menggunakan kata sandi baru.'
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => $this->translatePasswordStatus($status)
            ], 400);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui kata sandi.'
            ], 500);
        }
    }

    private function isMailTransportReady(): bool
    {
        $mailer = (string) config('mail.default');

        if (in_array($mailer, ['ses', 'mailgun', 'postmark', 'sendmail', 'array'], true)) {
            return true;
        }

        if ($mailer === 'smtp') {
            $host = strtolower((string) config('mail.mailers.smtp.host'));
            $username = (string) config('mail.mailers.smtp.username');

            return $host !== ''
                && !in_array($host, ['mailpit', '127.0.0.1', 'localhost'], true)
                && $username !== ''
                && strtolower($username) !== 'null';
        }

        return false;
    }

    private function translatePasswordStatus(string $status): string
    {
        return match ($status) {
            Password::INVALID_USER => 'Email tidak terdaftar dalam sistem.',
            Password::INVALID_TOKEN => 'Token reset kata sandi tidak valid atau sudah kedaluwarsa.',
            Password::RESET_THROTTLED => 'Terlalu banyak permintaan. Mohon tunggu sebentar sebelum mencoba lagi.',
            Password::RESET_LINK_SENT => 'Tautan reset password berhasil dikirim ke email Anda.',
            Password::PASSWORD_RESET => 'Kata sandi berhasil diperbarui.',
            default => __($status),
        };
    }
}