<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LafPayment extends Model
{
    use HasFactory;


    protected $fillable = [

        'loan_id',
        'payment_amount',
        'remaining_balance',
        'payment_date',
    ];



    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}
