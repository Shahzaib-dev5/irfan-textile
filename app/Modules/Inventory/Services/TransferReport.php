<?php

namespace App\Modules\Inventory\Services;

use App\Models\Company;
use App\Models\Document;
use App\Modules\Core\Services\CompanyBranding;

class TransferReport
{
    public function data(Document $document): array
    {
        $transfer = $document->transfer;
        $transfer->load('lines.source.lot.item.baseUnit', 'lines.source.location.warehouse', 'lines.destination.location.warehouse');
        $rows = [];
        $totals = [];
        foreach ($transfer->lines as $line) {
            $item = $line->source->lot->item;
            $unit = $item->baseUnit->code;
            $totals[$unit] = bcadd($totals[$unit] ?? '0', $line->quantity, 6);
            $rows[] = [
                $item->sku.' / '.$item->name,
                $line->source->location->display_name,
                $line->destination->location->display_name,
                $this->quantity($line->quantity, $unit),
            ];
        }

        return [
            'document' => $document,
            'company' => Company::find(1),
            'logo' => app(CompanyBranding::class)->documentLogo(),
            'module' => 'inventory',
            'kind' => 'transfer',
            'title' => $document->reversal_of_document_id ? 'Warehouse Transfer Reversal' : 'Warehouse Transfer',
            'meta' => [
                'Transfer date' => $document->document_date->format('d M Y'),
                'Total quantity' => implode(', ', array_map($this->quantity(...), $totals, array_keys($totals))),
                'Reference' => $document->external_reference,
            ],
            'columns' => ['Item', 'From warehouse', 'To warehouse', 'Quantity'],
            'rows' => $rows,
            'total' => null,
            'notes' => $transfer->remarks,
        ];
    }

    private function quantity(string $quantity, string $unit): string
    {
        return rtrim(rtrim($quantity, '0'), '.').' '.$unit;
    }
}
