<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Guarantor extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'name',
        'email',
        'phone_number',
        'phone',
        'id_number',
        'place_of_work',
        'occupation',
        'pin_no',
        'relationship_with_client',
        'relationship',
        'county',
        'town',
        'address',
        'employment_details',
        'business_details'
    ];

    public function loan()
{
    return $this->belongsTo(Loan::class);
}

}
