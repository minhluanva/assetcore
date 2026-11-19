<?php

namespace App\Services;

use App\Models\Material;
use App\Models\WarehouseOutbound;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventorySuggestionService
{
    /**
     * Get inventory restock suggestions based on usage frequency.
     *
     * @return Collection
     */
    public function getSuggestions(): Collection
    {
        // 1. Find materials already in transit or draft restock orders
        $pendingMaterialIds = \App\Models\RestockOrder::whereIn('status', [
            \App\Models\RestockOrder::STATUS_DRAFT,
            \App\Models\RestockOrder::STATUS_PENDING_REVIEW,
            \App\Models\RestockOrder::STATUS_ORDERED,
        ])->pluck('material_id')->toArray();

        // 2. Get all recurring materials not already pending, with their type
        $materials = Material::where('is_recurring', true)
            ->whereNotIn('id', $pendingMaterialIds)
            ->with('peripheralType')
            ->get()
            ->filter(function (Material $material) {
                // Use the type-level threshold if configured, otherwise fall back to material's own min_stock
                $threshold = $material->peripheralType?->suggestion_min_stock ?? $material->min_stock;
                return $material->current_stock <= $threshold;
            });

        $suggestions = collect();

        foreach ($materials as $material) {
            $threshold = $material->suggestion_threshold_months ?: 3;
            
            // 3. Calculate average monthly usage over the threshold period
            $avgUsage = $this->calculateAverageMonthlyUsage($material->id, $threshold);
            
            // 4. Recommended quantity
            $recommendedQty = ceil(($avgUsage * 1.5)) ?: $material->min_stock;
            
            if ($recommendedQty <= $material->current_stock) {
                $recommendedQty = $material->min_stock * 2;
            }

            $suggestions->push([
                'material_id' => $material->id,
                'material_name' => $material->material_name,
                'material_code' => $material->material_code,
                'unit' => $material->unit,
                'current_stock' => $material->current_stock,
                'min_stock' => $material->min_stock,
                'avg_monthly_usage' => round($avgUsage, 2),
                'recommended_qty' => $recommendedQty,
            ]);
        }

        return $suggestions;
    }

    /**
     * Calculate average monthly usage for a material.
     */
    public function calculateAverageMonthlyUsage(int $materialId, int $months): float
    {
        $startDate = now()->subMonths($months)->startOfMonth();
        
        $totalUsage = WarehouseOutbound::active()
            ->where('material_id', $materialId)
            ->where('outbound_date', '>=', $startDate->toDateString())
            ->sum('quantity');

        return (float) ($totalUsage / $months);
    }

    /**
     * Get top departments by usage.
     */
    public function getTopDepartments(int $limit = 5): Collection
    {
        return WarehouseOutbound::active()
            ->select('department', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('department')
            ->orderByDesc('total_qty')
            ->limit($limit)
            ->get();
    }

    /**
     * Get fast-moving items.
     */
    public function getFastMovingItems(int $limit = 10): Collection
    {
        return WarehouseOutbound::active()
            ->join('materials', 'warehouse_outbound.material_id', '=', 'materials.id')
            ->select(
                'materials.material_name',
                'materials.material_code',
                DB::raw('SUM(warehouse_outbound.quantity) as total_qty'),
                DB::raw('COUNT(warehouse_outbound.id) as frequency')
            )
            ->groupBy('materials.id', 'materials.material_name', 'materials.material_code')
            ->orderByDesc('frequency')
            ->limit($limit)
            ->get();
    }
}
