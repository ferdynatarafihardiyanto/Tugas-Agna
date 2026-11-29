<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database idempotently.
     */
    public function run(): void
    {
        $now = now();

        DB::table('kost_profiles')->updateOrInsert(
            ['id' => 1],
            [
                'name' => 'Omah Amah',
                'address' => 'Jl. Ketintang Baru, Surabaya',
                'description' => 'Hunian kost nyaman dan praktis untuk mahasiswa maupun pekerja dengan akses mudah ke area kampus dan pusat kota.',
                'contact_name' => 'Pengelola Omah Amah',
                'contact_phone' => '081234567890',
                'visit_hours' => '08.00 - 21.00',
                'quiet_hours' => '22.00 - 06.00',
                'maps_link' => 'https://www.google.com/maps/search/?api=1&query=Omah+Amah',
                'wifi_name' => 'OmahAmah_WiFi',
                'wifi_password' => 'nyamandiomah',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('laundry_services')->updateOrInsert(
            ['id' => 1],
            [
                'service_name' => 'Laundry Kiloan Omah Amah',
                'price_per_kg' => 7000,
                'estimated_days' => 2,
                'minimum_weight' => 3.0,
                'is_active' => true,
                'notes' => 'Layanan cuci lipat dan setrika rapi untuk penghuni kost.',
                'contact_name' => 'Ibu Laundry Omah Amah',
                'contact_wa' => '081234567890',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('admin_profiles')->updateOrInsert(
            ['id' => 1],
            [
                'nama_lengkap' => 'Admin Omah Amah',
                'email' => 'admin@omahamah.com',
                'telepon' => '081234567890',
                'peran' => 'admin',
                'foto_url' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('notification_settings')->updateOrInsert(
            ['id' => 1],
            [
                'notif_penghuni' => true,
                'notif_pembayaran' => true,
                'notif_jatuh_tempo' => true,
                'notif_pengumuman' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $facilitiesData = [
            ['name' => 'Wi-Fi', 'category' => 'bersama', 'description' => 'Akses internet nirkabel 24 jam di seluruh area kost.'],
            ['name' => 'AC', 'category' => 'kamar', 'description' => 'Pendingin ruangan untuk kamar tipe nyaman dan privat.'],
            ['name' => 'Kasur', 'category' => 'kamar', 'description' => 'Kasur nyaman lengkap dengan bantal.'],
            ['name' => 'Lemari', 'category' => 'kamar', 'description' => 'Lemari pakaian pribadi.'],
            ['name' => 'Meja Belajar', 'category' => 'kamar', 'description' => 'Meja dan kursi untuk belajar atau bekerja.'],
            ['name' => 'Kamar Mandi Dalam', 'category' => 'kamar', 'description' => 'Kamar mandi pribadi di dalam kamar.'],
            ['name' => 'Kamar Mandi Bersama', 'category' => 'bersama', 'description' => 'Kamar mandi bersama yang dibersihkan rutin.'],
            ['name' => 'Dapur Bersama', 'category' => 'bersama', 'description' => 'Dapur umum dengan kompor dan perlengkapan dasar.'],
            ['name' => 'Kulkas Bersama', 'category' => 'bersama', 'description' => 'Kulkas bersama untuk menyimpan makanan dan minuman penghuni.'],
            ['name' => 'Parkir', 'category' => 'bersama', 'description' => 'Area parkir kendaraan penghuni yang aman.'],
            ['name' => 'Keamanan', 'category' => 'layanan', 'description' => 'Pengawasan lingkungan kost dan gerbang terkunci.'],
            ['name' => 'Laundry', 'category' => 'layanan', 'description' => 'Layanan laundry kiloan khusus penghuni kost.'],
        ];

        $facilityIds = [];
        foreach ($facilitiesData as $item) {
            $facility = Facility::updateOrCreate(
                ['name' => $item['name']],
                [
                    'category' => $item['category'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
            $facilityIds[$item['name']] = $facility->id;
        }

        $roomsData = [
            [
                'room_code' => 'A01',
                'name' => 'Kamar Standard',
                'slug' => 'standard',
                'room_type' => 'standard',
                'description' => 'Kamar nyaman dengan desain minimalis untuk menunjang istirahat dan aktivitas harianmu.',
                'monthly_price' => 950000,
                'room_size' => '3 x 3 meter',
                'availability' => 'tersedia',
                'facilities' => ['Kasur', 'Lemari', 'Meja Belajar', 'Wi-Fi', 'Kamar Mandi Bersama'],
            ],
            [
                'room_code' => 'B01',
                'name' => 'Kamar Nyaman',
                'slug' => 'nyaman',
                'room_type' => 'premium',
                'description' => 'Pilihan kamar praktis dengan suasana tenang dan sirkulasi udara baik.',
                'monthly_price' => 1350000,
                'room_size' => '3 x 3.5 meter',
                'availability' => 'tersedia',
                'facilities' => ['Kasur', 'Lemari', 'Meja Belajar', 'Kamar Mandi Dalam', 'Wi-Fi'],
            ],
            [
                'room_code' => 'C01',
                'name' => 'Kamar Privat',
                'slug' => 'privat',
                'room_type' => 'deluxe',
                'description' => 'Kamar privat dengan AC dan kamar mandi dalam untuk kenyamanan maksimal.',
                'monthly_price' => 1750000,
                'room_size' => '3.5 x 4 meter',
                'availability' => 'perlu_konfirmasi',
                'facilities' => ['AC', 'Kasur', 'Lemari', 'Meja Belajar', 'Kamar Mandi Dalam', 'Wi-Fi'],
            ],
        ];

        foreach ($roomsData as $roomItem) {
            $attachNames = $roomItem['facilities'];
            unset($roomItem['facilities']);

            $room = Room::updateOrCreate(
                ['slug' => $roomItem['slug']],
                array_merge($roomItem, ['is_active' => true])
            );

            $syncIds = array_values(array_filter(array_map(
                fn ($name) => $facilityIds[$name] ?? null,
                $attachNames
            )));
            $room->facilities()->syncWithoutDetaching($syncIds);
        }

        $faqsData = [
            [
                'question' => 'Jam berapa batas bertamu di Omah Amah?',
                'answer' => 'Jam kunjung tamu berlaku pukul 08.00 hingga 21.00 WIB, dan jam tenang dimulai pukul 22.00 WIB.',
                'sort_order' => 1,
            ],
            [
                'question' => 'Apakah tersedia layanan laundry untuk penghuni?',
                'answer' => 'Ya, tersedia layanan laundry kiloan khusus penghuni dengan estimasi pengerjaan sekitar 2 hari.',
                'sort_order' => 2,
            ],
            [
                'question' => 'Bagaimana cara mengecek ketersediaan kamar?',
                'answer' => 'Anda dapat melihat status kamar pada menu Kamar & Fasilitas atau bertanya melalui Amah AI dan kontak pengelola.',
                'sort_order' => 3,
            ],
        ];

        if (DB::table('faqs')->count() === 0) {
            foreach ($faqsData as $faq) {
                DB::table('faqs')->insert([
                    'question' => $faq['question'],
                    'answer' => $faq['answer'],
                    'sort_order' => $faq['sort_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!app()->environment('production')) {
            $demoPassword = env('SEED_DEMO_PASSWORD', 'password123');

            User::firstOrCreate(
                ['email' => 'admin@omahamah.com'],
                [
                    'name' => 'Admin Omah Amah',
                    'password' => Hash::make($demoPassword),
                    'role' => 'admin',
                ]
            );

            $penghuni = User::firstOrCreate(
                ['email' => 'penghuni@omahamah.com'],
                [
                    'name' => 'Penghuni Demo',
                    'password' => Hash::make($demoPassword),
                    'role' => 'penghuni',
                ]
            );

            User::firstOrCreate(
                ['email' => 'pengunjung@omahamah.com'],
                [
                    'name' => 'Pengunjung Demo',
                    'password' => Hash::make($demoPassword),
                    'role' => 'pengunjung',
                ]
            );

            if (DB::table('announcements')->count() === 0) {
                DB::table('announcements')->insert([
                    [
                        'title' => 'Pengingat Jam Tenang & Kebersihan Dapur Bersama',
                        'content' => 'Mohon menjaga ketenangan mulai pukul 22.00 WIB dan membersihkan peralatan setelah memakai dapur bersama.',
                        'category' => 'aturan',
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'title' => 'Jadwal Pembersihan Area Bersama',
                        'content' => 'Pembersihan koridor, kamar mandi bersama, dan area parkir dilakukan rutin setiap hari Rabu & Sabtu pagi.',
                        'category' => 'umum',
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }

            $sampleRoom = Room::where('slug', 'nyaman')->first() ?? Room::first();
            if ($sampleRoom && DB::table('tenancies')->where('user_id', $penghuni->id)->count() === 0) {
                $tenancyId = DB::table('tenancies')->insertGetId([
                    'user_id' => $penghuni->id,
                    'room_id' => $sampleRoom->id,
                    'room_number' => $sampleRoom->room_code ?? 'B01',
                    'start_date' => now()->subMonth()->toDateString(),
                    'due_date' => now()->addDays(7)->toDateString(),
                    'monthly_rent' => $sampleRoom->monthly_price ?? 1350000,
                    'status' => 'aktif',
                    'notes' => 'Hunian aktif penghuni kos Omah Amah.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('resident_payments')->insert([
                    'tenancy_id' => $tenancyId,
                    'user_id' => $penghuni->id,
                    'billing_month' => now()->format('F Y'),
                    'amount' => $sampleRoom->monthly_price ?? 1350000,
                    'due_date' => now()->addDays(7)->toDateString(),
                    'status' => 'belum_lunas',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('laundry_orders')->insert([
                    'user_id' => $penghuni->id,
                    'weight_kg' => 3.5,
                    'total_price' => 24500,
                    'status' => 'dicuci',
                    'notes' => 'Cuci lipat dan setrika rapi',
                    'estimated_done_at' => now()->addDays(1)->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('resident_complaints')->insert([
                    'user_id' => $penghuni->id,
                    'room_id' => $sampleRoom->id,
                    'category' => 'fasilitas',
                    'title' => 'Pengecekan keran air kamar mandi',
                    'description' => 'Keran kamar mandi sedikit menetes saat ditutup rapat.',
                    'status' => 'diproses',
                    'admin_response' => 'Teknisi dijadwalkan mengecek hari ini pukul 14.00 WIB.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
