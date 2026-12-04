<?php

namespace Tests\Feature;

use App\Models\CalendarException;
use App\Models\Room;
use App\Models\ThresholdSetting;
use Database\Seeders\CalendarExceptionSeeder;
use Database\Seeders\RoomSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_exception_seeder_is_idempotent(): void
    {
        $this->seed(CalendarExceptionSeeder::class);
        $firstCount = CalendarException::count();

        $this->assertGreaterThan(0, $firstCount);

        $this->seed(CalendarExceptionSeeder::class);
        $secondCount = CalendarException::count();

        $this->assertSame($firstCount, $secondCount);
    }

    public function test_threshold_setting_seeder_preserves_existing_admin_configuration(): void
    {
        $this->seed(ThresholdSettingSeeder::class);

        $setting = ThresholdSetting::where('key', 'utilization_low_max')->firstOrFail();
        $setting->update([
            'value' => '35',
            'updated_by' => 'Admin Uji',
        ]);

        $this->seed(ThresholdSettingSeeder::class);

        $this->assertSame('35', ThresholdSetting::where('key', 'utilization_low_max')->value('value'));
        $this->assertSame('Admin Uji', ThresholdSetting::where('key', 'utilization_low_max')->value('updated_by'));
    }

    public function test_room_seeder_preserves_existing_room_status(): void
    {
        $this->seed(RoomSeeder::class);

        $room = Room::firstOrFail();
        $room->update(['status' => 'perbaikan']);

        $this->seed(RoomSeeder::class);

        $this->assertSame('perbaikan', $room->fresh()->status);
    }
}
