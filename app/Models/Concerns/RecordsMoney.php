<?php

namespace App\Models\Concerns;

/** Money received: remembers who recorded it, and can be reversed. Reversed rows are kept but do not count. */
trait RecordsMoney
{
    public static function bootRecordsMoney(): void
    {
        static::creating(function ($row) {
            $row->recorded_by ??= auth()->id();
            $row->recorded_by_name ??= auth()->user()?->name;
        });
    }

    public function initializeRecordsMoney(): void
    {
        $this->mergeCasts(['reversed_at' => 'datetime']);
    }

    /** Leaves out what was reversed. Use it for every total. */
    public function scopeCounted($query)
    {
        return $query->whereNull($this->qualifyColumn('reversed_at'));
    }

    public function markReversed(string $reason): void
    {
        $this->forceFill([
            'reversed_at' => now(),
            'reversed_by' => auth()->id(),
            'reversed_by_name' => auth()->user()?->name,
            'reversal_reason' => $reason,
        ])->save();
    }
}
