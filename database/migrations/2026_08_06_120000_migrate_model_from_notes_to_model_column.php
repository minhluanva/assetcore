<?php

use App\Models\Device;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Device::all()->each(function ($device) {
            if ($device->notes && preg_match('/Model:\s*([^\r\n;]+)/i', $device->notes, $matches)) {
                $extractedModel = trim($matches[1]);
                if (!empty($extractedModel)) {
                    $updateData = [];
                    if (empty($device->model)) {
                        $updateData['model'] = $extractedModel;
                    }
                    // Remove "Model: ..." from notes
                    $newNotes = trim(preg_replace('/Model:\s*[^\r\n;]+;?\s*/i', '', $device->notes));
                    $updateData['notes'] = $newNotes ?: null;

                    $device->update($updateData);
                }
            }
        });
    }

    public function down(): void
    {
    }
};
