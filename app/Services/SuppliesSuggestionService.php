<?php

namespace App\Services;

use App\Models\SupplyRequest;
use App\Models\Material;
use Illuminate\Support\Facades\DB;

class SuppliesSuggestionService
{
    /**
     * Calculate the repetition index for materials based on approved requests.
     * 
     * @param int $months  Duration in months to analyze
     * @param int $requestThreshold  Minimum number of requests to consider "High repetition"
     * @param int $userThreshold  Minimum number of unique users to consider "High repetition"
     * @return \Illuminate\Support\Collection
     */
    public function getOrderingSuggestions(int $months = 6, int $requestThreshold = 3, int $userThreshold = 2)
    {
        $cutoffDate = now()->subMonths($months);

        return SupplyRequest::query()
            ->where('status', SupplyRequest::STATUS_APPROVED)
            ->where('created_at', '>=', $cutoffDate)
            ->select('material_id')
            ->selectRaw('COUNT(*) as total_requests')
            ->selectRaw('COUNT(DISTINCT user_id) as unique_users')
            ->selectRaw('SUM(approved_quantity) as total_approved_qty')
            ->groupBy('material_id')
            ->get()
            ->map(function ($item) use ($requestThreshold, $userThreshold) {
                $material = Material::find($item->material_id);
                
                $item->material_name = $material?->material_name ?? 'Unknown';
                $item->material_code = $material?->material_code ?? 'N/A';
                $item->current_stock = $material?->current_stock ?? 0;
                $item->unit = $material?->unit ?? '';
                
                // Logic for "Repetition Index"
                $item->is_high_repetition = ($item->total_requests >= $requestThreshold) && ($item->unique_users >= $userThreshold);
                
                // Suggested order quantity (simple average of last periods, adjusted for stock)
                $avgPerMonth = $item->total_approved_qty / 6; // analyze 6 months
                $item->suggested_order_qty = max(0, ceil($avgPerMonth * 3) - $item->current_stock); // suggested for 3 months ahead

                return $item;
            })
            ->filter(fn($item) => $item->is_high_repetition); // Only suggest high repetition items
    }
}
