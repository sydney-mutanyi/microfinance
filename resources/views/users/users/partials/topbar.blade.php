{{-- Top bar. $pageTitle and $pendingCount come from the layout. --}}
@php
    $user = Auth::user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp
<header class="ms-top">
  <button type="button" class="ms-icon-btn" id="menuToggle" aria-controls="sidebar" aria-label="Toggle menu">
    <i class="mdi mdi-menu" aria-hidden="true"></i>
  </button>
  <p class="ms-top-title">{{ $pageTitle }}</p>

  <form class="ms-search" method="GET" action="{{ route('clients.index') }}" role="search">
    <i class="mdi mdi-magnify" aria-hidden="true"></i>
    <input type="search" name="search" placeholder="Find a client by name, phone or ID" aria-label="Find a client">
  </form>

  <div class="ms-top-actions">
    <a class="ms-new" href="{{ route('loan.start') }}" title="New loan application" aria-label="New loan application">
      <i class="mdi mdi-plus" aria-hidden="true"></i><span>New loan</span>
    </a>

    @if ($user->role === 'admin')
      <a class="ms-icon-btn" href="{{ route('loans.pending') }}" title="Loans awaiting approval" aria-label="{{ $pendingCount }} loans awaiting approval">
        <i class="mdi mdi-bell-outline" aria-hidden="true"></i>
        @if ($pendingCount > 0)<b class="ms-dot">{{ $pendingCount > 99 ? '99+' : $pendingCount }}</b>@endif
      </a>
    @endif

    <details class="ms-user" id="userMenu">
      <summary aria-label="Account menu">
        <span class="ms-avatar" aria-hidden="true">{{ $initials }}</span>
        <span class="ms-user-text"><strong>{{ $user->name }}</strong></span>
        <i class="mdi mdi-chevron-down" aria-hidden="true"></i>
      </summary>
      <div class="ms-user-menu">
        <p><strong>{{ $user->name }}</strong><small>{{ $user->role === 'admin' ? 'Administrator' : 'Loan Officer' }}</small><small>{{ $user->email ?? $user->phone }}</small></p>
        <button type="submit" form="logout-form"><i class="mdi mdi-logout-variant" aria-hidden="true"></i> Log out</button>
      </div>
    </details>
  </div>
  <form id="logout-form" action="{{ route('logout') }}" method="POST" hidden>@csrf</form>
</header>
