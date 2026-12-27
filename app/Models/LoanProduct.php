<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** A kind of loan and the rules an application for it must meet. */
class LoanProduct extends Model
{
    /** The keys are also stored as the loan's loan_type. */
    public const FEE_TYPES = [
        'standard' => 'LAF, taken from the client\'s LAF balance',
        'manual_fee' => 'Application fee, paid before approval',
    ];

    /** Largest amount the loans table can hold. */
    public const AMOUNT_LIMIT = 99999999.99;

    /** The rules copied onto each loan. */
    private const RULES = [
        'name', 'fee_type', 'fee_min', 'fee_max', 'insurance_percentage', 'interest_min', 'interest_max', 'amount_min', 'amount_max',
        'period_max', 'repayment_frequencies', 'guarantors_required', 'collateral_percentage', 'required_documents', 'unpaid_loans_max',
    ];

    /** The rules that can be changed for one client. Fields in a group are always set together. */
    public const RULE_GROUPS = [
        'fee' => ['label' => 'Fee', 'fields' => ['fee_min', 'fee_max']],
        'insurance' => ['label' => 'Insurance', 'fields' => ['insurance_percentage']],
        'amount' => ['label' => 'Amount', 'fields' => ['amount_min', 'amount_max']],
        'interest' => ['label' => 'Interest', 'fields' => ['interest_min', 'interest_max']],
        'period' => ['label' => 'Longest term', 'fields' => ['period_max']],
        'unpaid_loans' => ['label' => 'Other unpaid loans allowed', 'fields' => ['unpaid_loans_max']],
        'guarantors' => ['label' => 'Guarantors', 'fields' => ['guarantors_required']],
        'collateral' => ['label' => 'Collateral', 'fields' => ['collateral_percentage']],
        'documents' => ['label' => 'Documents', 'fields' => ['required_documents']],
    ];

    public const RULE_MESSAGES = [
        'fee_max.gte' => 'The highest fee cannot be below the lowest fee.',
        'interest_max.gte' => 'The highest interest rate cannot be below the lowest rate.',
        'amount_max.gte' => 'The highest amount cannot be below the lowest amount.',
    ];

    protected $fillable = [...self::RULES, 'description', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'fee_min' => 'float',
        'fee_max' => 'float',
        'insurance_percentage' => 'float',
        'interest_min' => 'float',
        'interest_max' => 'float',
        'amount_min' => 'float',
        'amount_max' => 'float',
        'period_max' => 'integer',
        'repayment_frequencies' => 'array',
        'guarantors_required' => 'integer',
        'collateral_percentage' => 'integer',
        'required_documents' => 'array',
        'unpaid_loans_max' => 'integer',
    ];

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function overrides()
    {
        return $this->hasMany(ClientOverride::class);
    }

    /** This product with a client's changes applied. A copy for reading: never save it. */
    public function withOverride(?ClientOverride $override): self
    {
        return $override ? (clone $this)->fill($override->rules) : $this;
    }

    /** Validation for the values of the rules themselves. */
    public static function ruleValidation(): array
    {
        return [
            'fee_min' => 'required|numeric|min:0|max:100',
            'fee_max' => 'required|numeric|gte:fee_min|max:100',
            'insurance_percentage' => 'required|numeric|min:0|max:100',
            'interest_min' => 'required|numeric|min:0|max:999.99',
            'interest_max' => 'nullable|numeric|gte:interest_min|max:999.99',
            'amount_min' => 'required|numeric|min:1|max:' . self::AMOUNT_LIMIT,
            'amount_max' => 'nullable|numeric|gte:amount_min|max:' . self::AMOUNT_LIMIT,
            'period_max' => 'nullable|integer|min:1|max:600',
            'guarantors_required' => 'required|integer|min:0|max:20',
            'collateral_percentage' => 'required|integer|min:0|max:1000',
            'required_documents' => 'nullable|array',
            'required_documents.*' => [Rule::in(LoanDocument::TYPES)],
            'unpaid_loans_max' => 'nullable|integer|min:0|max:50',
        ];
    }

