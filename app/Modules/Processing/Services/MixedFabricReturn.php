<?php

namespace App\Modules\Processing\Services;

use App\Models\Document;
use App\Models\ProcessingDispatchLine;
use App\Models\ProcessingReceipt;
use App\Models\Unit;
use App\Modules\Inventory\Services\InventoryGuard as Guard;
use App\Modules\Inventory\Support\Decimal as D;

class MixedFabricReturn
{
    public function __construct(private ProcessingService $processing) {}

    public function confirm(int $actor, ProcessingDispatchLine $dispatch, array $data, string $receiptKey): Document
    {
        $step = $dispatch->step;
        if ($data['destination'] !== 'warehouse' || $data['disposition'] !== 'accepted'
            || $step->inputItem->baseUnit->code !== 'M' || $step->outputItem->baseUnit->code !== 'M') {
            Guard::fail('Mixed returns require an accepted meter-based dispatch returning to our warehouse.');
        }

        $complete = (int) $data['complete_suit_quantity'];
        $completeMeters = D::input($data['complete_suit_meters'] ?? '0');
        if (($complete > 0) !== (bccomp($completeMeters, '0', 6) > 0)) {
            Guard::fail('Enter retained meters for complete suits only when you receive complete suits.');
        }
        $outputs = $complete > 0 ? [['quantity' => $complete, 'meters' => $completeMeters, 'complete_suit_bundle' => true, 'suffix' => 'SETS']] : [];
        foreach ($data['incomplete_sets'] as $index => $set) {
            $received = array_intersect_key($set, FabricMeasurement::COMPONENTS);
            if (count($received) < 1 || count($received) >= count(FabricMeasurement::COMPONENTS)) {
                Guard::fail('Each incomplete set must have at least one received component and at least one missing component.');
            }
            $number = $index + 1;
            foreach (FabricMeasurement::COMPONENTS as $code => $label) {
                if (isset($received[$code])) {
                    $outputs[] = [
                        'quantity' => 1, 'meters' => D::input($received[$code]), 'component_code' => $code,
                        'suffix' => $number.'-'.strtoupper($code), 'group_reference' => $set['reference'] ?? 'Incomplete set '.$number,
                    ];
                }
            }
        }
        $weights = array_column($outputs, 'meters');
        $retained = self::sum($weights);
        $loss = D::input($data['loss_quantity'] ?? '0');
        $closed = D::input($data['source_quantity']);
        if (bccomp(bcadd($retained, $loss, 6), $closed, 6) !== 0) {
            Guard::fail('Quantity being closed must equal all retained meters plus actual loss.');
        }
        $places = min(6, $step->inputItem->baseUnit->decimal_places);
        if (bccomp($loss, bcadd($loss, '0', $places), 6) !== 0) {
            Guard::fail('Loss exceeds the meter unit precision.');
        }
        $lossShares = self::split($loss, $weights, $places);
        $billable = $this->billable($dispatch, $data, $complete, $retained, $closed);
        $lot = 'FI-'.str_replace('-', '', $data['request_key']);
        $lines = [];
        foreach ($outputs as $index => $output) {
            $lines[] = [
                'processing_dispatch_line_id' => $dispatch->id,
                'disposition' => 'accepted',
                'source_quantity' => bcadd($output['meters'], $lossShares[$index], 6),
                'output_quantity' => (string) $output['quantity'],
                'output_source_equivalent_quantity' => $output['meters'],
                'loss_quantity' => $lossShares[$index],
                'return_unit_code' => isset($output['complete_suit_bundle']) ? 'SET' : 'PCS',
                'complete_suit_bundle' => $output['complete_suit_bundle'] ?? false,
                'component_code' => $output['component_code'] ?? null,
                'group_reference' => $output['group_reference'] ?? null,
                'accepted_service_quantity' => $index === 0 ? $billable : '0',
                'actual_unit_rate_pkr' => $data['actual_unit_rate_pkr'] ?? null,
                'actual_billing_unit_id' => $data['actual_billing_unit_id'] ?? null,
                'receiving_location_id' => $data['receiving_location_id'] ?? 0,
                'quality_status' => $data['quality_status'] ?? 'pending',
                'lot_number' => $lot.'-'.$output['suffix'],
            ];
        }

        return $this->processing->confirm($actor, [
            'kind' => 'receipt', 'document_date' => $data['document_date'], 'idempotency_key' => $receiptKey,
            'processing_job_document_id' => $dispatch->dispatch->processing_job_document_id,
            'vendor_party_role_id' => $dispatch->dispatch->vendor_party_role_id,
            'contractor_reference' => $data['laat_reference'], 'lines' => $lines,
            'remarks' => mb_substr($complete.' complete suits; '.count($data['incomplete_sets']).' incomplete set records; '.$retained.' M retained. '.($data['remarks'] ?? ''), 0, 1000),
        ], mixedReturn: true);
    }

    private function billable(ProcessingDispatchLine $dispatch, array $data, int $complete, string $retained, string $closed): string
    {
        $step = $dispatch->step;
        $unit = isset($data['actual_unit_rate_pkr']) ? Unit::findOrFail($data['actual_billing_unit_id']) : $step->billingUnit;
        $manual = isset($data['accepted_service_quantity']) ? D::input($data['accepted_service_quantity']) : null;
        if ($unit->code === 'M') {
            $expected = str_contains(strtolower($step->service->code), 'dyeing') ? $closed : $retained;
            if ($manual !== null && bccomp($manual, $expected, 6) !== 0) {
                Guard::fail('Billable meters must match the measured billing basis for this service.');
            }

            return $expected;
        }
        if (in_array($unit->code, ['SUIT', 'SET'], true)) {
            if ($manual !== null && bccomp($manual, (string) $complete, 6) > 0) {
                Guard::fail('Suit billing cannot exceed the complete suits received. Incomplete sets are excluded.');
            }

            return $manual ?? (string) $complete;
        }
        if ($manual === null || blank($data['remarks'] ?? null)) {
            Guard::fail('Enter the inspected billable quantity and evidence for this rate unit.');
        }

        return $manual;
    }

    public static function sum(array $weights): string
    {
        return array_reduce($weights, fn ($sum, $weight) => bcadd($sum, $weight, 6), '0.000000');
    }

    public static function serviceShares(ProcessingReceipt $receipt): array
    {
        if (! $receipt->usesMixedReturn()) {
            return $receipt->lines->pluck('service_accrual_pkr', 'id')->all();
        }

        return self::split(
            $receipt->lines->reduce(fn ($sum, $line) => bcadd($sum, $line->service_accrual_pkr, 4), '0.0000'),
            $receipt->lines->pluck('output_source_equivalent_quantity', 'id')->all(),
            4,
        );
    }

    /** Round cumulative shares, with the final output taking the exact residual. */
    public static function split(string $total, array $weights, int $places): array
    {
        $denominator = self::sum($weights);
        $cumulative = '0';
        $allocated = '0';
        $shares = [];
        foreach ($weights as $key => $weight) {
            $cumulative = bcadd($cumulative, $weight, 6);
            $target = $key === array_key_last($weights) ? $total : D::round(bcdiv(bcmul($total, $cumulative, 16), $denominator, $places + 8), $places);
            $shares[$key] = bcsub($target, $allocated, $places);
            $allocated = $target;
        }

        return $shares;
    }
}
