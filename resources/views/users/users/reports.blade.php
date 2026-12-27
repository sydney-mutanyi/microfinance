@extends('users.users.layout')

@section('content')

<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<style>
    body {
        background-color: #F8F9FA;
    }

    .card-header {
        background-color: #06497E;
        color: white;
    }

    .btn-primary,
    .btn-danger {
        background-color: #060400;
        border-color: #060400;
    }

    .btn-primary:hover,
    .btn-danger:hover {
        background-color: #06497E;
        border-color: #06497E;
    }

    .form-control {
        margin-bottom: 15px;
    }

    .table th,
    .table td {
        vertical-align: middle;
    }
</style>



    <div class="main-panel">



        <div class="col-md-12 grid-margin">

          

        


            <div class="container mt-3">
                <div class="card">
                    <div class="card-header">
                        <h3>Reports .. .</h3>
                      
                    </div>
                    <div class="card-body">
           
                        <table class="table table-striped table-bordered" id="services-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Action Date</th>

                                    <th>Domain</th>
                                   
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Period</th>
                                    <th>Status</th>


                                  
                                 
                                </tr>
                            </thead>
                            <tbody>
                                {{-- @foreach ($subscriptions as $index => $subscription) --}}
                                <tr>
                                    {{-- <td>{{ $index + 1 }}</td>  --}}
                                    {{-- <td>{{ $subscription->created_at->format('Y-m-d') }}</td>   --}}
                                    <td>List Items</td>
                                    <td>List Items</td>
                                    <td>List Items</td>
                                    <td>List Items</td>
                                    <td>List Items</td>


                                                                    
                             

                                    
                                </tr>
                            {{-- @endforeach --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endsection
