@extends('users.users.layout')

@section('content')
    <!-- Bootstrap and FontAwesome CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        .dashboard-container {
            padding: 20px;
        }

        .card {
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: #0f172a;
        }

        .card-body {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-icon {
            font-size: 2.5rem;
            color: #10b981;
        }

        .view-more-btn {
            margin-top: 15px;
            text-align: right;
        }

        .view-more-btn a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 500;
        }

        .view-more-btn a:hover {
            text-decoration: underline;
        }

        .summary-row {
            margin-top: 30px;
        }

        .summary-card {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .summary-title {
            font-size: 1.25rem;
            font-weight: bold;
            color: #333;
        }

        .summary-value {
            font-size: 1.75rem;
            font-weight: bold;
            color: #0f172a;
            margin-top: 8px;
        }
    </style>

    <div class="dashboard-container">

        @if(Auth::check() && Auth::user()->role === 'admin')
        <!-- Row 1: Total Income and Expenditure -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div>
                            <h4 class="card-title">Total Income</h4>
                            <p class="card-text">Ksh. {{ $totalIncome }}</p>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                    </div>
                    <div class="view-more-btn">
                        <a href="{{ route('getTransactionReport') }}">View More</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div>
                            <h4 class="card-title">Expenditure</h4>
                            <p class="card-text">Ksh. {{ $totalExpenditure }}</p>
                        </div>
                        <div class="card-icon" style="color: #ef4444;">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <div class="view-more-btn">
                        <a href="{{ route('expense.index') }}">View More</a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Row 2: Additional Important Aspects -->
        <div class="row summary-row">
            <div class="col-md-4">
                <div class="summary-card">
                    <div class="summary-title">Total Loans</div>
                    <div class="summary-value">{{ $totalLoans }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card">
                    <div class="summary-title">Total Clients</div>
                    <div class="summary-value">{{ $totalClients }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-card">
                    <div class="summary-title">Pending LAF Payments</div>
                    <div class="summary-value">{{ $pendingLafPayments }}</div>
                </div>
            </div>
        </div>


        <div class="container">

            <header class="header">
                <div class="header-left">
                    <h1>Registered Clients</h1>
                </div>
                <div class="header-right">
                    <a href="{{ route('loan.start') }}" class="btn btn-warning" style="border-radius: 20px; font-weight: bold; margin-right: 10px;">
                        <i class="fas fa-file-invoice-dollar"></i> Apply Loan
                    </a>
                    <button class="icon-btn" id="refreshBtn"><i class="fas fa-sync-alt"></i></button>
                    <button class="icon-btn" id="deleteBtn"><i class="fas fa-trash"></i></button>
                    <button class="icon-btn" id="addBtn" data-bs-toggle="modal" data-bs-target="#addClientModal">Add Client<i
                            class="fas fa-plus"></i></button>
                </div>
            </header>


            <div class="search-container">
                <input type="text" id="searchInput" placeholder="Search transactions...">
            </div>



            <table class="transactions-table">
                <thead>
                    <tr>
                        <th>Client no</th>
                        <th>Client name</th>
                        <th>Group</th>
                        <th>Contact</th>
                        <th>Address</th>


                        <th>Datestamp</th>
                    </tr>
                </thead>
                <tbody>

                    @foreach ($clients as $x)
                        <tr>
                            <td><a href="{{ route('client.recentHistory', $x->id) }}" class="client-link "
                                    data-bs-target="#staticBackdrop">imc/{{ $x->id }}</a></td>

                            <td>{{ $x->name }}</td>
                            <td>{{ $x->group->name ?? 'N/A' }}</td>
                            <td>{{ $x->phone }}</td>
                            <td>{{ $x->address }}</td>


                            <td>{{ $x->created_at->format('Y-M-D') }} </td>


                        </tr>
                    @endforeach

                    <!-- Add more rows as needed -->
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination">
            <button class="page-btn" id="prevPageBtn">&laquo; Previous</button>
            <button class="page-btn" id="nextPageBtn">Next &raquo;</button>
        </div>

    </div>


    @include('components.modals.manageDeposits', ['clientNo' => '5521'])

    @include('components.modals.addClient')
    @include('components.modals.addGlobalLoan')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Select2 on the global loan modal when opened
            $('#addGlobalLoanModal').on('shown.bs.modal', function () {
                $('#global_client_id').select2({
                    dropdownParent: $('#addGlobalLoanModal'),
                    width: '100%',
                    placeholder: 'Search for a client...'
                });
            });
        });
    </script>
@endsection
