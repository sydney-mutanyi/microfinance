<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A requirement an admin let go on one loan. */
class LoanWaiver extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['loan_id', 'requirement', 'label', 'reason', 'created_by', 'created_by_name', 'withdrawn_at', 'withdrawn_by_name'];

    protected $casts = ['withdrawn_at' => 'datetime'];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}
