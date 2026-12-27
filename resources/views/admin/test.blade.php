@extends('users.users.layout')

@section('content')

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <div class="container">

        <header class="header">
            <div class="header-left">
                <h1>Recent Expenses</h1>
            </div>
            <div class="header-right">
                {{-- <button class="icon-btn" id="refreshBtn"><i class="fas fa-sync-alt"></i></button>
                <button class="icon-btn" id="deleteBtn"><i class="fas fa-trash"></i></button> --}}
                <button class="icon-btn" id="addBtn" data-bs-toggle="modal" data-bs-target="#addClientModal"><i
                        class="fas fa-plus pr-2"></i>Add Expense</button>
            </div>
        </header>


        <div class="search-container">
            <input type="text" id="searchInput" placeholder="Search transactions...">
        </div>



        <table class="transactions-table">
            <thead>
                <tr>
                    <th>Transaction Date</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Narration</th>

                </tr>
            </thead>
            <tbody>

                @foreach ($expenses as $x)
                    <tr>


                                <td>{{ $x->date }}</td>
                        <td>{{ $x->expenseType->name }}</td>
                        <td>{{ $x->amount }}</td>
                        <td>{{ $x->description }}</td>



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
    <!-- Button trigger modal -->



    @include('components.modals.addExpense', [$expenseType])
@endsection