    /** One group of rules in words. */
    public function ruleText(string $group): string
    {
        return match ($group) {
            'fee' => self::range($this->fee_min, $this->fee_max, '%'),
            'insurance' => $this->insurance_percentage ? "{$this->insurance_percentage}% of the loan" : 'None',
            'amount' => $this->amountLabel(),
            'interest' => $this->interestLabel(),
            'period' => $this->period_max ? $this->period_max . ' ' . str('month')->plural($this->period_max) : 'No limit',
            'unpaid_loans' => match ($this->unpaid_loans_max) { null => 'No limit', 0 => 'None', default => (string) $this->unpaid_loans_max },
            'guarantors' => $this->guarantors_required ? (string) $this->guarantors_required : 'None',
            'collateral' => $this->collateral_percentage ? "{$this->collateral_percentage}% of the loan" : 'None',
            'documents' => implode(', ', $this->required_documents) ?: 'None',
        };
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function hasFixedFee(): bool
    {
        return $this->fee_min === $this->fee_max;
    }

    /** Validation for the loan details entered under this product. */
    public function applicationRules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:' . $this->amount_min, 'max:' . ($this->amount_max ?? self::AMOUNT_LIMIT)],
            // The longest term is checked against the last payment's date, as payments need not be monthly
            'period' => ['required', 'integer', 'min:1', 'max:600'],
            // With a single choice there is nothing to ask
            'repayment_frequency' => [count($this->frequencies()) > 1 ? 'required' : 'nullable', Rule::in($this->frequencies())],
            'interest_rate' => ['required', 'numeric', 'min:' . $this->interest_min, 'max:' . ($this->interest_max ?? 999.99)],
            // A fixed fee is never taken from the form
            'application_fee_percentage' => $this->hasFixedFee()
                ? ['exclude']
                : ['required', 'numeric', 'min:' . $this->fee_min, 'max:' . $this->fee_max],
        ];
    }

    /** How often loans under this product may be repaid; keys of Loan::FREQUENCIES. */
    public function frequencies(): array
    {
        return $this->repayment_frequencies ?: ['monthly'];
    }

    public function frequencyLabel(): string
    {
        return implode(', ', array_map(fn ($key) => Loan::FREQUENCIES[$key], $this->frequencies()));
    }

    /** Whether a term is too long: its last payment falls after the longest term in months. */
    public function termIsTooLong(string $startDate, string $frequency, int $period): bool
    {
        return $this->period_max
            && Loan::dueDate($startDate, $frequency, $period)->gt(Loan::dueDate($startDate, 'monthly', $this->period_max));
    }

    public function rulesSnapshot(): array
    {
        return collect(self::RULES)->mapWithKeys(fn ($key) => [$key => $this->$key])->all();
    }

    public function feeLabel(): string
    {
        return self::range($this->fee_min, $this->fee_max, '%') . ($this->fee_type === 'standard' ? ' LAF' : ' application fee');
    }

    public function interestLabel(): string
    {
        return $this->interest_max === null ? "From {$this->interest_min}%" : self::range($this->interest_min, $this->interest_max, '%');
    }

    public function amountLabel(): string
    {
        $min = 'Ksh ' . self::money($this->amount_min);

        return $this->amount_max === null ? "From {$min}" : $min . ' to ' . self::money($this->amount_max);
    }

    /** What the client must bring, in words. */
    public function requirementLabels(): array
    {
        return array_values(array_filter([
            $this->insurance_percentage ? "Insurance of {$this->insurance_percentage}% of the loan, paid before approval" : null,
            $this->guarantors_required ? $this->guarantors_required . ' ' . str('guarantor')->plural($this->guarantors_required) : null,
            $this->collateral_percentage ? "Collateral worth {$this->collateral_percentage}% of the loan" : null,
            ...$this->required_documents,
            self::unpaidLoansLabel($this->unpaid_loans_max),
        ]));
    }

    public static function unpaidLoansLabel(?int $max): ?string
    {
        return match ($max) {
            null => null,
            0 => 'No other unpaid loans',
            default => "No more than {$max} other unpaid " . str('loan')->plural($max),
        };
    }

    public static function money(float $amount): string
    {
        return number_format($amount, floor($amount) === $amount ? 0 : 2);
    }

    private static function range(float $min, float $max, string $unit): string
    {
        return $min === $max ? $min . $unit : "{$min}{$unit} to {$max}{$unit}";
    }
}
