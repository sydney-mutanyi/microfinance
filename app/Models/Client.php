<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'lname',
        'email',
        'phone',
        'address',
        'group_id',
        'laf_balance',
        'id_no',
        'pin_no','place_of_work','dob','place_of_work_contact',
        'county','town','village'
    ];

    /**
     * Rules shared by every form that registers a client.
     */
    public static function registrationRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:clients,phone',
            'email' => 'nullable|email|max:255|unique:clients,email',
            'id_no' => 'nullable|string|max:50',
            'pin_no' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'group_id' => 'nullable|exists:groups,id',
            'dob' => 'nullable|date|before:today',
            'place_of_work' => 'nullable|string|max:255',
            'place_of_work_contact' => 'nullable|string|max:255',
            'county' => 'nullable|string|max:255',
            'town' => 'nullable|string|max:255',
            'village' => 'nullable|string|max:255',
        ];
    }

    public static function registrationMessages(): array
    {
        return [
            'lname.required' => 'The last name field is required.',
            'phone.unique' => 'A client with this phone number is already registered.',
            'email.unique' => 'A client with this email address is already registered.',
        ];
    }

    /** Client number as shown on every screen, e.g. IMC/0001. */
    public function getClientNoAttribute(): string
    {
        return 'IMC/' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Match every word of the search against the name, phone or national ID,
     * or the whole search against the client number (IMC/0001, #1 or 1).
     * With $prefixedOnly, a client number needs its IMC/ prefix.
     */
    public function scopeSearch($query, string $term, bool $prefixedOnly = false)
    {
        return $query->where(function ($q) use ($term, $prefixedOnly) {
            $q->where(function ($words) use ($term) {
                foreach (preg_split('/\s+/', trim($term)) as $word) {
                    $words->where(fn ($field) => $field->where('name', 'like', "%{$word}%")
                        ->orWhere('lname', 'like', "%{$word}%")
                        ->orWhere('phone', 'like', "%{$word}%")
                        ->orWhere('id_no', 'like', "%{$word}%"));
                }
            });

            $number = $prefixedOnly ? '/^IMC\/0*(\d+)$/i' : '/^(?:IMC\/|#)?0*(\d+)$/i';
            if (preg_match($number, trim($term), $match)) {
                $q->orWhere('id', $match[1]);
            }
        });
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }
    public function deposits()
    {
        return $this->hasMany(Deposit::class);
    }
    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function overrides()
    {
        return $this->hasMany(ClientOverride::class);
    }

    /** The rules changed for this client under a product, if any are in force today. */
    public function overrideFor(LoanProduct $product): ?ClientOverride
    {
        $latest = $this->overrides()->where('loan_product_id', $product->id)->latest('id')->first();

        return $latest?->inForce() ? $latest : null;
    }

    /** Approved loans not yet paid off, leaving out the given loan. */
    public function unpaidLoansCount(?int $exceptLoanId = null): int
    {
        return $this->loans()->where('status', 'approved')
            ->when($exceptLoanId, fn ($query) => $query->whereKeyNot($exceptLoanId))
            ->count();
    }


//     public function updateLafBalance($amount)
// {
//     $this->increment('laf_balance', $amount); // Increment the balance by the paid amount
// }

      // Helper method to update LAF balance
      public function updateLafBalance($amount)
      {
          $this->laf_balance += $amount;
          $this->save();
      }

      // Deduct LAF
      public function deductLaf($amount)
      {
          if ($this->laf_balance >= $amount) {
              $this->laf_balance -= $amount;
              $this->save();
              return true;
          }
          return false;
      }
}
