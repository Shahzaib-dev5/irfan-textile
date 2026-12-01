<?php

namespace App\Models;

class ProcessingRouteVersion extends InventoryRecord
{
    protected static function booted(): void
    {
        parent::booted();
        static::updating(function ($m) {
            if ($m->getOriginal('state') !== 'draft') {
                throw new \LogicException('Published routes are immutable; create another version.');
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function steps()
    {
        return $this->hasMany(ProcessingRouteStep::class)->orderBy('step_number');
    }

    /** @return array<int, ProcessingRouteStep> Previous stage keyed by the ID of the stage with an unlinked input. */
    public function unlinkedInputs(): array
    {
        $unlinked = [];
        $previous = null;
        foreach ($this->steps as $step) {
            if ($previous && ! $step->independent_input && $step->input_item_id !== $previous->output_item_id) {
                $unlinked[$step->id] = $previous;
            }
            $previous = $step;
        }

        return $unlinked;
    }
}
