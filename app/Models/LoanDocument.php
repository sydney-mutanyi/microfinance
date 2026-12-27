<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanDocument extends Model
{
    use HasFactory;

    public const TYPES = [
        'National ID Copy', 'Payslip', 'Bank Statement', 'Business Certificate',
        'Title Deed', 'Logbook', 'Passport Photo', 'Other',
    ];

    protected $fillable = [
        'loan_id',
        'document_type',
        'file_path',
        'uploaded_by'
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
