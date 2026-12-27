<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Collateral extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'security_type',
        'description',
        'estimated_value',
        'ownership_details'
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}
