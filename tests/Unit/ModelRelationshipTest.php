<?php

namespace Tests\Unit;

use App\Models\Facility;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_and_facility_many_to_many_relationship(): void
    {
        $room = Room::create([
            'room_code' => 'U01',
            'name' => 'Kamar Unit Test',
            'slug' => 'kamar-unit-test',
            'room_type' => 'standard',
            'monthly_price' => 1150000,
            'availability' => 'tersedia',
            'is_active' => true,
        ]);

        $facility = Facility::create([
            'name' => 'Wi-Fi Unit',
            'category' => 'bersama',
            'description' => 'Internet kencang',
            'is_active' => true,
        ]);

        $room->facilities()->attach($facility->id);

        $room->refresh()->load('facilities');
        $facility->refresh()->load('rooms');

        $this->assertTrue($room->is_active);
        $this->assertSame('1150000.00', $room->monthly_price);
        $this->assertCount(1, $room->facilities);
        $this->assertSame('Wi-Fi Unit', $room->facilities->first()->name);
        $this->assertCount(1, $facility->rooms);
        $this->assertSame('U01', $facility->rooms->first()->room_code);
    }

    public function test_user_hides_sensitive_attributes_when_serialized(): void
    {
        $user = User::factory()->create([
            'role' => 'penghuni',
            'phone' => '081234567890',
        ]);

        $serialized = $user->toArray();

        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);
        $this->assertSame('penghuni', $serialized['role']);
        $this->assertSame('081234567890', $serialized['phone']);
    }
}
