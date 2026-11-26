<?php

namespace App\Modules\Processing\Services;

use App\Models\Item;
use App\Models\Unit;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Inventory\Services\InventoryGuard as Guard;
use Illuminate\Support\Facades\DB;

class FabricMeasurement
{
    public const COMPONENTS = ['front' => 'Front', 'back' => 'Back', 'dupatta' => 'Dupatta', 'bazu' => 'Bazu'];

    public function pieces(Item $source, int $actor): Item
    {
        return $this->convertedItem($source, $actor, 'PCS', 'CUT-PCS-', 'cut pieces');
    }

    public function suitBundles(Item $source, int $actor): Item
    {
        return $this->convertedItem($source, $actor, 'SET', 'SUIT-SET-', 'complete suit component sets');
    }

    public function component(Item $source, int $actor, string $component): Item
    {
        if (! isset(self::COMPONENTS[$component])) {
            Guard::fail('Choose a supported suit component.');
        }

        return $this->convertedItem($source, $actor, 'PCS', 'FR-'.strtoupper($component).'-', self::COMPONENTS[$component], $component);
    }

    private function convertedItem(Item $source, int $actor, string $unitCode, string $prefix, string $label, ?string $component = null): Item
    {
        if (! $source->isFabric() || $source->baseUnit->code !== 'M') {
            Guard::fail('Only meter-based fabric can be converted to counted fabric.');
        }
        $unit = Unit::where('code', $unitCode)->where('is_active', true)->firstOrFail();
        $table = $component === null ? 'fabric_measurement_items' : 'fabric_return_component_items';
        $identity = ['source_item_id' => $source->id] + ($component === null ? ['unit_id' => $unit->id] : ['component_code' => $component]);
        $existing = DB::table($table)->where($identity)->first();
        if ($existing) {
            $item = Item::findOrFail($existing->output_item_id);
            if (! $item->is_active || ! $item->is_stocked || $item->item_type !== 'processed_fabric' || $item->base_unit_id !== $unit->id || $item->track_rolls) {
                Guard::fail('The converted piece identity is inactive or incompatible.');
            }

            return $item;
        }
        $item = $source->replicate();
        $item->sku = $prefix.$source->id;
        $item->name = mb_substr($component === null ? $source->name.' / '.$label : $label.' / '.$source->name, 0, 200);
        $item->base_unit_id = $unit->id;
        $item->textile_definition_id = null;
        $item->track_rolls = false;
        $item->item_type = 'processed_fabric';
        $item->save();
        if ($source->fabricSpecification) {
            $spec = $source->fabricSpecification->replicate();
            $spec->item_id = $item->id;
            $spec->save();
        }
        DB::table($table)->insert($identity + ['output_item_id' => $item->id]);
        $action = match (true) {
            $component !== null => 'suit_component_identity_created',
            $unitCode === 'PCS' => 'cut_piece_identity_created',
            default => 'suit_bundle_identity_created',
        };
        app(AuditLogger::class)->record('items', $item->id, $action, null, $identity + ['unit_id' => $unit->id], $actor);

        return $item->fresh();
    }

    public function isConvertedOutput(Item $source, Item $output): bool
    {
        $identity = ['source_item_id' => $source->id, 'output_item_id' => $output->id];

        return $source->baseUnit->code === 'M' && in_array($output->baseUnit->code, ['PCS', 'SET'], true)
            && (DB::table('fabric_measurement_items')->where($identity)->exists()
                || ($output->baseUnit->code === 'PCS' && DB::table('fabric_return_component_items')->where($identity)->exists()));
    }
}
