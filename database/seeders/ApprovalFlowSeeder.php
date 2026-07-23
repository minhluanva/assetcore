<?php

namespace Database\Seeders;

use App\Models\ApprovalFlow;
use App\Models\ApprovalStep;
use App\Models\Handover;
use Illuminate\Database\Seeder;

class ApprovalFlowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $flow = ApprovalFlow::updateOrCreate(
            ['model_type' => Handover::class],
            ['name' => 'Default Handover Sequence', 'is_active' => true]
        );

        $steps = [
            [
                'name' => 'Transferor Signature',
                'key' => 'transferor_sign',
                'dynamic_role' => 'transferor',
                'sort_order' => 1,
                'require_signature' => true,
            ],
            [
                'name' => 'Manager Signature',
                'key' => 'manager_sign',
                'role' => 'manager',
                'sort_order' => 2,
                'require_signature' => true,
            ],
            [
                'name' => 'Internal Control Signature',
                'key' => 'internal_control_sign',
                'role' => 'Internal_acc',
                'sort_order' => 3,
                'require_signature' => true,
            ],
            [
                'name' => 'Recipient Signature',
                'key' => 'recipient_sign',
                'dynamic_role' => 'recipient',
                'sort_order' => 4,
                'require_signature' => true,
            ],
        ];

        foreach ($steps as $stepData) {
            ApprovalStep::updateOrCreate(
                [
                    'approval_flow_id' => $flow->id,
                    'key' => $stepData['key'],
                ],
                $stepData
            );
        }
    }
}
