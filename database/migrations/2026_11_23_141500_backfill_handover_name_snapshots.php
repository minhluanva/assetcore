<?php

use App\Models\Handover;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Handover::with(['transferor', 'user', 'admin', 'assignments.user'])
            ->chunkById(100, function ($handovers) {
                foreach ($handovers as $handover) {
                    $updates = [];

                    if (blank($handover->transferor_name_snapshot)) {
                        $tName = $handover->getDisplayTransferorName();
                        if ($tName !== __('N/A')) {
                            $updates['transferor_name_snapshot'] = $tName;
                        }
                    }

                    if (blank($handover->recipient_name_snapshot)) {
                        $rName = $handover->getDisplayRecipientName();
                        if ($rName !== __('N/A')) {
                            $updates['recipient_name_snapshot'] = $rName;
                        }
                    }

                    if (!empty($updates)) {
                        $handover->forceFill($updates)->saveQuietly();
                    }
                }
            });
    }

    public function down(): void
    {
        // Non-destructive data backfill
    }
};
