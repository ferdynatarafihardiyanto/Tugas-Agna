<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OmahAmahSystemTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Admin Kost',
            'email' => 'admin.test@omahamah.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ], $overrides));
    }

    private function createPenghuni(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Penghuni Kost',
            'email' => 'penghuni.test@omahamah.com',
            'password' => Hash::make('secret123'),
            'role' => 'penghuni',
        ], $overrides));
    }

    public function test_database_seeder_populates_all_tables_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('kost_profiles', ['id' => 1, 'name' => 'Omah Amah']);
        $this->assertDatabaseHas('laundry_services', ['id' => 1, 'service_name' => 'Laundry Kiloan Omah Amah']);
        $this->assertDatabaseHas('admin_profiles', ['id' => 1]);
        $this->assertDatabaseHas('notification_settings', ['id' => 1]);
        $this->assertDatabaseMissing('users', ['email' => 'pengunjung@omahamah.com']);
        $this->assertDatabaseHas('users', ['email' => 'penghuni@omahamah.com', 'role' => 'penghuni']);
        $this->assertSame(3, DB::table('rooms')->count());
        $this->assertSame(12, DB::table('facilities')->count());
        $this->assertSame(3, DB::table('faqs')->count());
        $this->assertSame(2, DB::table('announcements')->count());
        $this->assertSame(1, DB::table('tenancies')->count());
        $this->assertSame(1, DB::table('resident_payments')->count());
        $this->assertSame(1, DB::table('laundry_orders')->count());
        $this->assertSame(1, DB::table('resident_complaints')->count());
    }

    public function test_public_pages_and_guest_auth_redirects(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Masuk Akun')
            ->assertSee('--primary: #1b3d63;')
            ->assertSee('/login', false)
            ->assertSee('/pengunjung/dashboard', false)
            ->assertDontSee('/user/dashboard', false);

        // Pengunjung dapat mengakses dashboard & katalog harga tanpa login
        foreach (['/pengunjung/dashboard', '/pengunjung/informasi-kost', '/pengunjung/rooms', '/pengunjung/rooms/standard', '/pengunjung/chatbot'] as $visitorPublicUri) {
            $this->get($visitorPublicUri)->assertStatus(200);
        }

        $this->get('/pengunjung/dashboard')
            ->assertStatus(200)
            ->assertSee('Dashboard Pengunjung')
            ->assertSee('Harga Kost')
            ->assertSee('Kembali ke Beranda')
            ->assertDontSee('Tagihan &amp; Laundry', false);

        $this->get('/admin')->assertRedirect('/login');

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Penghuni Kost')
            ->assertDontSee('Pengunjung / Calon Penghuni')
            ->assertSee('Administrator')
            ->assertSee('Daftar Akun Penghuni');

        $this->get('/reset-password/dummy-token?email=user@example.com')
            ->assertStatus(200)
            ->assertSee('Reset Kata Sandi');

        $protectedRoutes = [
            '/dashboard',
            '/rooms',
            '/facilities',
            '/information',
            '/laundry',
            '/chatbot',
            '/questions',
            '/residents',
            '/settings',
            '/user/dashboard',
            '/user/tagihan',
            '/user/keluhan',
            '/user/informasi-kost',
            '/user/rooms',
            '/user/rooms/standard',
            '/user/chatbot',
            '/user/profile',
        ];

        foreach ($protectedRoutes as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }

        $this->get('/pengunjung/profile')->assertStatus(404);
    }

    public function test_registration_login_role_validation_and_logout_flow(): void
    {
        // Register new penghuni
        $regResponse = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $regResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => 'penghuni',
        ]);

        // Wrong password rejected
        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'salahbanget',
            'role' => 'penghuni',
        ])->assertStatus(401);

        // Penghuni cannot login as admin
        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertStatus(403);

        // Admin cannot login as penghuni
        $admin = $this->createAdmin();
        $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'secret123',
            'role' => 'penghuni',
        ])->assertStatus(403);

        // Penghuni login with remember=true sets remember_token & persistent cookie
        $budi = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertNull($budi->remember_token);

        $loginResp = $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
            'role' => 'penghuni',
            'remember' => true,
        ])->assertStatus(200)
          ->assertJsonPath('user.role', 'penghuni');

        $budi->refresh();
        $this->assertNotNull($budi->remember_token);
        $hasRememberCookie = collect($loginResp->headers->getCookies())
            ->contains(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));
        $this->assertTrue($hasRememberCookie);

        $this->assertAuthenticated();
        $this->get('/user/dashboard')
            ->assertStatus(200)
            ->assertDontSee('/api/kost-profile', false);

        // Registration prevents privilege escalation to admin
        $this->postJson('/api/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertStatus(422);

        // Registration rejects deprecated pengunjung role & admin escalation
        $this->postJson('/api/register', [
            'name' => 'Siti Lama',
            'email' => 'siti@example.com',
            'password' => 'password123',
            'role' => 'pengunjung',
        ])->assertStatus(422);

        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
            'role' => 'pengunjung',
        ])->assertStatus(422);

        // Penghuni is forbidden from admin pages while public visitor catalog stays open
        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
            'role' => 'penghuni',
        ])->assertStatus(200);

        $this->get('/dashboard')->assertStatus(403);
        $this->get('/residents')->assertStatus(403);
        $this->get('/pengunjung/dashboard')->assertStatus(200);
        $this->get('/settings')->assertStatus(403);

        // Logout clears session
        $this->postJson('/api/logout')->assertStatus(200);
        $this->assertGuest();

        // Standard form logout (/logout) also invalidates session
        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
            'role' => 'penghuni',
        ])->assertStatus(200);
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        // Super admin also allowed into admin routes
        $superAdmin = $this->createAdmin([
            'email' => 'super@omahamah.com',
            'role' => 'super_admin',
        ]);
        $this->actingAs($superAdmin)->get('/admin')->assertRedirect('/dashboard');
        $this->actingAs($superAdmin)->get('/dashboard')->assertStatus(200)->assertSee('Super Admin');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        // Admin login via stateful browser flow
        $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'secret123',
            'role' => 'admin',
        ])->assertStatus(200)
          ->assertJsonPath('user.role', 'admin');

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertDontSee('css/rooms.css', false)
            ->assertSee('css/room.css', false)
            ->assertSee($admin->name);
    }

    public function test_admin_pages_render_without_broken_asset_or_endpoint_references(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->createAdmin();

        $this->actingAs($admin);

        foreach (['/dashboard', '/rooms', '/facilities', '/information', '/laundry', '/chatbot', '/questions', '/residents', '/settings'] as $page) {
            $response = $this->get($page);
            $response->assertStatus(200);
            $response->assertDontSee('css/rooms.css', false);
            $response->assertDontSee('/api/kost-profile', false);
            $response->assertDontSee("url('/welcome')", false);
        }

        $this->get('/residents')
            ->assertSee('Penghuni &amp; Layanan', false)
            ->assertSee('Daftar Akun Penghuni')
            ->assertDontSee('Akun Penghuni &amp; Pengunjung', false)
            ->assertSee('/api/admin/residents/overview', false);

        $this->get('/settings')
            ->assertSee('Kata Sandi Saat Ini')
            ->assertSee('/api/admin/password', false)
            ->assertSee('/api/profile', false);
    }

    public function test_user_pages_render_cleanly_with_correct_links(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Tamu tanpa login bisa membuka seluruh area pengunjung untuk melihat harga kamar
        $this->get('/pengunjung/dashboard')
            ->assertStatus(200)
            ->assertSee('Dashboard Pengunjung')
            ->assertSee('Harga Kost')
            ->assertSee('Kembali ke Beranda')
            ->assertDontSee('Tagihan &amp; Laundry', false);

        $this->get('/pengunjung/rooms')
            ->assertStatus(200)
            ->assertSee('/pengunjung/rooms/standard');

        $this->get('/pengunjung/rooms/standard')
            ->assertStatus(200)
            ->assertSee('Kamar Standard');

        $this->get('/pengunjung/informasi-kost')
            ->assertStatus(200)
            ->assertSee('/pengunjung/rooms', false)
            ->assertSee('/pengunjung/chatbot', false);

        $penghuni = User::where('email', 'penghuni@omahamah.com')->firstOrFail();
        $this->actingAs($penghuni);

        $this->get('/user/dashboard')
            ->assertStatus(200)
            ->assertSee('Dashboard Penghuni')
            ->assertSee('Kamar Saya')
            ->assertSee('Tagihan &amp; Laundry', false)
            ->assertSee('Lapor Keluhan')
            ->assertSee('Profil Saya')
            ->assertSee('Keluar')
            ->assertSee($penghuni->name)
            ->assertSee('/api/profile', false)
            ->assertDontSee('/api/kost-profile', false);

        $this->get('/user/tagihan')
            ->assertStatus(200)
            ->assertSee('Tagihan Sewa Kost')
            ->assertSee('Tracking Laundry Saya')
            ->assertSee('Keluar');

        $this->get('/user/keluhan')
            ->assertStatus(200)
            ->assertSee('Keluhan Fasilitas')
            ->assertSee('Riwayat Keluhan Saya')
            ->assertSee('Keluar');

        $this->get('/user/informasi-kost')
            ->assertStatus(200)
            ->assertSee('Keluar')
            ->assertSee($penghuni->name)
            ->assertSee('/api/profile', false)
            ->assertDontSee('/api/kost-profile', false);

        $this->get('/user/rooms')
            ->assertStatus(200)
            ->assertSee('Keluar')
            ->assertSee('/user/rooms/standard')
            ->assertDontSee('href="' . url('/rooms') . '"', false)
            ->assertDontSee('href="' . url('/chatbot') . '"', false);

        $this->get('/user/rooms/standard')
            ->assertStatus(200)
            ->assertSee('Keluar')
            ->assertSee('Kamar Standard');

        $this->get('/user/chatbot')
            ->assertStatus(200)
            ->assertSee('Keluar')
            ->assertSee($penghuni->name)
            ->assertDontSee('href="' . url('/rooms') . '"', false)
            ->assertDontSee('href="' . url('/chatbot') . '"', false);

        $dashboardCss = file_get_contents(public_path('css/user/dashboard.css'));
        $this->assertStringContainsString('--sidebar-active: #4A80A8;', $dashboardCss);

        $this->get('/user/profile')
            ->assertStatus(200)
            ->assertSee($penghuni->email);
    }

    public function test_admin_api_endpoints_enforce_authentication_and_admin_role(): void
    {
        $penghuni = $this->createPenghuni();

        $adminEndpoints = [
            ['GET', '/api/rooms/id/1'],
            ['POST', '/api/rooms'],
            ['PUT', '/api/rooms/1'],
            ['DELETE', '/api/rooms/1'],
            ['POST', '/api/facilities'],
            ['PUT', '/api/facilities/1'],
            ['DELETE', '/api/facilities/1'],
            ['PUT', '/api/profile'],
            ['PUT', '/api/laundry/1'],
            ['GET', '/api/inquiries'],
            ['PUT', '/api/inquiries/1'],
            ['GET', '/api/admin-profile'],
            ['POST', '/api/admin-profile'],
            ['POST', '/api/admin/password'],
            ['GET', '/api/notification-settings'],
            ['POST', '/api/notification-settings'],
        ];

        // Guest gets 401
        foreach ($adminEndpoints as [$method, $uri]) {
            $this->json($method, $uri)->assertStatus(401);
        }

        // Penghuni gets 403
        $this->actingAs($penghuni);
        foreach ($adminEndpoints as [$method, $uri]) {
            $this->json($method, $uri)->assertStatus(403);
        }
    }

    public function test_stateful_browser_session_after_api_login_can_call_admin_apis(): void
    {
        $admin = $this->createAdmin();

        $this->get('/')->assertStatus(200);

        $this->withHeaders([
            'Origin' => 'http://localhost',
            'Referer' => 'http://localhost/',
        ])->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'secret123',
            'role' => 'admin',
        ])->assertStatus(200);

        $this->withHeaders([
            'Origin' => 'http://localhost',
            'Referer' => 'http://localhost/dashboard',
            'X-CSRF-TOKEN' => csrf_token(),
        ])->postJson('/api/facilities', [
            'name' => 'Wi-Fi Stateful',
            'category' => 'bersama',
            'description' => 'Tes stateful Sanctum',
        ])->assertStatus(201);

        $this->assertDatabaseHas('facilities', ['name' => 'Wi-Fi Stateful']);
    }

    public function test_room_and_facility_crud_with_photo_upload_and_slug_uniqueness(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        // Create facility
        $facRes = $this->postJson('/api/facilities', [
            'name' => 'AC Inverter',
            'category' => 'kamar',
            'description' => 'Dingin dan hemat listrik',
        ])->assertStatus(201);

        $facilityId = $facRes->json('data.id');

        // Update facility
        $this->putJson("/api/facilities/{$facilityId}", [
            'name' => 'AC Inverter Pro',
            'category' => 'kamar',
            'description' => 'Updated desc',
        ])->assertStatus(200);

        $this->assertDatabaseHas('facilities', ['id' => $facilityId, 'name' => 'AC Inverter Pro']);

        // Create room with image upload and facilities (monthly_price nullable check too)
        $image = UploadedFile::fake()->image('kamar-melati.jpg', 800, 600);
        $roomRes1 = $this->post('/api/rooms', [
            'room_code' => 'M01',
            'name' => 'Kamar Melati',
            'room_type' => 'premium',
            'availability' => 'tersedia',
            'image_file' => $image,
            'facilities' => [$facilityId],
        ], ['Accept' => 'application/json']);

        $roomRes1->assertStatus(201);
        $roomId1 = $roomRes1->json('data.id');

        $room1 = DB::table('rooms')->where('id', $roomId1)->first();
        $this->assertNotNull($room1);
        $this->assertSame('kamar-melati', $room1->slug);
        $this->assertStringStartsWith('/storage/rooms/', $room1->image_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $room1->image_url));

        // Duplicate name gets unique slug
        $roomRes2 = $this->postJson('/api/rooms', [
            'room_code' => 'M02',
            'name' => 'Kamar Melati',
            'room_type' => 'standard',
            'monthly_price' => 1100000,
            'availability' => 'penuh',
        ])->assertStatus(201);

        $roomId2 = $roomRes2->json('data.id');
        $this->assertDatabaseHas('rooms', ['id' => $roomId2, 'slug' => 'kamar-melati-1']);

        // Public catalog endpoints
        $this->getJson('/api/rooms')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/rooms/kamar-melati')
            ->assertStatus(200)
            ->assertJsonPath('data.room_code', 'M01')
            ->assertJsonCount(1, 'data.facilities');

        // Admin show & update room
        $this->getJson("/api/rooms/id/{$roomId1}")
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Kamar Melati');

        $replacementImage = UploadedFile::fake()->image('kamar-melati-baru.png', 800, 600);
        $this->post("/api/rooms/{$roomId1}", [
            '_method' => 'PUT',
            'room_code' => 'M01',
            'name' => 'Kamar Melati VIP',
            'room_type' => 'deluxe',
            'monthly_price' => 1950000,
            'availability' => 'perlu_konfirmasi',
            'image_file' => $replacementImage,
            'facilities' => [$facilityId],
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $updatedRoom = DB::table('rooms')->where('id', $roomId1)->first();
        $this->assertSame('Kamar Melati VIP', $updatedRoom->name);
        $this->assertSame('perlu_konfirmasi', $updatedRoom->availability);
        $this->assertNotSame($room1->image_url, $updatedRoom->image_url);
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $room1->image_url));
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $updatedRoom->image_url));

        // Delete room cleans up stored image and pivot
        $storedPath = str_replace('/storage/', '', $updatedRoom->image_url);
        $this->deleteJson("/api/rooms/{$roomId1}")->assertStatus(200);
        Storage::disk('public')->assertMissing($storedPath);
        $this->assertDatabaseMissing('rooms', ['id' => $roomId1]);
        $this->assertDatabaseMissing('room_facility', ['room_id' => $roomId1]);

        // Deleting non-existent room or facility returns 404
        $this->deleteJson('/api/rooms/99999')->assertStatus(404);
        $this->deleteJson("/api/facilities/{$facilityId}")->assertStatus(200);
        $this->deleteJson('/api/facilities/99999')->assertStatus(404);
    }

    public function test_kost_profile_laundry_and_faqs_endpoints(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        // Works even on fresh unseeded database (upserts id=1)
        $this->putJson('/api/profile', [
            'name' => 'Omah Amah Surabaya',
            'address' => 'Jl. Merdeka No. 10',
            'description' => 'Kost nyaman dan aman',
            'contact_phone' => '08123456789',
            'visit_hours' => '08.00 - 20.00',
            'quiet_hours' => '22.00 - 05.00',
        ])->assertStatus(200);

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Omah Amah Surabaya');

        $this->putJson('/api/laundry/1', [
            'service_name' => 'Laundry Express',
            'price_per_kg' => 8500,
            'estimated_days' => 1,
            'minimum_weight' => 2.5,
            'is_active' => true,
            'notes' => 'Selesai cepat',
            'contact_name' => 'Mbak Sari',
            'contact_wa' => '081299988877',
        ])->assertStatus(200);

        $this->getJson('/api/laundry')
            ->assertStatus(200)
            ->assertJsonPath('data.service_name', 'Laundry Express')
            ->assertJsonPath('data.contact_name', 'Mbak Sari');
    }

    public function test_chatbot_intents_inquiries_and_source_filtering(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->createAdmin();

        // Chatbot intents
        $this->postJson('/api/chatbot', ['message' => 'Halo Amah AI'])
            ->assertStatus(200)
            ->assertJsonFragment(['success' => true]);

        $laundryChat = $this->postJson('/api/chatbot', ['message' => 'Berapa harga laundry?', 'sender_name' => 'Rina']);
        $laundryChat->assertStatus(200);
        $this->assertStringContainsString('Rp7.000', $laundryChat->json('reply'));

        $acPriceChat = $this->postJson('/api/chatbot', ['message' => 'Harga kamar AC berapa?']);
        $acPriceChat->assertStatus(200);
        $this->assertStringContainsString('1.600.000', $acPriceChat->json('reply'));

        $availChat = $this->postJson('/api/chatbot', ['message' => 'Ada kamar tersedia?']);
        $availChat->assertStatus(200);
        $this->assertStringContainsString('A01', $availChat->json('reply'));

        $locChat = $this->postJson('/api/chatbot', ['message' => 'Dimana alamat kost?']);
        $locChat->assertStatus(200);
        $this->assertStringContainsString('Jl. Ketintang Baru', $locChat->json('reply'));

        // Website inquiry
        $inqRes = $this->postJson('/api/inquiries', [
            'sender_name' => 'Andi',
            'category' => 'kamar',
            'question' => 'Apakah boleh bawa rice cooker?',
        ])->assertStatus(201);

        $inquiryId = $inqRes->json('data.id');

        // Admin filters inquiries by source
        $this->actingAs($admin);

        $this->getJson('/api/inquiries')
            ->assertStatus(200)
            ->assertJsonCount(6, 'data');

        $this->getJson('/api/inquiries?source=chatbot_ai')
            ->assertStatus(200)
            ->assertJsonCount(5, 'data');

        $this->getJson('/api/inquiries?source=website')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Admin updates inquiry status
        $this->putJson("/api/inquiries/{$inquiryId}", [
            'status' => 'selesai',
            'answer' => 'Boleh dengan daya maksimal wajar.',
        ])->assertStatus(200);

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiryId,
            'status' => 'selesai',
            'answer' => 'Boleh dengan daya maksimal wajar.',
        ]);

        $this->putJson('/api/inquiries/99999', ['status' => 'selesai'])->assertStatus(404);
    }

    public function test_admin_settings_profile_notifications_and_password_update(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $photo = UploadedFile::fake()->image('admin.png', 200, 200);
        $this->post('/api/admin-profile', [
            'nama_lengkap' => 'Agna Admin',
            'email' => 'agna.admin@omahamah.com',
            'telepon' => '081111222333',
            'peran' => 'super_admin',
            'foto_file' => $photo,
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $profileData = $this->getJson('/api/admin-profile')->assertStatus(200)->json('data');
        $this->assertSame('Agna Admin', $profileData['nama_lengkap']);
        $this->assertStringStartsWith('/storage/profiles/', $profileData['foto_url']);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $profileData['foto_url']));

        $this->postJson('/api/notification-settings', [
            'penghuni_baru' => true,
            'pembayaran' => false,
            'jatuh_tempo' => true,
            'pengumuman' => true,
        ])->assertStatus(200);

        $this->getJson('/api/notification-settings')
            ->assertStatus(200)
            ->assertJsonPath('data.notif_penghuni', 1);

        // Wrong current password rejected
        $this->postJson('/api/admin/password', [
            'current_password' => 'wrongpass',
            'new_password' => 'newsecret123',
            'new_password_confirmation' => 'newsecret123',
        ])->assertStatus(422);

        // Valid password update
        $this->postJson('/api/admin/password', [
            'current_password' => 'secret123',
            'new_password' => 'newsecret123',
            'new_password_confirmation' => 'newsecret123',
        ])->assertStatus(200);

        $admin->refresh();
        $this->assertTrue(Hash::check('newsecret123', $admin->password));
    }

    public function test_penghuni_profile_update_photo_upload_and_password_change(): void
    {
        Storage::fake('public');
        $penghuni = $this->createPenghuni();
        $this->actingAs($penghuni);

        $photo = UploadedFile::fake()->image('avatar.jpg', 300, 300);

        $this->patch('/user/profile', [
            'name' => 'Penghuni Baru',
            'email' => $penghuni->email,
            'phone' => '08123450000',
            'gender' => 'Perempuan',
            'occupation' => 'Mahasiswa',
            'domicile_address' => 'Surabaya Selatan',
            'profile_photo' => $photo,
        ])->assertRedirect('/user/profile');

        $penghuni->refresh();
        $this->assertSame('Penghuni Baru', $penghuni->name);
        $this->assertNotNull($penghuni->profile_photo);
        $this->assertSame($penghuni->profile_photo, $penghuni->photo);
        Storage::disk('public')->assertExists($penghuni->profile_photo);

        $this->get('/user/dashboard')
            ->assertStatus(200)
            ->assertSee('storage/' . $penghuni->profile_photo);

        // Standalone photo upload endpoint also works and removes previous photo
        $oldPhoto = $penghuni->profile_photo;
        $newPhoto = UploadedFile::fake()->image('avatar-new.png', 300, 300);
        $this->post('/user/profile/photo', ['photo' => $newPhoto])->assertRedirect('/user/profile');
        $penghuni->refresh();
        $this->assertNotSame($oldPhoto, $penghuni->profile_photo);
        $this->assertSame($penghuni->profile_photo, $penghuni->photo);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($penghuni->profile_photo);

        // Sanctum /api/user returns authenticated user
        $this->getJson('/api/user')
            ->assertStatus(200)
            ->assertJsonPath('email', $penghuni->email);

        // Password validation & update
        $this->patch('/user/profile/password', [
            'current_password' => 'salah123',
            'password' => 'updatedpass123',
            'password_confirmation' => 'updatedpass123',
        ])->assertSessionHasErrors('current_password');

        $this->patch('/user/profile/password', [
            'current_password' => 'secret123',
            'password' => 'updatedpass123',
            'password_confirmation' => 'updatedpass123',
        ])->assertRedirect('/user/profile');

        $penghuni->refresh();
        $this->assertTrue(Hash::check('updatedpass123', $penghuni->password));
    }

    public function test_password_reset_broker_end_to_end(): void
    {
        Notification::fake();

        $user = $this->createPenghuni(['email' => 'reset@omahamah.com']);

        // Nonexistent email returns 404 Indonesian message
        $this->postJson('/api/forgot-password', [
            'email' => 'tidakada@omahamah.com',
        ])->assertStatus(404)
          ->assertJson(['success' => false]);

        // Configured mail transport sends ResetPassword notification
        $this->postJson('/api/forgot-password', [
            'email' => 'reset@omahamah.com',
        ])->assertStatus(200)
          ->assertJson([
              'success' => true,
              'delivery_mode' => 'email',
          ]);

        Notification::assertSentTo($user, ResetPassword::class);

        // Local placeholder SMTP falls back cleanly to local_preview with working reset_url
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'mailpit',
            'mail.mailers.smtp.username' => null,
        ]);

        $previewResp = $this->postJson('/api/forgot-password', [
            'email' => 'reset@omahamah.com',
        ])->assertStatus(200)
          ->assertJson([
              'success' => true,
              'delivery_mode' => 'local_preview',
          ]);

        $resetUrl = $previewResp->json('reset_url');
        $this->assertNotEmpty($resetUrl);
        $this->assertStringContainsString('/reset-password/', $resetUrl);

        $parsedPath = parse_url($resetUrl, PHP_URL_PATH);
        $parsedQuery = parse_url($resetUrl, PHP_URL_QUERY);
        $token = basename((string) $parsedPath);

        $this->get($parsedPath . '?' . $parsedQuery)
            ->assertStatus(200)
            ->assertSee($token)
            ->assertSee('reset@omahamah.com');

        // Production without SMTP configured never leaks reset_url and returns 503
        $originalEnv = app()->environment();
        app()->instance('env', 'production');
        try {
            $this->postJson('/api/forgot-password', [
                'email' => 'reset@omahamah.com',
            ])->assertStatus(503)
              ->assertJsonMissingPath('reset_url');
        } finally {
            app()->instance('env', $originalEnv);
        }

        // Invalid token returns Indonesian error
        $this->postJson('/api/reset-password', [
            'token' => 'invalid-token',
            'email' => 'reset@omahamah.com',
            'password' => 'brandnewpass123',
            'password_confirmation' => 'brandnewpass123',
        ])->assertStatus(400)
          ->assertJson(['success' => false]);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'reset@omahamah.com',
            'password' => 'brandnewpass123',
            'password_confirmation' => 'brandnewpass123',
        ])->assertStatus(200)
          ->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('brandnewpass123', $user->password));
    }

    public function test_cloudinary_upload_integration_for_rooms_admin_and_user_profile(): void
    {
        config([
            'services.cloudinary.cloud_name' => 'demo-cloud',
            'services.cloudinary.api_key' => 'demo-key',
            'services.cloudinary.api_secret' => 'demo-secret',
            'services.cloudinary.folder' => 'omah-amah',
        ]);

        $roomUrl = 'https://res.cloudinary.com/demo-cloud/image/upload/v1700000001/omah-amah/rooms/room-pic.jpg';
        $profileUrl = 'https://res.cloudinary.com/demo-cloud/image/upload/v1700000002/omah-amah/profile/user-pic.jpg';

        Http::fake([
            'https://api.cloudinary.com/v1_1/demo-cloud/image/upload' => Http::sequence()
                ->push(['secure_url' => $roomUrl, 'public_id' => 'omah-amah/rooms/room-pic'], 200)
                ->push(['secure_url' => $profileUrl, 'public_id' => 'omah-amah/profile/user-pic'], 200),
            'https://api.cloudinary.com/v1_1/demo-cloud/image/destroy' => Http::response(['result' => 'ok'], 200),
        ]);

        // Admin uploads room image to Cloudinary
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $roomRes = $this->post('/api/rooms', [
            'room_code' => 'CL01',
            'name' => 'Kamar Cloud',
            'room_type' => 'premium',
            'monthly_price' => 1500000,
            'availability' => 'tersedia',
            'image_file' => UploadedFile::fake()->image('cloud-room.jpg', 500, 400),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $roomId = $roomRes->json('data.id');
        $this->assertDatabaseHas('rooms', [
            'id' => $roomId,
            'image_url' => $roomUrl,
        ]);

        // Penghuni uploads profile photo to Cloudinary and views render URL directly (not /storage/https://...)
        $penghuni = $this->createPenghuni();
        $this->actingAs($penghuni);

        $this->post('/user/profile/photo', [
            'photo' => UploadedFile::fake()->image('cloud-avatar.jpg', 300, 300),
        ])->assertRedirect('/user/profile');

        $penghuni->refresh();
        $this->assertSame($profileUrl, $penghuni->profile_photo);
        $this->assertSame($profileUrl, $penghuni->profile_photo_url);

        $this->get('/user/dashboard')
            ->assertStatus(200)
            ->assertSee($profileUrl, false)
            ->assertDontSee('storage/https://', false);

        $this->get('/user/profile')
            ->assertStatus(200)
            ->assertSee($profileUrl, false)
            ->assertDontSee('storage/https://', false);

        // Deleting room triggers Cloudinary destroy call
        $this->actingAs($admin);
        $this->deleteJson("/api/rooms/{$roomId}")->assertStatus(200);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.cloudinary.com/v1_1/demo-cloud/image/destroy'
            && $request['public_id'] === 'omah-amah/rooms/room-pic');
    }

    public function test_vercel_api_entrypoint_preserves_api_prefix_in_request_path(): void
    {
        $request = \Illuminate\Http\Request::create(
            '/api/login',
            'POST',
            [],
            [],
            [],
            [
                'SCRIPT_FILENAME' => '/var/task/user/api/index.php',
                'SCRIPT_NAME' => '/index.php',
                'PHP_SELF' => '/index.php',
                'REQUEST_URI' => '/api/login',
            ]
        );

        $this->assertSame('api/login', $request->path());
    }

    public function test_resident_and_admin_workflow_end_to_end(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $admin = $this->createAdmin();
        $resident = $this->createPenghuni([
            'name' => 'Penghuni Baru',
            'email' => 'baru.penghuni@omahamah.com',
            'role' => 'penghuni',
        ]);
        $otherResident = $this->createPenghuni([
            'name' => 'Penghuni Lain',
            'email' => 'lain@omahamah.com',
            'role' => 'penghuni',
        ]);

        // Unauthenticated requests get 401 on resident APIs
        $this->getJson('/api/resident/dashboard-summary')->assertStatus(401);

        // Admin configures resident Wi-Fi; public /api/profile hides Wi-Fi password
        $this->actingAs($admin)
            ->putJson('/api/admin/wifi', [
                'wifi_name' => 'OmahAmah_Pro',
                'wifi_password' => 'rahasia99',
            ])->assertStatus(200);

        $publicProfile = $this->getJson('/api/profile')->assertStatus(200)->json('data');
        $this->assertArrayNotHasKey('wifi_password', $publicProfile);

        // Admin assigns resident to room
        $roomId = DB::table('rooms')->where('slug', 'standard')->value('id');
        $this->actingAs($admin)->postJson('/api/admin/tenancies', [
            'user_id' => $resident->id,
            'room_id' => $roomId,
            'room_number' => 'A05',
            'start_date' => '2026-11-01',
            'due_date' => '2026-12-01',
            'monthly_rent' => 950000,
        ])->assertStatus(201);

        // Admin creates bill & announcement
        $paymentId = $this->actingAs($admin)->postJson('/api/admin/payments', [
            'user_id' => $resident->id,
            'billing_month' => 'Desember 2026',
            'amount' => 950000,
            'due_date' => '2026-12-01',
        ])->assertStatus(201)->json('data.id');

        $annId = $this->actingAs($admin)->postJson('/api/admin/announcements', [
            'category' => 'umum',
            'title' => 'Perbaikan Pompa Air',
            'content' => 'Pompa air akan diperiksa pukul 10.00 WIB.',
        ])->assertStatus(201)->json('data.id');

        // Resident reads Wi-Fi and summary
        $this->actingAs($resident)->getJson('/api/resident/dashboard-summary')
            ->assertStatus(200)
            ->assertJsonPath('data.tenancy.room_number', 'A05')
            ->assertJsonPath('data.wifi.wifi_password', 'rahasia99');

        // Resident uploads payment proof; another resident cannot access/submit proof
        $proofFile = UploadedFile::fake()->image('bukti.jpg', 400, 400);
        $this->actingAs($otherResident)->postJson("/api/resident/payments/{$paymentId}/proof", [
            'payment_method' => 'Transfer Bank',
        ])->assertStatus(404);

        $this->actingAs($resident)->post("/api/resident/payments/{$paymentId}/proof", [
            'payment_method' => 'Transfer Bank',
            'proof_file' => $proofFile,
        ])->assertStatus(200);

        $this->assertDatabaseHas('resident_payments', [
            'id' => $paymentId,
            'status' => 'menunggu_verifikasi',
        ]);

        // Resident submits complaint & laundry order
        $complaintId = $this->actingAs($resident)->post('/api/resident/complaints', [
            'category' => 'fasilitas',
            'title' => 'Kunci pintu macet',
            'description' => 'Kunci pintu kamar A05 sulit diputar.',
            'photo_file' => UploadedFile::fake()->image('pintu.png', 300, 300),
        ])->assertStatus(201)->json('data.id');

        $laundryId = $this->actingAs($resident)->postJson('/api/resident/laundry-orders', [
            'weight_kg' => 4,
            'notes' => 'Baju kerja dipisah',
        ])->assertStatus(201)->json('data.id');

        // Admin verifies payment, updates complaint, laundry, and overview
        $this->actingAs($admin)->putJson("/api/admin/payments/{$paymentId}", [
            'status' => 'lunas',
            'admin_note' => 'Diterima',
        ])->assertStatus(200);

        $this->actingAs($admin)->putJson("/api/admin/complaints/{$complaintId}", [
            'status' => 'selesai',
            'admin_response' => 'Sudah diganti silinder baru.',
        ])->assertStatus(200);

        $this->actingAs($admin)->putJson("/api/admin/laundry-orders/{$laundryId}", [
            'status' => 'siap_diambil',
        ])->assertStatus(200);

        $this->actingAs($admin)->getJson('/api/admin/residents/overview')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->actingAs($admin)->deleteJson("/api/admin/announcements/{$annId}")
            ->assertStatus(200);
    }
}
