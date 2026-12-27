@extends('users.users.layout')

@section('content')
    <div class="page-wrapper">

        <!-- Loan Hero -->
        <div class="ui-hero">
            <div class="ui-hero-text">
                <h1>Loan {{ $loan->loan_no }} — {{ $loan->client->name ?? '' }} {{ $loan->client->lname ?? '' }}</h1>
                <p>{{ $loan->client->email ?? 'No email' }} &nbsp;·&nbsp; {{ $loan->client->phone ?? 'N/A' }}
                   &nbsp;·&nbsp;
                   <x-status :value="$loan->status" />
                </p>
            </div>
            <div class="ui-hero-actions">
                @if(auth()->user()->role === 'admin' && $loan->status === 'pending')
                <x-loan-decision :loan="$loan" decision="approve" />
                <x-loan-decision :loan="$loan" decision="reject" />
                @endif
                <x-continue-application :loan="$loan" />
                @if($loan->status === 'approved')
                <button class="ui-btn" data-bs-toggle="modal" data-bs-target="#addDepositModal">
                    <i class="fas fa-plus"></i> Add Payment
                </button>
                @endif
            </div>
        </div>


        <!-- Loan Summary Cards -->
        <div class="info-cards">
            <div class="info-card">
                <div class="info-card-label">Principal Amount</div>
                <div class="info-card-value">Ksh {{ number_format($loan->amount, 2) }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Total Payable</div>
                <div class="info-card-value">Ksh {{ number_format(($loan->interest_rate * $loan->amount) / 100 + $loan->amount, 2) }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Interest</div>
                <div class="info-card-value">{{ $loan->interest_rate }}% <span class="muted" style="font-size: 13px; font-weight: 400;">(Ksh {{ number_format(($loan->interest_rate * $loan->amount) / 100, 2) }})</span></div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Loan Balance</div>
                <div class="info-card-value danger">Ksh {{ number_format($loan->loan_balance, 2) }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Disbursement Date</div>
                <div class="info-card-value">{{ $loan->start_date ? \Carbon\Carbon::parse($loan->start_date)->format('M d, Y') : 'N/A' }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Period</div>
                <div class="info-card-value">{{ $loan->term }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Repayments</div>
                <div class="info-card-value">{{ \App\Models\Loan::FREQUENCIES[$loan->repayment_frequency] }}</div>
            </div>
            @if(in_array($loan->status, ['approved', 'closed', 'rejected']))
            <div class="info-card">
                <div class="info-card-label">{{ $loan->status === 'rejected' ? 'Rejected By' : 'Approved By' }}</div>
                <div class="info-card-value">{{ $loan->decided_by_name ?? 'Not recorded' }}</div>
                @if($loan->decided_at)<div class="muted small-text">{{ $loan->decided_at->timezone(\App\Support\ReportPeriod::ZONE)->format('M d, Y H:i') }}</div>@endif
                @if($loan->rejection_reason)<div class="small-text">{{ $loan->rejection_reason }}</div>@endif
            </div>
            @endif
            @if($loan->product_rules)
            <div class="info-card">
                <div class="info-card-label">Loan Product</div>
                <div class="info-card-value">{{ $loan->product_rules['name'] }}</div>
                @if($loan->product_rules['client_override_id'] ?? null)<div class="muted small-text">With rules changed for this client</div>@endif
            </div>
            @endif
            @if($loan->loan_type === 'standard' || !$loan->loan_type)
            <div class="info-card">
                <div class="info-card-label">LAF Amount</div>
                <div class="info-card-value">Ksh {{ number_format($loan->lafPaid() + $loan->laf_balance_due, 2) }}</div>
            </div>
            @if($loan->laf_on_rejection)
            <div class="info-card">
                <div class="info-card-label">LAF After Rejection</div>
                <div class="info-card-value">{{ $loan->laf_on_rejection === 'return' ? 'Returned to client' : 'Kept' }}</div>
            </div>
            @endif
            <div class="info-card">
                <div class="info-card-label">LAF Balance</div>
                <div class="info-card-value money">Ksh {{ number_format($loan->laf_balance_due ?? 0, 2) }}</div>
            </div>
            @else
            <div class="info-card">
                <div class="info-card-label">Application Fee</div>
                <div class="info-card-value">Ksh {{ number_format($loan->application_fee ?? 0, 2) }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Fee Paid?</div>
                <div class="info-card-value">
                    {{ $loan->application_fee_paid ? 'Yes ✓' : 'No' }}
                    @if(!$loan->application_fee_paid)
                    <form action="{{ route('loan.payFee', $loan->id) }}" method="POST" style="display:inline-block; margin-left:8px;">
                        @csrf
                        <button type="submit" class="ui-btn ui-btn-sm"><i class="fas fa-money-bill"></i> Pay Fee</button>
                    </form>
                    @endif
                </div>
            </div>
            @endif
            @if($loan->insurance_amount > 0)
            <div class="info-card">
                <div class="info-card-label">Insurance</div>
                <div class="info-card-value">
                    Ksh {{ number_format($loan->insurance_amount, 2) }}
                    @if($loan->insurance_paid_on)
                        <span class="ui-badge ok">Paid {{ \Carbon\Carbon::parse($loan->insurance_paid_on)->format('M d, Y') }}</span>
                    @else
                        <span class="ui-badge wait">Not paid</span>
                        @if(in_array($loan->status, ['draft', 'pending']))
                        <button type="button" class="ui-btn ui-btn-sm" data-bs-toggle="modal" data-bs-target="#payInsurance">Record Payment</button>
                        @endif
                    @endif
                </div>
            </div>
            @endif
        </div>

        @if(in_array($loan->status, ['draft', 'pending']) && ($requirements = $loan->requirements()))
        <div class="premium-card">
            <h2 class="section-title mb-3">Product Requirements</h2>
            <x-loan-checklist :items="$requirements" :loan="$loan" />
        </div>
        @endif
        <x-loan-waivers :loan="$loan" />

        <div class="ui-split">
        <!-- Loan Repayments -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    Loan Repayments
                </h2>
            </div>
            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Payment Date</th>
                            <th class="num">Loan</th>
                            <th class="num">Interest</th>
                            <th class="num">Paid (Ksh)</th>
                            <th class="num">Balance</th>
                            <th>Recorded</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loanRepayments as $x)
                            @if($x->reversed_at)
                            <tr>
                                <td class="muted"><s>{{ \Carbon\Carbon::parse($x->payment_date)->format('M d, Y') }}</s></td>
                                <td class="num muted">—</td>
                                <td class="num muted">—</td>
                                <td class="num muted"><s>{{ number_format($x->amount_paid, 2) }}</s></td>
                                <td class="num muted">—</td>
                                <td>
                                    <span class="ui-badge bad">Reversed</span>
                                    <small>{{ $x->paid_by }}{{ $x->paid_by ? ', ' : '' }}recorded by {{ $x->recorded_by_name ?? 'unknown' }}</small>
                                    <small>By {{ $x->reversed_by_name }}, {{ $x->reversed_at->timezone(\App\Support\ReportPeriod::ZONE)->format('M d, Y H:i') }}: {{ $x->reversal_reason }}</small>
                                </td>
                            </tr>
                            @continue
                            @endif
                            @php $interestPaid = $loan->interestInPayment($x->amount_paid, $x->remaining_balance); @endphp
                            <tr>
                                <td>{{ $x->payment_date ? \Carbon\Carbon::parse($x->payment_date)->format('M d, Y') : $x->payment_date }}</td>
                                <td class="num">{{ number_format($x->amount_paid - $interestPaid, 2) }}</td>
                                <td class="num">{{ number_format($interestPaid, 2) }}</td>
                                <td class="num strong pos">{{ number_format($x->amount_paid, 2) }}</td>
                                <td class="num strong">{{ number_format($x->remaining_balance, 2) }}</td>
                                <td>
                                    {{ $x->paid_by ?: '—' }}
                                    <small>By {{ $x->recorded_by_name ?? 'unknown' }}</small>
                                    @if(auth()->user()->role === 'admin')
                                    <button type="button" class="ui-btn ui-btn-sm ui-btn-quiet-danger" data-bs-toggle="modal" data-bs-target="#reversePayment{{ $x->id }}">Reverse</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    <i class="fas fa-inbox"></i>
                                    No repayment records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment Schedule -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    Payment Schedule
                </h2>
                <a class="ui-btn ui-btn-sm" href="{{ route('loan.schedule.download', $loan->id) }}">
                    <i class="fas fa-download"></i> Download
                </a>
            </div>
            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Due Date</th>
                            <th class="num">Loan</th>
                            <th class="num">Interest</th>
                            <th class="num">Due (Ksh)</th>
                            <th class="num">Paid</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($paymentSchedule as $payment)
                            <tr>
                                <td>{{ $payment['due_date']->format('M d, Y') }}</td>
                                <td class="num">{{ number_format($payment['principal_due'], 2) }}</td>
                                <td class="num">{{ number_format($payment['interest_due'], 2) }}</td>
                                <td class="num strong">{{ number_format($payment['amount_due'], 2) }}</td>
                                <td class="num">{{ number_format($payment['amount_paid'], 2) }}</td>
                                <td>
                                    <x-status :value="$payment['status']" />
                                </td>
                            </tr>
                        @endforeach
                        <tr class="totals-row">
                            <td>Total</td>
                            @foreach (['principal_due', 'interest_due', 'amount_due', 'amount_paid'] as $column)
                                <td class="num">{{ number_format(array_sum(array_column($paymentSchedule, $column)), 2) }}</td>
                            @endforeach
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        </div>

        <!-- Loan Guarantors -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    Loan Guarantors
                </h2>
                <button class="ui-btn ui-btn-sm" data-bs-toggle="modal" data-bs-target="#addGuarantor">
                    <i class="fas fa-plus"></i> Add Guarantor
                </button>
            </div>
            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>ID Number</th>
                            <th>Relationship</th>
                            <th>Address</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($loanguarantors as $x)
                            <tr>
                                <td class="strong">{{ $x->name }}</td>
                                <td>{{ $x->phone ?? $x->phone_number }}</td>
                                <td>{{ $x->id_number }}</td>
                                <td>{{ $x->relationship ?? $x->relationship_with_client }}</td>
                                <td>{{ $x->address ?? $x->town }}</td>
                                <td>
                                    <small class="text-muted d-block"><b>Emp:</b> {{ $x->employment_details ?? $x->occupation }}</small>
                                    <small class="text-muted d-block"><b>Biz:</b> {{ $x->business_details }}</small>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    <i class="fas fa-user-friends"></i>
                                    No guarantors added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ui-split">
        <!-- Security / Collateral -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    Security / Collateral
                </h2>
                @if($loan->status == 'pending')
                <button class="ui-btn ui-btn-sm" data-bs-toggle="modal" data-bs-target="#addCollateral">
                    <i class="fas fa-plus"></i> Add Collateral
                </button>
                @endif
            </div>
            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Security Type</th>
                            <th>Description</th>
                            <th class="num">Estimated Value</th>
                            <th>Ownership Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($collaterals as $c)
                            <tr>
                                <td class="strong">{{ $c->security_type }}</td>
                                <td>{{ $c->description }}</td>
                                <td class="num">Ksh {{ number_format($c->estimated_value, 2) }}</td>
                                <td>{{ $c->ownership_details }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">
                                    <i class="fas fa-box-open"></i>
                                    No collateral added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Loan Documents -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    Required Documents
                </h2>
                @if($loan->status == 'pending')
                <button class="ui-btn ui-btn-sm" data-bs-toggle="modal" data-bs-target="#uploadDocument">
                    <i class="fas fa-upload"></i> Upload Document
                </button>
                @endif
            </div>
            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Document Type</th>
                            <th>Uploaded On</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($loanDocuments as $doc)
                            <tr>
                                <td class="strong">{{ $doc->document_type }}</td>
                                <td>{{ $doc->created_at->format('M d, Y') }}</td>
                                <td>
                                    <a href="{{ route('document.show', $doc->id) }}" target="_blank" class="ui-btn ui-btn-sm"><i class="fas fa-eye"></i> View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty">
                                    <i class="fas fa-file-upload"></i>
                                    No documents uploaded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        </div>

    </div>



    @if($loan->status === 'approved')
    <x-modal id="addDepositModal" title="Loan Payment" :subtitle="$loan->loan_no.' for '.$loan->client->name.' '.$loan->client->lname" :action="route('loan.pay', $loan->id)" submit="Record Payment">
        <x-field name="amount_paid" label="Amount paid (Ksh)" type="number" step="0.01" min="0.01" :hint="'Loan balance: Ksh '.number_format($loan->loan_balance, 2)" required />
        <x-field name="payment_date" label="Payment date" type="date" required />
        <x-payment-method id="loanPayment" />
    </x-modal>
    @endif

    @if(auth()->user()->role === 'admin')
    @foreach($loanRepayments->whereNull('reversed_at') as $x)
    <x-reverse-modal :id="'reversePayment'.$x->id" :action="route('loan-payments.reverse', $x)"
        :subtitle="'Ksh '.number_format($x->amount_paid, 2).' paid on '.\App\Support\ReportPeriod::day($x->payment_date).', '.$loan->loan_no">
        Ksh {{ number_format($x->amount_paid, 2) }} goes back on the loan balance{{ $loan->status === 'closed' ? ' and the loan opens again' : '' }}.
    </x-reverse-modal>
    @endforeach
    @endif

    @if($loan->owesInsurance() && in_array($loan->status, ['draft', 'pending']))
    <x-modal id="payInsurance" title="Record Insurance Payment" :subtitle="$loan->loan_no.' for '.$loan->client->name.' '.$loan->client->lname" :action="route('loan.payInsurance', $loan->id)" submit="Record Payment">
        <p class="wide mb-0">Insurance to pay: <strong>Ksh {{ number_format($loan->insurance_amount, 2) }}</strong>. Record it only once the money is received.</p>
        <x-field name="insurance_date" label="Payment date" type="date" :value="now('Africa/Nairobi')->toDateString()" required />
    </x-modal>
    @endif

    <x-modal id="addGuarantor" title="Add Guarantor" subtitle="Fields marked * are required." size="modal-lg" :action="route('guarantor.store')" submit="Save Guarantor">
        <input type="hidden" name="loanId" value="{{ $loan->id }}">
        <x-field name="name" label="Full name" required />
        <x-field name="phone" label="Phone number" type="tel" required />
        <x-field name="id_number" label="National ID number" required />
        <x-field name="relationship" label="Relationship with client" placeholder="e.g. Brother, colleague" required />
        <x-field name="address" label="Residential address" required />
        <x-field name="employment_details" label="Employment details" />
        <x-field name="business_details" label="Business details" type="textarea" rows="2" wide />
    </x-modal>

    @if($loan->status == 'pending')
    <x-modal id="addCollateral" title="Add Collateral" subtitle="Fields marked * are required." size="modal-lg" :action="route('collateral.store', $loan->id)" submit="Save Collateral">
        <x-field name="security_type" label="Security type" type="select" required>
            <option value="">Select type</option>
            @foreach (['Logbook', 'Title Deed', 'Household Items', 'Electronics', 'Business Assets', 'Other'] as $type)
                <option value="{{ $type }}" @selected(old('security_type') === $type)>{{ $type }}</option>
            @endforeach
        </x-field>
        <x-field name="estimated_value" label="Estimated value (Ksh)" type="number" step="0.01" required />
        <x-field name="description" label="Description" type="textarea" rows="2" wide required />
        <x-field name="ownership_details" label="Ownership details" type="textarea" rows="2" wide />
    </x-modal>

    <x-modal id="uploadDocument" title="Upload Document" :action="route('document.upload', $loan->id)" submit="Upload" enctype="multipart/form-data">
        <x-field name="document_type" label="Document type" type="select" wide required>
            @foreach (\App\Models\LoanDocument::TYPES as $type)
                <option value="{{ $type }}" @selected(old('document_type') === $type)>{{ $type }}</option>
            @endforeach
        </x-field>
        <x-field name="document_file" label="File" type="file" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG, up to 5 MB" wide required />
    </x-modal>
    @endif
@endsection
