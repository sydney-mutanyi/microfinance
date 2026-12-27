@php
    $pendingCount = Auth::user()->role === 'admin' ? \App\Models\Loan::where('status', 'pending')->count() : 0;
    $pageTitle = [
        'dashboard' => 'Dashboard',
        'clients.index' => 'Clients',
        'clients.create' => 'Register Client',
        'client.recentHistory' => 'Client Profile',
        'client.showLoans' => 'Client Loans',
        'client-overrides.edit' => 'Client Loan Rules',
        'loans.index' => 'All Loans',
        'loans.pending' => 'Pending Approvals',
        'payments.create' => 'Record Payment',
        'loan.start' => 'New Loan Application',
        'client.loan.create' => 'New Loan Application',
        'loan.application.requirements' => 'New Loan Application',
        'client.viewLoan' => 'Loan Details',
        'expense.index' => 'Expenses',
        'getTransactionReport' => 'Income Report',
        'employees.index' => 'Employees',
        'employees.create' => 'Add Employee',
        'employees.edit' => 'Edit Employee',
        'loan-products.index' => 'Loan Products',
        'loan-products.create' => 'Add Loan Product',
        'loan-products.edit' => 'Edit Loan Product',
        'groups.index' => 'Client Groups',
        'expense-types.index' => 'Expense Types',
    ][request()->route()?->getName()] ?? 'MicroSystem';
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
  <!-- Required meta tags -->
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>{{ $pageTitle }} | MicroSystem</title>
  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- base:css -->
  <link rel="stylesheet" href="{{ asset('userx/template/vendors/mdi/css/materialdesignicons.min.css') }}">
  <link rel="stylesheet" href="{{ asset('userx/template/vendors/css/vendor.bundle.base.css') }}">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <!-- endinject -->
  <!-- plugin css for this page -->
  <!-- End plugin css for this page -->
  <!-- inject:css -->

  <meta name="viewport" content="width=device-width, initial-scale=1">


  {{-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js" integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF" crossorigin="anonymous"></script> --}}


  <link rel="stylesheet" href="{{ asset('userx/template/css/style.css') }}">


  <!-- endinject -->
  <link rel="shortcut icon" href="{{ asset('userx/template/images/favicon.png') }}" />

  <!-- Select2 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

  <link rel="stylesheet" href="{{ asset('css/ui.css') }}?v={{ filemtime(public_path('css/ui.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/shell.css') }}?v={{ filemtime(public_path('css/shell.css')) }}">
  <script>
    // Set before the page is drawn, so a collapsed menu does not flash open
    try { if (localStorage.getItem('ms-collapsed')) document.documentElement.classList.add('ms-collapsed'); } catch (e) {}
  </script>
</head>
<body>
  <div class="ms-shell">
    @include('users.users.partials.sidebar')
    <div class="ms-backdrop" id="menuBackdrop"></div>

    <div class="ms-main">
      @include('users.users.partials.topbar')

      @if ($errors->any())
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Validation Errors!</strong>
          <ul class="mb-0">
              @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
              @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
      @endif

      @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
          <strong>Success!</strong> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
  @endif

  @if (session('error'))
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Error!</strong> {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
  @endif




      @yield('content')

      <footer class="footer">&copy; {{ date('Y') }} <a href="https://digitalvortexltd.com" target="_blank" rel="noopener">digitalvortexltd.com</a></footer>
    </div>
  </div>

  {{-- Shown by ui.js for forms with data-confirm --}}
  <div class="modal fade ui-modal" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="confirmTitle"></h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body"></div>
        <div class="modal-footer">
          <button type="button" class="ui-btn" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="ui-btn" data-ok></button>
        </div>
      </div>
    </div>
  </div>

  <!-- base:js -->
  <script src="{{ asset('userx/template/vendors/js/vendor.bundle.base.js') }}"></script>
  <!-- endinject -->
  <!-- Plugin js for this page-->
  <script src="{{ asset('userx/template/vendors/chart.js/Chart.min.js') }}"></script>
  <script src="{{ asset('userx/template/js/jquery.cookie.js') }}" type="text/javascript"></script>
  <!-- End plugin js for this page-->
  <!-- inject:js -->
  <script src="{{ asset('js/shell.js') }}?v={{ filemtime(public_path('js/shell.js')) }}"></script>
  <script src="{{ asset('js/ui.js') }}?v={{ filemtime(public_path('js/ui.js')) }}"></script>
  <!-- endinject -->
  <!-- plugin js for this page -->
  <!-- End plugin js for this page -->
  <!-- Custom js for this page-->
  <script src="{{ asset('userx/template/js/dashboard.js') }}"></script>

  <!-- Select2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <!-- End custom js for this page-->


</body>

</html>
