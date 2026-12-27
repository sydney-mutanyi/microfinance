<?php

namespace App\Http\Controllers;

use App\Support\ReportPeriod;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Guarantor;
use App\Models\Loan;
use App\Models\LoanDocument;
use App\Models\LoanPayment;
use App\Models\LoanProduct;
use App\Models\LafPayment;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;



class LoanController extends Controller
{
    /**
     * Officers may only work with loans they created; admins with any loan.
     */
    private function authorizeLoan(Loan $loan): Loan
    {
        $user = auth()->user();
        abort_unless($user->role === 'admin' || (int) $loan->created_by === (int) $user->id, 403, 'You do not have access to this loan.');

        return $loan;
    }

    public function showLoans($id)
    {

        $client = Client::with(['loans' => function ($query) {
            $query->orderBy('created_at', 'desc');
            if (auth()->user()->role !== 'admin') {
                $query->where('created_by', auth()->id());
            }
        }])->findOrFail($id);
        return view('users.loans.index', compact('client'));
    }

    public function create($clientId)
    {
        $client = Client::findOrFail($clientId);
        $products = LoanProduct::active()->orderBy('id')->get()
            ->map(fn ($product) => $product->withOverride($client->overrideFor($product)));

        return view('users.loans.create', compact('client', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate(
            [
                'client_id' => 'required|integer|exists:clients,id',
                'loan_product_id' => ['required', 'integer', Rule::exists('loan_products', 'id')->where('is_active', 1)],
            ],
            [
                'loan_product_id.required' => 'Choose a loan product.',
                'loan_product_id.exists' => 'That loan product is not available. Choose another one.',
            ]
        );
        $client = Client::findOrFail($request->input('client_id'));
        $product = LoanProduct::findOrFail($request->input('loan_product_id'));

        // The rules are the product's, with any changes made for this client
        $override = $client->overrideFor($product);
        $product = $product->withOverride($override);

        $validated = $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
        ] + $product->applicationRules());

        $frequency = $validated['repayment_frequency'] ?? $product->frequencies()[0];
        if ($product->termIsTooLong($validated['start_date'], $frequency, (int) $validated['period'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'period' => "The loan term is too long. {$product->name} allows up to {$product->ruleText('period')}.",
            ]);
        }

        $loanType = $product->fee_type;
        $loanAmount = $validated['amount'];

        // Checked before any fee is taken, and again at submission and approval
        if ($product->unpaid_loans_max !== null && $client->unpaidLoansCount() > $product->unpaid_loans_max) {
            return redirect()->back()->withInput()->with('error', "This client has unpaid loans. {$product->name} allows: "
                . lcfirst(LoanProduct::unpaidLoansLabel($product->unpaid_loans_max)) . '.');
        }

        $feePercentage = $validated['application_fee_percentage'] ?? $product->fee_min;
        $fee = round($loanAmount * $feePercentage / 100, 2);
        $lafAmount = $loanType === 'standard' ? $fee : 0;
        $applicationFee = $loanType === 'standard' ? null : $fee;
        $applicationFeePaid = $applicationFee === 0.0; // nothing to pay

        // Start a transaction to handle the loan and LAF payment
        DB::beginTransaction();
        try {
            // Deduct the LAF inside the transaction so it is returned if anything below fails
            if ($loanType === 'standard') {
                $client = Client::lockForUpdate()->findOrFail($client->id);
                if (!$client->deductLaf($lafAmount)) {
                    DB::rollBack();
                    return redirect()->back()->withInput()->with('error', 'Insufficient LAF balance to process the loan.');
                }
            }

            // Create the loan
            $loan = Loan::create([
                'client_id' => $client->id,
                'amount' => $loanAmount,
                'interest_rate' => $validated['interest_rate'],
                'period' => $validated['period'],
                'repayment_frequency' => $frequency,
                'start_date' => $validated['start_date'],
                // The last instalment's date, never taken from the form
                'end_date' => Loan::dueDate($validated['start_date'], $frequency, (int) $validated['period']),
                'status' => 'draft',
                'laf_balance_due' => 0,
                'loan_type' => $loanType,
                'application_fee' => $applicationFee,
                'application_fee_paid' => $applicationFeePaid,
                'insurance_amount' => round($loanAmount * $product->insurance_percentage / 100, 2),
                'created_by' => auth()->id(),
                'loan_product_id' => $product->id,
                'product_rules' => $product->rulesSnapshot() + ['client_override_id' => $override?->id],
            ]);

            // Calculate the loan balance (assuming this method exists)
            $loan->calculateLoanBalance();

            if ($lafAmount > 0) {
                // Track the LAF payment
                LafPayment::create([
                    'loan_id' => $loan->id,
                    'payment_amount' => $lafAmount,
                    'payment_type' => 'LAF',
                    'payment_date' => now(),
                    'remaining_balance' => $client->laf_balance, // deductLaf already updated the balance
                ]);
            }

            // Auto-create user if they don't exist
            $temporaryPassword = Str::password(10, symbols: false);
            $user = User::firstOrCreate(
                ['phone' => $client->phone],
                [
                    'name' => $client->name . ' ' . $client->lname,
                    // An email already used by another login is left out; the client signs in by phone
                    'email' => User::where('email', $client->email)->exists() ? null : $client->email,
                    'password' => Hash::make($temporaryPassword),
                    'role' => 'user'
                ]
            );

            // Commit the transaction
            DB::commit();

            $message = 'Loan details saved. Proceed to add requirements.';
            if ($user->wasRecentlyCreated) {
                $message .= " Client portal login: {$user->phone} / temporary password: {$temporaryPassword} (shown only once, give it to the client).";
            }

            return redirect()->route('loan.application.requirements', $loan->id)->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Transaction failed: {$e->getMessage()} - Stack Trace: {$e->getTraceAsString()}");
            return redirect()->back()->withInput()->with('error', 'Failed to process loan. Please try again.');
        }
    }

