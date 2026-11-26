<?php

namespace Tests\Unit;

use App\Models\Item;
use PHPUnit\Framework\TestCase;

class ItemPresentationTest extends TestCase
{
    public function test_processed_fabric_hash_sku_has_a_readable_display_code(): void
    {
        $item = (new Item)->setRawAttributes([
            'item_type' => 'processed_fabric',
            'sku' => 'PF-4DA0CB5A730A82759D96A97F40D177A9',
        ]);

        $this->assertSame('PF-4DA0CB5A', $item->displaySku());
        $this->assertSame('PF-4DA0CB5A730A82759D96A97F40D177A9', $item->sku);
    }

    public function test_normal_and_noncanonical_skus_are_not_shortened(): void
    {
        $regular = (new Item)->setRawAttributes(['item_type' => 'grey_fabric', 'sku' => 'GREY-KARANDI-01']);
        $customProcessed = (new Item)->setRawAttributes(['item_type' => 'processed_fabric', 'sku' => 'PF-KARANDI-BLUE']);

        $this->assertSame('GREY-KARANDI-01', $regular->displaySku());
        $this->assertSame('PF-KARANDI-BLUE', $customProcessed->displaySku());
    }
}
