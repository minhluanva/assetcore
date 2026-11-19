<?php

namespace App\Services;

use App\Models\RestockBatch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class RestockSuggestionExportService
{
    public function exportSuggestionsToPdf(array $suggestions, ?string $notes = null, ?string $userName = null, ?string $reviewUrl = null): string
    {
        return $this->makeSuggestionsPdf($suggestions, $notes, $userName, $reviewUrl)->output();
    }

    public function exportBatchToPdf(RestockBatch $batch): string
    {
        $batch->loadMissing(['orders.material', 'user']);

        $suggestions = $batch->orders->map(fn ($order) => [
            'material_name' => $order->material->material_name,
            'material_code' => $order->material->material_code,
            'unit' => $order->material->unit,
            'current_stock' => $order->material->current_stock,
            'recommended_qty' => $order->quantity_ordered,
        ])->all();

        return $this->exportSuggestionsToPdf(
            $suggestions,
            $batch->notes,
            $batch->user?->name,
            $batch->isReviewable() ? $batch->reviewUrl() : null,
        );
    }

    public function filename(?RestockBatch $batch = null): string
    {
        $suffix = $batch ? 'batch-' . $batch->id : now()->format('Y-m-d');

        return 'restock-suggestion-' . $suffix . '.pdf';
    }

    public function makeSuggestionsPdf(array $suggestions, ?string $notes = null, ?string $userName = null, ?string $reviewUrl = null)
    {
        return Pdf::loadView('pdf.inventory-suggestion-report', [
            'suggestions' => $suggestions,
            'notes' => $notes,
            'userName' => $userName ?? __('Warehouse Team'),
            'reviewUrl' => $reviewUrl,
        ])->setPaper('A4', 'portrait');
    }
}
