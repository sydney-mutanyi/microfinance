<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Group;
use App\Models\Deposit;
use App\Models\Transaction;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;









class ClientController extends Controller
{

    public function dashboard(){

         // Get total expenditure
        //  $totalExpenditure = Expense::sum('amount');

         // Get total loan amount
         $totalLoanAmount = Loan::sum('amount');

                // Get total number of clients
                $totalClients = Client::count();

                // Get total number of loans
                $totalLoans = Loan::count();

                // Get total pending LAF payments (clients who haven't fully paid LAF)
                $pendingLafPayments = Loan::where('laf_balance_due', '>', 0)->count();

                $totalIncome = Transaction::counted()->where('category', 'income')->sum('amount');
                $totalExpenditure = Expense::sum('amount');

                $clients = Client::orderBy('created_at', 'desc')->get();
                $groups = Group::all();

        return view('users.users.dashboard',compact('totalIncome','totalExpenditure','clients','groups',
        'pendingLafPayments','totalLoans','totalClients'));
    }
    public function homepage(){
        $clients = Client::orderBy('created_at', 'desc')->get();
        $groups  = Group::all();
        return view('users.users.homepage', compact('clients', 'groups'));
    }



    public function index(Request $request){
        $search = trim((string) $request->input('search', ''));
        $clients = Client::with('group')
            ->when($search !== '', fn ($query) => $query->search($search))
            ->orderBy('created_at', 'desc')->orderBy('id', 'desc')
            ->paginate(15)->withQueryString();
        $groups = Group::all();
        return view('users.users.index',compact('clients','groups','search'));
    }

    public function create()
    {

        $groups = Group::all();

        return view('users.clients.create',compact('groups'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate(Client::registrationRules(), Client::registrationMessages());

        // Client and registration fee are saved together or not at all
        DB::transaction(function () use ($validated) {
            $client = Client::create($validated);

            Transaction::create([
                'client_id' => $client->id,
                'amount' => 500,
                'type' => 'Registration Fee',
                'date' => now(),
                'description' => 'Registration Fee for #' . $client->id,
                'category' => 'income'
            ]);
        });

        return redirect()->route('clients.index')->with('success', 'Client registered successfully');
    }

    //show CLient Savings

    public function getDetails($id)
{
    $client = Client::findOrFail($id);
    return response()->json($client);
}

public function recentHistory($id)
    {

        $client = Client::findOrFail($id);

        $ownLoansOnly = fn ($query) => $query->where('created_by', auth()->id());
        $isOfficer = auth()->user()->role !== 'admin';

        $clientLoans = Loan::where('client_id', $client->id)
        ->when($isOfficer, $ownLoansOnly)
        ->take(5)
              ->orderBy('created_at', 'desc')
              ->get();

              $loan_payments = LoanPayment::with('loan')->whereHas('loan', function ($query) use ($id, $isOfficer, $ownLoansOnly) {
                $query->where('client_id', $id)->when($isOfficer, $ownLoansOnly);
            })->orderBy('created_at', 'desc')->get();


        $penaltyLoans = \App\Http\Controllers\PenaltyController::loansFor($client);

        return view('users.users.recenthistory', compact('client','clientLoans','loan_payments','penaltyLoans'));
    }

    public function storedeposit(Request $request)
    {
        // Validate the request data
        $request->validate([
            'client_id' => 'required|exists:clients,id',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:255',
        ]);

        // Create a new deposit
        $deposit = new Deposit();
        $deposit->client_id = $request->client_id;
        $deposit->amount = $request->amount;
        $deposit->description = $request->description;
        $deposit->save();

        // Redirect or return response
        return redirect()->back()->with('success', 'Deposit added successfully!');
    }




}
