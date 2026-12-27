<?php

namespace App\Models;

use App\Support\ReportPeriod;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    protected $table = 'loans';
    protected $guarded = [];

    /** How often a loan can be repaid. 'period' is the number of payments. */
    public const FREQUENCIES = [
        'weekly' => 'Weekly',
        'biweekly' => 'Every 2 weeks',
        'monthly' => 'Monthly',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    protected $fillable = [
        'client_id',
        'amount',
        'interest_rate',
        'start_date',
        'end_date',
        'status',
        'period',
        'repayment_frequency',
        'loan_balance',
        'laf_balance_due',
        'laf_on_rejection',
        'loan_type',
        'application_fee',
        'application_fee_paid',
        'insurance_amount',
        'insurance_paid_on',
        'created_by',
        'loan_product_id',
        'product_rules',
        'decided_by',
        'decided_by_name',
        'decided_at',
        'rejection_reason',
    ];

    protected $casts = [
        'product_rules' => 'array',
        'decided_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(LoanProduct::class, 'loan_product_id');
    }

    /** Whether this loan needs insurance that has not been paid. It cannot be approved until it is. */
    public function owesInsurance(): bool
    {
        return $this->insurance_amount > 0 && !$this->insurance_paid_on;
    }

    public function waivers()
    {
        return $this->hasMany(LoanWaiver::class);
    }

    /**
     * What this loan's product asks for and whether the application has it, as
     * [id, key, label, detail, met, waiver]. An unmet item with a waiver counts as met.
     * Loans made before products existed have no rules.
     */
    public function requirements(): array
    {
        $waivers = $this->waivers()->whereNull('withdrawn_at')->get()->keyBy('requirement');

        return array_map(function ($item) use ($waivers) {
            // Only documents can appear more than once
            $id = $item['key'] === 'documents' ? 'documents:' . $item['label'] : $item['key'];
            $waiver = $item['met'] ? null : $waivers->get($id);

            return ['id' => $id, 'waiver' => $waiver, 'met' => $item['met'] || $waiver] + $item;
        }, $this->productRequirements());
    }

    /** The requirements before waivers. */
    private function productRequirements(): array
    {
        $rules = $this->product_rules;
        if (!$rules) {
            return [];
        }

        $items = [];

        if ($needed = $rules['guarantors_required']) {
            $added = $this->guarantors()->count();
            $items[] = [
                'key' => 'guarantors',
                'label' => $needed . ' ' . str('guarantor')->plural($needed),
                'detail' => "{$added} added",
                'met' => $added >= $needed,
            ];
        }

        if ($rules['collateral_percentage']) {
            $needed = round($this->amount * $rules['collateral_percentage'] / 100, 2);
            $added = round((float) $this->collaterals()->sum('estimated_value'), 2);
            $items[] = [
                'key' => 'collateral',
                'label' => 'Collateral worth at least Ksh ' . LoanProduct::money($needed),
                'detail' => 'Ksh ' . LoanProduct::money($added) . ' added',
                'met' => $added >= $needed,
            ];
        }

        $uploaded = $this->loanDocuments()->pluck('document_type')->all();
        foreach ($rules['required_documents'] as $type) {
            $met = in_array($type, $uploaded, true);
            $items[] = ['key' => 'documents', 'label' => $type, 'detail' => $met ? 'Uploaded' : 'Not uploaded', 'met' => $met];
        }

        if ($rules['unpaid_loans_max'] !== null) {
            $unpaid = $this->client->unpaidLoansCount($this->id);
            $items[] = [
                'key' => 'unpaid_loans',
                'label' => LoanProduct::unpaidLoansLabel($rules['unpaid_loans_max']),
                'detail' => "{$unpaid} unpaid",
                'met' => $unpaid <= $rules['unpaid_loans_max'],
            ];
        }

        return $items;
    }

    /** One line naming what is missing, or null when every requirement is met. */
    public function missingRequirements(): ?string
    {
        $missing = array_filter($this->requirements(), fn ($item) => !$item['met']);

        return $missing ? implode('; ', array_map(fn ($item) => "{$item['label']} ({$item['detail']})", $missing)) : null;
    }

    /** Loan number as shown on every screen, e.g. IMR/0001. */
    public function getLoanNoAttribute(): string
    {
        return 'IMR/' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Match the loan number (IMR/0001, #1 or 1) or the client, so a plain number means the loan. */
    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->whereHas('client', fn ($client) => $client->search($term, prefixedOnly: true));

            if (preg_match('/^(?:IMR\/|#)?0*(\d+)$/i', trim($term), $match)) {
                $q->orWhere('id', $match[1]);
            }
        });
    }

    public function repaymentSchedules()
    {
        return $this->hasMany(RepaymentSchedule::class);
    }

    /**
     * The instalments with how much of each has been paid. Loans that are not
     * approved yet have no saved schedule, so theirs is a preview.
     */
    public function scheduleWithStatus(): array
    {
        return self::allocatePayments($this->instalmentRows(), (float) $this->payments()->sum('amount_paid'), $this->status === 'closed');
    }

    /** What should have been paid before a date, less what was paid. Takes the date as its one binding. */
    private const ARREARS_SQL = '(COALESCE((SELECT SUM(s.amount_due) FROM repayment_schedules s WHERE s.loan_id = loans.id AND s.due_date < ?), 0)'
        . ' - COALESCE((SELECT SUM(p.amount_paid) FROM loan_payments p WHERE p.loan_id = loans.id AND p.reversed_at IS NULL), 0))';

    /** Approved loans behind on their payments. A payment is late from the day after it is due. */
    public function scopeOverdue($query)
    {
        return $query->where('loans.status', 'approved')
            ->whereRaw(self::ARREARS_SQL . ' >= 0.01', [now(ReportPeriod::ZONE)->toDateString()]);
    }

    /** How many of the loans in a query are overdue, and by how much in all: [count, total]. */
    public static function overdueTotals($query): array
    {
        $row = $query->overdue()->toBase()
            ->selectRaw('COUNT(*) AS count, COALESCE(SUM(' . self::ARREARS_SQL . '), 0) AS total', [now(ReportPeriod::ZONE)->toDateString()])
            ->first();

        return [(int) $row->count, round((float) $row->total, 2)];
    }

    /**
     * The next unpaid instalment of an approved loan, as [due_date, overdue]; overdue is
     * the amount already late. Null when nothing is due. Load repaymentSchedules and payments first.
     */
    public function nextDue(): ?array
    {
        if ($this->status !== 'approved') {
            return null;
        }

        $rows = $this->repaymentSchedules->sortBy([['due_date', 'asc'], ['id', 'asc']])
            ->map(fn ($row) => ['due_date' => $row->due_date, 'amount_due' => (float) $row->amount_due])->values()->all();
        $unpaid = collect(self::allocatePayments($rows, (float) $this->payments->sum('amount_paid')))->where('status', '!=', 'Paid');
        if ($unpaid->isEmpty()) {
            return null;
        }

        $today = now(ReportPeriod::ZONE)->toDateString();

        return [
            'due_date' => $unpaid->first()['due_date'],
            'overdue' => round($unpaid->filter(fn ($row) => Carbon::parse($row['due_date'])->toDateString() < $today)
                ->sum(fn ($row) => $row['amount_due'] - $row['amount_paid']), 2),
        ];
    }

    private function instalmentRows(): array
    {
        $instalments = $this->repaymentSchedules()->orderBy('due_date')->orderBy('id')->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'due_date' => $row->due_date,
                'amount_due' => (float) $row->amount_due,
                'principal_due' => (float) $row->principal_due,
                'interest_due' => (float) $row->interest_due,
            ])
            ->all();

        if (!$instalments) {
            $instalments = array_map(fn ($row) => ['id' => null] + $row, $this->plannedInstalments());
        }

        return $instalments;
    }

    /**
     * Spread the money received over the instalments, oldest first. An instalment
     * is Paid only once it is covered in full; until then it is Partial or Pending.
     * A settled loan is Paid throughout, whatever cents rounding left over.
     */
    public static function allocatePayments(array $instalments, float $totalPaid, bool $settled = false): array
    {
        // Whole cents, so that float rounding cannot leave an instalment a fraction short
        $left = (int) round($totalPaid * 100);

        return array_map(function ($instalment) use (&$left, $settled) {
            $due = (int) round($instalment['amount_due'] * 100);
            $paid = $settled ? $due : min($left, $due);
            $left -= min($left, $paid);

            return $instalment + [
                'amount_paid' => $paid / 100,
                'status' => $paid >= $due ? 'Paid' : ($paid > 0 ? 'Partial' : 'Pending'),
            ];
        }, $instalments);
    }

    /** The date of payment number $number, counted from the start date. */
    public static function dueDate($startDate, string $frequency, int $number): Carbon
    {
        $start = Carbon::parse($startDate);

        return match ($frequency) {
            'weekly' => $start->addWeeks($number),
            'biweekly' => $start->addWeeks(2 * $number),
            'monthly' => $start->addMonthsNoOverflow($number),
        };
    }

    /**
     * Split a loan into equal payments, each part principal and part interest.
     * The last payment takes the cents left over from rounding, so the principal
     * adds up to the loan, the interest to the total interest, and both to the total.
     */
    public static function splitInstalments(float $amount, float $interestRate, int $count): array
    {
        // Whole cents throughout
        $principal = (int) round($amount * 100);
        $interest = (int) round($amount * $interestRate);
        $total = $principal + $interest;

        // Never so much that the earlier payments would exceed the total
        $each = fn (int $sum) => $count === 1 ? $sum : min((int) round($sum / $count), intdiv($sum, $count - 1));
        $eachTotal = $each($total);
        $eachInterest = min($each($interest), $eachTotal);
        if (($eachTotal - $eachInterest) * ($count - 1) > $principal) {
            // Tiny payments: round each part down on its own, so that neither runs out early
            $eachInterest = intdiv($interest, $count);
            $eachTotal = intdiv($principal, $count) + $eachInterest;
        }

        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $last = $i === $count;
            $due = $last ? $total - $eachTotal * ($count - 1) : $eachTotal;
            $interestDue = $last ? $interest - $eachInterest * ($count - 1) : $eachInterest;
            $rows[] = [
                'amount_due' => $due / 100,
                'principal_due' => ($due - $interestDue) / 100,
                'interest_due' => $interestDue / 100,
            ];
        }

        return $rows;
    }

    /** The schedule this loan's terms give, before it is saved at approval. */
    public function plannedInstalments(): array
    {
        $rows = self::splitInstalments((float) $this->amount, (float) $this->interest_rate, max(1, (int) $this->period));

        return array_map(fn ($row, $i) => [
            'due_date' => self::dueDate($this->start_date ?? now(), $this->repayment_frequency ?? 'monthly', $i + 1),
        ] + $row, $rows, array_keys($rows));
    }

    /** How much of the first $paid shillings is interest, following the schedule's own split. */
    public function interestInFirst(float $paid): float
    {
        // Once everything is paid all the interest is, whatever cents older schedules are out by
        if (round($paid, 2) >= round($this->amount * (1 + $this->interest_rate / 100), 2)) {
            return round($this->amount * $this->interest_rate / 100, 2);
        }

        $interest = 0;
        foreach (self::allocatePayments($this->instalmentRows(), $paid) as $row) {
            $interest += $row['amount_due'] > 0 ? round($row['interest_due'] * $row['amount_paid'] / $row['amount_due'], 2) : 0;
        }

        return round($interest, 2);
    }

    /** The interest part of one payment, given the balance it left. The rest of the payment is principal. */
    public function interestInPayment(float $amountPaid, float $remainingBalance): float
    {
        $paidAfter = round($this->amount * (1 + $this->interest_rate / 100), 2) - $remainingBalance;

        return round($this->interestInFirst($paidAfter) - $this->interestInFirst($paidAfter - $amountPaid), 2);
    }

    /** The loan's length in words, e.g. "12 weeks" or "12 weeks, paid every 2 weeks". */
    public function getTermAttribute(): string
    {
        $count = max(1, (int) $this->period);

        return match ($this->repayment_frequency) {
            'weekly' => $count . ' ' . str('week')->plural($count),
            'biweekly' => ($count * 2) . ' weeks, paid every 2 weeks',
            default => $count . ' ' . str('month')->plural($count),
        };
    }

    /** Store which instalments are fully paid, after a payment. */
    public function syncScheduleStatus(): void
    {
        foreach ($this->scheduleWithStatus() as $row) {
            if ($row['id']) {
                RepaymentSchedule::whereKey($row['id'])->update(['status' => $row['status'] === 'Paid' ? 'Paid' : 'Pending']);
            }
        }
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function calculateLoanBalance()
    {
        // Simple interest calculation
        $totalInterest = ($this->amount * $this->interest_rate ) / 100;

        // Update loan balance
        $this->loan_balance = $this->amount + $totalInterest;
        $this->save();
    }


    public function updateLoanBalance($paymentAmount)
{
    $this->loan_balance -= $paymentAmount;
    $this->save();

    // Update the loan status if necessary
    if ($this->loan_balance <= 0) {
        $this->status = 'closed';
        $this->save();
    }
}

    public function lafPayments()
    {
        return $this->hasMany(LafPayment::class);
    }

    /** LAF taken from the client's balance when this loan was applied for. */
    public function lafPaid(): float
    {
        return round((float) $this->lafPayments->sum('payment_amount'), 2);
    }

    /** What approving or rejecting a loan records about who did it. */
    public static function decidedNow(): array
    {
        return ['decided_by' => auth()->id(), 'decided_by_name' => auth()->user()->name, 'decided_at' => now()];
    }

    /** Payments that count; reversed ones are left out. */
    public function payments()
    {
        return $this->hasMany(LoanPayment::class)->counted();
    }

    public function guarantors()
{
    return $this->hasMany(Guarantor::class);
}


public function loanSecurities()
{
    return $this->hasMany(LoanSecurity::class);
}

public function collaterals()
{
    return $this->hasMany(Collateral::class);
}

public function loanDocuments()
{
    return $this->hasMany(LoanDocument::class);
}


}
