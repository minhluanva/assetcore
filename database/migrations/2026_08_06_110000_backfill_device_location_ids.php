<?php

use App\Models\Device;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Device::whereNull('location_id')
            ->whereNotNull('rack_id')
            ->with('rack')
            ->get()
            ->each(function ($device) {
                if ($device->rack && $device->rack->location_id) {
                    $device->update(['location_id' => $device->rack->location_id]);
                }
            });
    }

    public function down(): void
    {
    }
};
