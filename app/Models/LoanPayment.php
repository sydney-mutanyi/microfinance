<?php

namespace App\Models;

use App\Models\Concerns\RecordsMoney;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanPayment extends Model
{
    use HasFactory, RecordsMoney;

    public const METHODS = [
        'mpesa' => 'M-Pesa',
        'cash' => 'Cash',
        'bank' => 'Bank transfer',
        'cheque' => 'Cheque',
    ];


    protected $fillable = [
        'loan_id', 'amount_paid', 'payment_date', 'remaining_balance', 'payment_method', 'payment_reference',
    ];

    /** How it was paid, e.g. "M-Pesa SFE4X1K2". Payments from before this was recorded have none. */
    public function getPaidByAttribute(): string
    {
        return trim((self::METHODS[$this->payment_method] ?? '') . ' ' . $this->payment_reference);
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}
