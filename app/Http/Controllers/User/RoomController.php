<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\PublicCatalogService;

class RoomController extends Controller
{
    public function __construct(private readonly PublicCatalogService $catalog)
    {
    }

    public function index()
    {
        return view('user.rooms', $this->catalog->getUserRoomsPageData());
    }

    public function show($slug)
    {
        $room = $this->catalog->getUserRoomBySlug((string) $slug);
        abort_unless($room !== null, 404);

        return view('user.room-detail', compact('room'));
    }
}