@extends('users.users.layout')

@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            {{-- <div class="col-12 col-xl-6 grid-margin stretch-card"> --}}


                
              <div class="container mt-3">
                <div class="card">
                    <div class="card-header">
                        <h3>Account Notifications</h3>
                      
                    </div>
                    <div class="card-body">
           
                        <table class="table table-striped table-bordered" id="services-table">
                            <thead>
                                <tr>
                                    <th>Domain</th>
                                    <th>Notification</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                  
                                 
                                </tr>
                            </thead>
                            <tbody>
                                {{-- @foreach ($notifications as $index => $notification)
                                <tr>
                                    <td>{{ $index + 1 }}</td> <!-- Sequential number starting from 1 -->
                                    <td>{{ $notification->title }}</td>
                                    <td>{{ $notification->type }}</td>
                                    <td>{{ $notification->created_at->format('Y-m-d') }}</td>
                                </tr> --}}
                            {{-- @endforeach --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>



       
        </div>
    </div>
</div>




@endsection