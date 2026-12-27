<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One change to the rules a client gets under a loan product. Never edited or deleted, so the rows are the history. */
class ClientOverride extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['client_id', 'loan_product_id', 'rules', 'reason', 'expires_on', 'created_by', 'created_by_name'];

    protected $casts = [
        'rules' => 'array',
        'expires_on' => 'date',
    ];

    public function product()
    {
        return $this->belongsTo(LoanProduct::class, 'loan_product_id');
    }

    /** False once it has expired, or when it records a return to the product's rules. */
    public function inForce(): bool
    {
        return $this->rules && (!$this->expires_on || $this->expires_on->gte(today()));
    }

    /** The changed rules in words, e.g. ['Fee' => '5%']. */
    public function labels(): array
    {
        $product = new LoanProduct($this->rules);

        return collect(LoanProduct::RULE_GROUPS)
            ->filter(fn ($group) => array_key_exists($group['fields'][0], $this->rules))
            ->mapWithKeys(fn ($group, $key) => [$group['label'] => $product->ruleText($key)])
            ->all();
    }
}
