<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicCatalogService
{
    private const TTL_SECONDS = 300;
    private const KEY_LANDING_SUMMARY = 'omah_amah.catalog.landing_summary';
    private const KEY_ROOMS_API = 'omah_amah.catalog.rooms_api';
    private const KEY_FACILITIES = 'omah_amah.catalog.facilities';
    private const KEY_FAQS = 'omah_amah.catalog.faqs';
    private const KEY_PROFILE = 'omah_amah.catalog.profile';
    private const KEY_LAUNDRY = 'omah_amah.catalog.laundry';
    private const KEY_USER_ROOMS_PAGE = 'omah_amah.catalog.user_rooms_page';
    private const KEY_ROOM_SLUGS = 'omah_amah.catalog.room_slugs';

    /**
     * Ambil ringkasan untuk halaman landing page dengan cache dan fallback aman.
     */
    public function getLandingSummary(): array
    {
        try {
            return Cache::remember(self::KEY_LANDING_SUMMARY, self::TTL_SECONDS, function () {
                $kostProfile = $this->getKostProfile();
                $rooms = $this->getRoomsWithFacilities();
                $activeRoomsCount = $rooms->count();
                $typeCount = $rooms->pluck('room_type')->filter()->unique()->count();

                return [
                    'kostProfile' => $kostProfile,
                    'totalRooms' => $activeRoomsCount > 0 ? $activeRoomsCount : 21,
                    'totalRoomTypes' => $typeCount > 0 ? $typeCount : 3,
                    'laundry' => $this->getPrimaryLaundry(),
                ];
            });
        } catch (\Throwable $e) {
            return [
                'kostProfile' => null,
                'totalRooms' => 21,
                'totalRoomTypes' => 3,
                'laundry' => null,
            ];
        }
    }

    /**
     * Ambil seluruh kamar aktif beserta relasi fasilitas tanpa N+1 query.
     */
    public function getRoomsWithFacilities(): Collection
    {
        return Cache::remember(self::KEY_ROOMS_API, self::TTL_SECONDS, function () {
            $rooms = DB::table('rooms')
                ->where('is_active', true)
                ->orderBy('room_code')
                ->get();

            if ($rooms->isEmpty()) {
                return $rooms;
            }

            $facilitiesByRoom = DB::table('facilities')
                ->join('room_facility', 'facilities.id', '=', 'room_facility.facility_id')
                ->whereIn('room_facility.room_id', $rooms->pluck('id')->all())
                ->select('room_facility.room_id', 'facilities.id', 'facilities.name')
                ->get()
                ->groupBy('room_id');

            foreach ($rooms as $room) {
                $room->facilities = ($facilitiesByRoom->get($room->id) ?? collect())
                    ->map(fn ($item) => (object) ['id' => $item->id, 'name' => $item->name])
                    ->values();
            }

            return $rooms;
        });
    }

    /**
     * Ambil detail kamar aktif berdasarkan slug untuk endpoint API.
     */
    public function getRoomDetailBySlug(string $slug): ?object
    {
        $cacheKey = $this->roomApiKey($slug);
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $room = DB::table('rooms')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (!$room) {
            return null;
        }

        $room->facilities = DB::table('facilities')
            ->join('room_facility', 'facilities.id', '=', 'room_facility.facility_id')
            ->where('room_facility.room_id', $room->id)
            ->select('facilities.id', 'facilities.name')
            ->get();

        $this->rememberSlugKey($slug);
        Cache::put($cacheKey, $room, self::TTL_SECONDS);

        return $room;
    }

    /**
     * Ambil daftar fasilitas aktif.
     */
    public function getActiveFacilities(): Collection
    {
        return Cache::remember(self::KEY_FACILITIES, self::TTL_SECONDS, function () {
            return DB::table('facilities')
                ->where('is_active', true)
                ->orderBy('category')
                ->get();
        });
    }

    /**
     * Ambil daftar FAQ aktif.
     */
    public function getActiveFaqs(): Collection
    {
        return Cache::remember(self::KEY_FAQS, self::TTL_SECONDS, function () {
            return DB::table('faqs')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        });
    }

    /**
     * Ambil profil kost utama (tanpa kredensial Wi-Fi internal penghuni).
     */
    public function getKostProfile(): ?object
    {
        return Cache::remember(self::KEY_PROFILE, self::TTL_SECONDS, function () {
            $profile = DB::table('kost_profiles')->first();
            if ($profile) {
                unset($profile->wifi_name, $profile->wifi_password);
            }

            return $profile;
        });
    }

    /**
     * Ambil layanan laundry utama.
     */
    public function getPrimaryLaundry(): ?object
    {
        return Cache::remember(self::KEY_LAUNDRY, self::TTL_SECONDS, function () {
            return DB::table('laundry_services')
                ->where('id', 1)
                ->first();
        });
    }

    /**
     * Ambil data Eloquent ter-cache untuk halaman katalog kamar user.
     */
    public function getUserRoomsPageData(): array
    {
        return Cache::remember(self::KEY_USER_ROOMS_PAGE, self::TTL_SECONDS, function () {
            $rooms = Room::with(['facilities' => function ($q) {
                    $q->where('is_active', true);
                }])
                ->where('is_active', true)
                ->orderBy('monthly_price', 'asc')
                ->get();

            $facilities = Facility::where('is_active', true)
                ->orderBy('category')
                ->orderBy('name')
                ->get();

            return compact('rooms', 'facilities');
        });
    }

    /**
     * Ambil model kamar Eloquent ter-cache berdasarkan slug untuk halaman detail kamar user.
     */
    public function getUserRoomBySlug(string $slug): ?Room
    {
        $cacheKey = $this->roomPageKey($slug);
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $room = Room::with('facilities')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (!$room) {
            return null;
        }

        $this->rememberSlugKey($slug);
        Cache::put($cacheKey, $room, self::TTL_SECONDS);

        return $room;
    }

    /**
     * Siapkan payload awal untuk Dashboard User agar tampil instan tanpa waterfall API.
     */
    public function getUserDashboardPayload(): ?array
    {
        try {
            return [
                'profile' => [
                    'success' => true,
                    'data' => $this->getKostProfile(),
                ],
                'rooms' => [
                    'success' => true,
                    'data' => $this->getRoomsWithFacilities(),
                ],
                'facilities' => [
                    'success' => true,
                    'data' => $this->getActiveFacilities(),
                ],
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Siapkan payload awal untuk halaman Informasi Kost agar tampil instan tanpa waterfall API.
     */
    public function getUserInformationPayload(): ?array
    {
        try {
            $base = $this->getUserDashboardPayload();
            if ($base === null) {
                return null;
            }

            $base['faqs'] = [
                'success' => true,
                'data' => $this->getActiveFaqs(),
            ];
            $base['laundry'] = [
                'success' => true,
                'data' => $this->getPrimaryLaundry(),
            ];

            return $base;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Hapus cache katalog publik setelah admin mengubah data.
     */
    public function forgetCatalogCache(?string $slug = null): void
    {
        foreach ([
            self::KEY_LANDING_SUMMARY,
            self::KEY_ROOMS_API,
            self::KEY_FACILITIES,
            self::KEY_FAQS,
            self::KEY_PROFILE,
            self::KEY_LAUNDRY,
            self::KEY_USER_ROOMS_PAGE,
        ] as $key) {
            Cache::forget($key);
        }

        $slugs = Cache::get(self::KEY_ROOM_SLUGS, []);
        if ($slug !== null && $slug !== '') {
            $slugs[] = $slug;
        }

        foreach (array_unique($slugs) as $cachedSlug) {
            Cache::forget($this->roomApiKey($cachedSlug));
            Cache::forget($this->roomPageKey($cachedSlug));
        }

        Cache::forget(self::KEY_ROOM_SLUGS);
    }

    private function rememberSlugKey(string $slug): void
    {
        $slugs = Cache::get(self::KEY_ROOM_SLUGS, []);
        if (!in_array($slug, $slugs, true)) {
            $slugs[] = $slug;
            Cache::put(self::KEY_ROOM_SLUGS, $slugs, self::TTL_SECONDS);
        }
    }

    private function roomApiKey(string $slug): string
    {
        return 'omah_amah.catalog.room_api.' . $slug;
    }

    private function roomPageKey(string $slug): string
    {
        return 'omah_amah.catalog.room_page.' . $slug;
    }
}