    public function applicationRequirements($loanId)
    {
        $loan = $this->authorizeLoan(Loan::findOrFail($loanId));
        $client = Client::findOrFail($loan->client_id);
        $loanguarantors = Guarantor::where('loan_id', $loanId)->orderBy('id', 'DESC')->get();
        $collaterals = \App\Models\Collateral::where('loan_id', $loanId)->orderBy('id', 'DESC')->get();
        $loanDocuments = \App\Models\LoanDocument::where('loan_id', $loanId)->orderBy('id', 'DESC')->get();

        return view('users.loans.requirements', compact('loan', 'client', 'loanguarantors', 'collaterals', 'loanDocuments'));
    }

    public function submitApplication($loanId)
    {
        $loan = $this->authorizeLoan(Loan::findOrFail($loanId));
        if ($loan->status === 'draft') {
            if ($missing = $loan->missingRequirements()) {
                return redirect()->back()->with('error', "This application cannot be submitted yet. Still needed: {$missing}.");
            }

            $loan->update(['status' => 'pending']);
            return redirect()->route('client.viewLoan', $loan->id)->with('success', 'Application submitted successfully for admin review!');
        }
        return redirect()->back()->with('error', 'Loan is not in draft status.');
    }



    public function store2(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'client_id' => 'required|integer|exists:clients,id',
            'amount' => 'required|numeric',
            'period' => 'required|string',
            'interest_rate' => 'required|numeric',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
        ]);

        // Calculate LAF (Loan Administrative Fee)
        $loanAmount = $request->input('amount');
        $lafPercentage = 0.10;  // Or use a config value
        $lafAmount = $loanAmount * $lafPercentage;

        // Retrieve the client
        try {
            $client = Client::findOrFail($request->input('client_id'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Client not found.');
        }

        // Check if the client has enough LAF balance
        if (!$client->deductLaf($lafAmount)) {
            return redirect()->back()->with('error', 'Insufficient LAF balance to process the loan.');
        }

        // Start a transaction to handle the loan and LAF payment
        DB::beginTransaction();
        try {
            // Create the loan
            $loan = Loan::create([
                'client_id' => $client->id,
                'amount' => $loanAmount,

                'interest_rate' => $request->input('interest_rate'),

                'period' => $request->input('period'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),

                'status' => 'pending',
                'laf_balance_due' => 0,
            ]);

            // Calculate the loan balance (assuming this method exists)
            $loan->calculateLoanBalance();

            // Track the LAF payment
            LafPayment::create([
                'loan_id' => $loan->id,  // Use the loan's ID here
                'payment_amount' => $lafAmount,
                'payment_type' => 'LAF',
                'payment_date' => now(),  // This would be the date when the LAF payment occurred
                'remaining_balance' => $client->laf_balance - $lafAmount,  // Remaining LAF balance
            ]);

            // Commit the transaction
            DB::commit();

            // Return success message
            return redirect()->back()->with('success', 'Loan created successfully.');
        } catch (\Exception $e) {
            // Rollback transaction if something goes wrong
            DB::rollBack();

            // Log the error for audit purposes
            Log::error("Error processing loan: {$e->getMessage()}");

            return redirect()->back()->with('error', 'Failed to process loan. Try again.');
        }
    }

    public function store1(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'client_id' => 'required|integer|exists:clients,id',
            'amount' => 'required|numeric',
            'period' => 'required|string',
            'interest_rate' => 'required|numeric',
        ]);

        // Calculate LAF (Loan Administrative Fee)
        $loanAmount = $request->input('amount');
        $lafPercentage = 0.10;
        $lafAmount = $loanAmount * $lafPercentage;

        // Retrieve the client
        $client = Client::findOrFail($request->input('client_id'));

        // Check if the client has enough LAF balance
        if (!$client->deductLaf($lafAmount)) {
            return redirect()->back()->with('error', 'Insufficient LAF balance to process the loan.');
        }

        // Create a new Loan instance and fill it with validated data
        $loan = new Loan([
            'client_id' => $client->id,
            'amount' => $loanAmount,
            'period' => $request->input('period'),
            'interest_rate' => $request->input('interest_rate'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'status' => 'pending',
            'laf_balance_due' => $lafAmount
        ]);

        $loan->save();
        $loan->calculateLoanBalance();

        return redirect()->back()->with('success', 'Loan created successfully.');
    }

    public function store_old(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'client_id' => 'required|integer|exists:clients,id',
            'amount' => 'required|numeric',
            'period' => 'required|string', // or any other appropriate validation rule
            'interest_rate' => 'required|numeric',
            // Add other fields and validation rules as needed
        ]);

        $loanAmount = $request->input('amount');
        $lafPercentage = 0.10;
        $lafAmount = $loanAmount * $lafPercentage;

        // Create a new Loan instance and fill it with validated data
        $loan = new Loan([
            'client_id' => $request->input('client_id'),
            'amount' => $request->input('amount'),
            'period' => $request->input('period'),
            'interest_rate' => $request->input('interest_rate'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'status' => 'pending',
            'laf_balance_due' => $lafAmount

        ]);



        $loan->save();

        $loan->calculateLoanBalance();

        return redirect()->back()->with('success', 'Loan created successfully.');
    }
    /** Every loan, with totals. Officers see, and are given totals of, only the loans they created. */
    public function index(Request $request)
    {
        $statuses = ['draft', 'pending', 'approved', 'closed', 'rejected'];
        $filters = [
            'search' => $request->input('search'),
            'status' => in_array($request->input('status'), [...$statuses, 'overdue'], true) ? $request->input('status') : null,
            'start_date' => ReportPeriod::date($request->input('start_date')),
            'end_date' => ReportPeriod::date($request->input('end_date')),
        ];

        // Dates are the local day the loan was applied for; the database keeps UTC
        $query = Loan::query()
            ->when(auth()->user()->role !== 'admin', fn ($q) => $q->where('created_by', auth()->id()))
            ->when($request->filled('search'), fn ($q) => $q->search($request->search))
            ->when($filters['start_date'], fn ($q, $date) => $q->where('loans.created_at', '>=', Carbon::parse($date, ReportPeriod::ZONE)->utc()))
            ->when($filters['end_date'], fn ($q, $date) => $q->where('loans.created_at', '<', Carbon::parse($date, ReportPeriod::ZONE)->addDay()->utc()));

        // Totals for the same search and dates, whichever status is chosen
        $found = (clone $query)->toBase()->selectRaw('status, COUNT(*) AS count, SUM(amount) AS amount, SUM(loan_balance) AS balance')
            ->groupBy('status')->get()->keyBy('status');
        $counts = array_map(fn ($status) => (int) ($found[$status]->count ?? 0), array_combine($statuses, $statuses));
        $stats = [
            'lent' => $found->only(['approved', 'closed'])->sum('amount'),
            'repaid' => (float) LoanPayment::counted()->whereIn('loan_id', (clone $query)->select('loans.id'))->sum('amount_paid'),
            'balance' => (float) ($found['approved']->balance ?? 0),
        ];
        [$stats['overdue_count'], $stats['overdue']] = Loan::overdueTotals(clone $query);

        $loans = $query
            ->when($filters['status'] === 'overdue', fn ($q) => $q->overdue())
            ->when(in_array($filters['status'], $statuses, true), fn ($q) => $q->where('loans.status', $filters['status']))
            ->with(['client', 'repaymentSchedules', 'payments'])
            ->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('users.loans.all_loans', compact('loans', 'filters', 'counts', 'stats'));
    }
    public function pending(Request $request)
    {
        $query = Loan::with(['client', 'lafPayments'])->where('status', 'pending');

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $loans = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();
        return view('users.loans.pending', compact('loans'));
    }

    public function rejectLoan(Request $request, $loanId)
    {
        $loan = Loan::findOrFail($loanId);
        $laf = $loan->lafPaid();

        // The admin decides each time whether LAF already paid goes back to the client
        $validated = $request->validate(
            [
                'laf_action' => [$laf > 0 ? 'required' : 'nullable', 'in:return,keep'],
                'rejection_reason' => 'required|string|max:500',
            ],
            ['laf_action.required' => 'Choose whether to return or keep the LAF.'],
            ['rejection_reason' => 'reason']
        );
        $lafAction = $laf > 0 ? $request->input('laf_action') : null;

        $rejected = DB::transaction(function () use ($loan, $laf, $lafAction, $validated) {
            // Conditional update: only a loan that is still pending can be rejected,
            // so the LAF can never be returned twice
            $rejected = Loan::whereKey($loan->id)->where('status', 'pending')
                ->update(['status' => 'rejected', 'laf_on_rejection' => $lafAction, 'rejection_reason' => $validated['rejection_reason']] + Loan::decidedNow());

            if ($rejected && $lafAction === 'return') {
                Client::whereKey($loan->client_id)->increment('laf_balance', $laf);
            }

            return $rejected;
        });

        if (!$rejected) {
            return redirect()->back()->with('error', 'Only pending loans can be rejected.');
        }

        $message = 'Loan rejected successfully.';
        if ($lafAction) {
            $message .= ' LAF of Ksh ' . number_format($laf, 2)
                . ($lafAction === 'return' ? " was returned to the client's LAF balance." : ' was kept.');
        }

        return redirect()->back()->with('success', $message);
    }


    public function viewLoan($id)
    {
        $loan = $this->authorizeLoan(Loan::findOrFail($id));
        $loanRepayments = LoanPayment::where('loan_id', $id)
            ->orderBy('id', 'DESC')
            ->get();

        $loanguarantors = Guarantor::where('loan_id', $id)
            ->orderBy('id', 'DESC')
            ->get();

        $collaterals = \App\Models\Collateral::where('loan_id', $id)->orderBy('id', 'DESC')->get();
        $loanDocuments = \App\Models\LoanDocument::where('loan_id', $id)->orderBy('id', 'DESC')->get();

        $paymentSchedule = $loan->scheduleWithStatus();

        return view('users.loans.view', compact('loan', 'loanRepayments', 'paymentSchedule', 'loanguarantors', 'collaterals', 'loanDocuments'));
    }



    public function downloadSchedule($id)
    {
        $loan = $this->authorizeLoan(Loan::findOrFail($id));

        return response()->streamDownload(function () use ($loan) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Instalment', 'Due Date', 'Loan (Ksh)', 'Interest (Ksh)', 'Amount Due (Ksh)', 'Paid (Ksh)', 'Status']);
            foreach ($loan->scheduleWithStatus() as $i => $row) {
                fputcsv($out, [
                    $i + 1,
                    $row['due_date']->format('Y-m-d'),
                    number_format($row['principal_due'], 2, '.', ''),
                    number_format($row['interest_due'], 2, '.', ''),
                    number_format($row['amount_due'], 2, '.', ''),
                    number_format($row['amount_paid'], 2, '.', ''),
                    $row['status'],
                ]);
            }
            fclose($out);
        }, 'repayment-schedule-' . str_replace('/', '-', $loan->loan_no) . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function payLoan(Request $request, $loanId)
    {
        $validatedData = $request->validate([
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => ['required', Rule::in(array_keys(LoanPayment::METHODS))],
            'payment_reference' => 'nullable|required_unless:payment_method,cash|string|max:100',
        ], [
            'payment_reference.required_unless' => 'Enter the M-Pesa code, bank or cheque number.',
        ]);
        $reference = isset($validatedData['payment_reference']) ? Str::upper(trim($validatedData['payment_reference'])) : null;

        return DB::transaction(function () use ($validatedData, $loanId, $reference) {
            // Lock the loan so two payments cannot be applied to the same balance
            // Any officer may take a payment; viewing the loan stays with the officer who created it
            $loan = Loan::lockForUpdate()->findOrFail($loanId);
            $amountPaid = round((float) $validatedData['amount_paid'], 2);
            $balance = round((float) $loan->loan_balance, 2);

            if ($loan->status !== 'approved') {
                return redirect()->back()->with('error', 'Payments can only be made on approved loans.');
            }
            if ($amountPaid > $balance) {
                return redirect()->back()->with('error', 'The payment is more than the remaining balance of ' . number_format($balance, 2) . '.');
            }

            if ($reference && $loan->payments()->where('payment_reference', $reference)->exists()) {
                return redirect()->back()->with('error', "A payment with reference {$reference} is already recorded on this loan.");
            }

            $remainingBalance = round($balance - $amountPaid, 2);

            // Each payment covers principal and interest as split in the schedule
            $interestPaid = $loan->interestInPayment($amountPaid, $remainingBalance);

            $payment = LoanPayment::create([
                'loan_id' => $loan->id,
                'amount_paid' => $amountPaid,
                'payment_date' => $validatedData['payment_date'],
                'remaining_balance' => $remainingBalance,
                'payment_method' => $validatedData['payment_method'],
                'payment_reference' => $reference,
            ]);

            $loan->updateLoanBalance($amountPaid);
            $loan->syncScheduleStatus();

            Transaction::create([
                'client_id' => $loan->client_id,
                'amount' => $interestPaid,
                'type' => 'Fee',
                'date' => $validatedData['payment_date'],
                'description' => 'Interest payment for loan #' . $loan->id,
                'loan_id' => $loan->id,
                'loan_payment_id' => $payment->id,
            ]);

            return redirect()->back()->with('success', 'Payment made successfully and loan balance updated!');
        });
    }

    public function saveGuarantor(Request $request)
    {
        $loan = $this->authorizeLoan(Loan::findOrFail($request->input('loanId')));

        // Guarantors count towards the product's requirement, so each must be a different, identified person
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'id_number' => [
                'required', 'string', 'max:50',
                Rule::unique('guarantors')->where('loan_id', $loan->id),
                Rule::notIn(array_filter([$loan->client->id_no])),
            ],
            'relationship' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'employment_details' => 'nullable|string|max:1000',
            'business_details' => 'nullable|string|max:1000',
        ], [
            'id_number.unique' => 'A guarantor with this ID number is already on this loan.',
            'id_number.not_in' => 'The client cannot guarantee their own loan.',
        ]);

        $guarantor = new Guarantor([
            'loan_id' => $loan->id,
            'name' => $request->input('name'),
            'phone' => $request->input('phone'),
            'id_number' => $request->input('id_number'),
            'relationship' => $request->input('relationship'),
            'address' => $request->input('address'),
            'employment_details' => $request->input('employment_details'),
            'business_details' => $request->input('business_details'),
        ]);

        $guarantor->save();
        return redirect()->back()->with('success', 'Guarantor Information Saved Successfully!');
    }

    public function saveCollateral(Request $request, $loanId)
    {
        $this->authorizeLoan(Loan::findOrFail($loanId));

        $request->validate([
            'security_type' => 'required|string',
            'description' => 'required|string',
            'estimated_value' => 'required|numeric|min:1',
        ]);

        \App\Models\Collateral::create([
            'loan_id' => $loanId,
            'security_type' => $request->input('security_type'),
            'description' => $request->input('description'),
            'estimated_value' => $request->input('estimated_value'),
            'ownership_details' => $request->input('ownership_details'),
        ]);

        return redirect()->back()->with('success', 'Collateral Information Saved Successfully!');
    }

    public function uploadDocument(Request $request, $loanId)
    {
        $this->authorizeLoan(Loan::findOrFail($loanId));

        $request->validate([
            'document_type' => ['required', Rule::in(LoanDocument::TYPES)],
            'document_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if ($request->hasFile('document_file')) {
            $path = $request->file('document_file')->store('loan_documents', 'local');
            
            \App\Models\LoanDocument::create([
                'loan_id' => $loanId,
                'document_type' => $request->input('document_type'),
                'file_path' => $path,
                'uploaded_by' => auth()->id(),
            ]);

            return redirect()->back()->with('success', 'Document Uploaded Successfully!');
        }

        return redirect()->back()->with('error', 'Document upload failed!');
    }


    public function showDocument(\App\Models\LoanDocument $document)
    {
        $this->authorizeLoan($document->loan);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path);
    }

    public function payLaf(Request $request, $clientId)
    {
        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
        ]);

        $client = DB::transaction(function () use ($validated, $clientId) {
            $client = Client::lockForUpdate()->findOrFail($clientId);
            $client->updateLafBalance($validated['amount_paid']);

            Transaction::create([
                'client_id' => $client->id,
                'amount' => $validated['amount_paid'],
                'type' => 'LAF Payment',
                'date' => $validated['payment_date'],
                'description' => 'LAF payment by client #' . $client->id,
            ]);

            return $client;
        });

        // The loan application page records LAF without reloading, to keep what was typed
        if ($request->expectsJson()) {
            return response()->json(['laf_balance' => round((float) $client->laf_balance, 2)]);
        }

        return redirect()->back()->with('success', 'LAF payment Updated');
    }

    public function approveLoan($loanId)
    {
        $loan = Loan::findOrFail($loanId);

        if ($loan->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending loans can be approved.');
        }

        if ($loan->owesInsurance()) {
            return redirect()->back()->with('error', 'The insurance of Ksh ' . number_format($loan->insurance_amount, 2) . ' must be paid before this loan can be approved.');
        }

        if ($loan->loan_type === 'manual_fee' && !$loan->application_fee_paid) {
            return redirect()->back()->with('error', 'The application fee must be paid before this loan can be approved.');
        }

        if ($loan->loan_type === 'standard' && $loan->laf_balance_due > 0) {
            return redirect()->back()->with('error', 'The Loan Application Fee (LAF) must be fully paid before loan approval.');
        }

        DB::beginTransaction();
        try {
            // One approval per client at a time, so two loans cannot both pass the unpaid loans check
            Client::whereKey($loan->client_id)->lockForUpdate()->first();
            $loan->refresh();
            if ($loan->owesInsurance() || ($loan->loan_type === 'manual_fee' && !$loan->application_fee_paid)) {
                DB::rollBack(); // a fee was reversed since the checks above
                return redirect()->back()->with('error', 'A payment for this loan has just been reversed. Check the loan and try again.');
            }
            if ($missing = $loan->missingRequirements()) {
                DB::rollBack();
                return redirect()->back()->with('error', "This loan cannot be approved yet. Still needed: {$missing}.");
            }

            // Proceed with loan approval
            // Conditional update: a second simultaneous approval changes nothing
            if (!Loan::whereKey($loan->id)->where('status', 'pending')->update(['status' => 'approved'] + Loan::decidedNow())) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Only pending loans can be approved.');
            }

            // Generate Repayment Schedule
            foreach ($loan->plannedInstalments() as $instalment) {
                $loan->repaymentSchedules()->create($instalment + ['status' => 'Pending']);
            }

            DB::commit();
            return redirect()->back()->with('success', 'Loan approved and repayment schedule generated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Loan approval failed: {$e->getMessage()}");
            return redirect()->back()->with('error', 'Failed to approve loan. Please try again.');
        }
    }

    // ── New Loan Wizard: Step 0 — Select / Create Client ─────────────

    public function startApplication(Request $request)
    {
        $groups = \App\Models\Group::all();
        return view('users.loans.start', compact('groups'));
    }

    public function searchClients(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json([]);
        }
        $clients = Client::search($q)->orderBy('name')->take(10)->get(['id','name','lname','phone','id_no','email']);

        return response()->json($clients);
    }

    public function createClientAndStart(Request $request)
    {
        $request->validate(
            array_merge(Client::registrationRules(), ['id_no' => 'required|string|max:50']),
            Client::registrationMessages()
        );

        DB::beginTransaction();
        try {
            $client = Client::create([
                'name'                  => $request->name,
                'lname'                 => $request->lname,
                'email'                 => $request->email,
                'phone'                 => $request->phone,
                'id_no'                 => $request->id_no,
                'pin_no'                => $request->pin_no,
                'address'               => $request->address,
                'county'                => $request->county,
                'town'                  => $request->town,
                'village'               => $request->village,
                'place_of_work'         => $request->place_of_work,
                'place_of_work_contact' => $request->place_of_work_contact,
                'dob'                   => $request->dob,
                'group_id'              => $request->group_id,
            ]);

            // Record the standard registration fee transaction
            Transaction::create([
                'client_id'   => $client->id,
                'amount'      => 500,
                'type'        => 'Registration Fee',
                'date'        => now(),
                'description' => 'Registration Fee for #' . $client->id,
                'category'    => 'income',
            ]);

            DB::commit();

            return redirect()->route('client.loan.create', $client->id)
                ->with('success', 'Client registered successfully. Now fill in the loan details.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Client creation failed: {$e->getMessage()}");
            return redirect()->back()->withInput()->with('error', 'Failed to register client. Please try again.');
        }
    }

    public function payInsurance(Request $request, $loanId)
    {
        $loan = $this->authorizeLoan(Loan::findOrFail($loanId));
        $validated = $request->validate(['insurance_date' => 'required|date'], [], ['insurance_date' => 'payment date']);

        $paid = DB::transaction(function () use ($loan, $validated) {
            // Conditional update: the insurance can be paid only once, and only while the loan awaits a decision
            $paid = Loan::whereKey($loan->id)
                ->whereIn('status', ['draft', 'pending'])
                ->where('insurance_amount', '>', 0)
                ->whereNull('insurance_paid_on')
                ->update(['insurance_paid_on' => $validated['insurance_date']]);

            if ($paid) {
                Transaction::create([
                    'client_id' => $loan->client_id,
                    'amount' => $loan->insurance_amount,
                    'type' => 'Insurance',
                    'date' => $validated['insurance_date'],
                    'description' => 'Insurance for loan ' . $loan->loan_no,
                    'loan_id' => $loan->id,
                    'category' => 'income',
                ]);
            }

            return $paid;
        });

        return $paid
            ? redirect()->back()->with('success', 'Insurance payment of Ksh ' . number_format($loan->insurance_amount, 2) . ' recorded.')
            : redirect()->back()->with('error', 'There is no insurance to pay on this loan.');
    }

    public function payApplicationFee(Request $request, $loanId)
    {
        $loan = $this->authorizeLoan(Loan::findOrFail($loanId));

        if ($loan->loan_type !== 'manual_fee') {
            return redirect()->back()->with('error', 'This loan does not require a manual application fee.');
        }

        if ($loan->application_fee_paid) {
            return redirect()->back()->with('error', 'The application fee for this loan has already been paid.');
        }

        DB::beginTransaction();
        try {
            // Conditional update: two clicks cannot record the fee twice
            if (!Loan::whereKey($loan->id)->where('application_fee_paid', false)->update(['application_fee_paid' => true])) {
                DB::rollBack();
                return redirect()->back()->with('error', 'The application fee for this loan has already been paid.');
            }

            Transaction::create([
                'client_id' => $loan->client_id,
                'amount' => $loan->application_fee,
                'type' => 'Application Fee',
                'date' => now(),
                'description' => 'Manual Application Fee paid for loan #' . $loan->id,
                'loan_id' => $loan->id,
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'Application fee paid successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Application Fee payment failed: {$e->getMessage()}");
            return redirect()->back()->with('error', 'Failed to process application fee payment. Please try again.');
        }
    }
}

// LAF PAYMENTS QUERYING

// $lafPayments = Payment::where('loan_id', $loanId)
// ->where('payment_type', 'LAF')
// ->get();

// $lafBalanceDue = Loan::where('id', $loanId)->value('laf_balance_due');
