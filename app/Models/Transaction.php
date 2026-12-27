<?php

namespace App\Models;

use App\Models\Concerns\RecordsMoney;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory, RecordsMoney;


    protected $fillable = [
        'client_id',
        'amount',
        'type',
        'description',
        'date',
        'category',
        'loan_id',
        'loan_payment_id',
    ];

    /** The kinds of income as stored in 'type', with the names shown to staff. */
    public const INCOME_TYPES = [
        'Fee' => 'Interest',
        'Registration Fee' => 'Registration',
        'LAF Payment' => 'LAF',
        'Insurance' => 'Insurance',
        'Penalty' => 'Penalty',
        'Application Fee' => 'Application Fee',
        'Assessment Fee' => 'Assessment Fee',
        'Chattel' => 'Chattel',
        'Deposit' => 'Deposit',
    ];

    /** Shown in the report even when there is none yet; the others only once they have been used. */
    public const MAIN_INCOME_TYPES = ['Fee', 'Registration Fee', 'LAF Payment', 'Insurance', 'Penalty', 'Application Fee'];

    public function getTypeLabelAttribute(): string
    {
        return self::INCOME_TYPES[$this->type] ?? $this->type;
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
