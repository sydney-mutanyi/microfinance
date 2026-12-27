{{--
    Side navigation.
    Each link: [label, icon, route, routes it is highlighted for]. $pendingCount comes from the layout.
--}}
@php
    $isAdmin = Auth::user()->role === 'admin';
    $menu = array_filter([
        'Overview' => [
            ['Dashboard', 'mdi-view-dashboard-outline', 'dashboard', ['dashboard']],
        ],
        'Clients' => [
            ['All Clients', 'mdi-account-multiple-outline', 'clients.index', ['clients.index', 'client.recentHistory', 'client.showLoans', 'client-overrides.*']],
            ['Register Client', 'mdi-account-plus-outline', 'clients.create', ['clients.create']],
        ],
        'Loans' => array_filter([
            ['All Loans', 'mdi-cash-multiple', 'loans.index', ['loans.index', 'client.viewLoan']],
            ['New Application', 'mdi-file-document-outline', 'loan.start', ['loan.start', 'client.loan.create', 'loan.application.requirements']],
            ['Record Payment', 'mdi-cash-usd', 'payments.create', ['payments.create']],
            $isAdmin ? ['Pending Approvals', 'mdi-clipboard-check-outline', 'loans.pending', ['loans.pending'], $pendingCount] : null,
        ]),
        'Finance' => array_filter([
            [$isAdmin ? 'Expenses' : 'My Expenses', 'mdi-receipt', 'expense.index', ['expense.index']],
            $isAdmin ? ['Income Report', 'mdi-chart-line', 'getTransactionReport', ['getTransactionReport']] : null,
        ]),
        'Administration' => $isAdmin ? [
            ['Employees', 'mdi-account-key', 'employees.index', ['employees.*']],
            ['Loan Products', 'mdi-tune', 'loan-products.index', ['loan-products.*']],
            ['Client Groups', 'mdi-account-group', 'groups.index', ['groups.*']],
            ['Expense Types', 'mdi-tag-multiple', 'expense-types.index', ['expense-types.*']],
        ] : null,
    ]);
@endphp
<aside class="ms-side" id="sidebar">
  <a class="ms-brand" href="{{ route('dashboard') }}">
    <span class="ms-brand-mark" style="background-image: url('{{ asset('userx/template/images/logo.png') }}')"></span>
    <span class="ms-brand-text"><strong>MicroSystem</strong><small>Imarisha Credit</small></span>
  </a>

  <nav class="ms-nav" aria-label="Main">
    @foreach ($menu as $section => $links)
      <p class="ms-nav-head">{{ $section }}</p>
      <ul>
        @foreach ($links as $link)
          @php $active = request()->routeIs(...$link[3]); @endphp
          <li>
            <a href="{{ route($link[2]) }}" title="{{ $link[0] }}" @class(['ms-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
              <i class="mdi {{ $link[1] }}" aria-hidden="true"></i>
              <span>{{ $link[0] }}</span>
              @if (!empty($link[4]))<b class="ms-count" aria-label="{{ $link[4] }} waiting">{{ $link[4] }}</b>@endif
            </a>
          </li>
        @endforeach
      </ul>
    @endforeach
  </nav>

  <button type="submit" form="logout-form" class="ms-link ms-side-foot" title="Log out">
    <i class="mdi mdi-logout-variant" aria-hidden="true"></i><span>Log out</span>
  </button>
</aside>
