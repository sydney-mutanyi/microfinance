{{-- Sign-in and sign-up pages: one small centred card --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | MicroSystem</title>
    <link rel="shortcut icon" href="{{ asset('userx/template/images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/ui.css') }}?v={{ filemtime(public_path('css/ui.css')) }}">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .auth-card { width: 100%; max-width: 360px; padding: 24px; background: #fff; border: 1px solid var(--ui-line); border-radius: 12px; }
        .auth-brand { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 600; line-height: 1.3; color: var(--ui-ink); }
        .auth-brand small { display: block; font-size: 12px; font-weight: 400; color: var(--ui-muted); }
        /* Only the emblem of the logo file, as in the side menu */
        .auth-mark { width: 38px; height: 38px; background-repeat: no-repeat; background-size: 152px auto; background-position: -49px -34px; }
        .auth-card h1 { margin: 0 0 12px; font-size: 18px; }
        .auth-card form { display: grid; gap: 12px; }
        .auth-card .ui-input, .auth-card .ui-btn { height: 40px; }
        .auth-row { display: flex; justify-content: space-between; align-items: center; font-size: 13px; }
        .auth-row label { display: flex; align-items: center; gap: 6px; cursor: pointer; }
        .auth-row input { width: 16px; height: 16px; margin: 0; accent-color: var(--ui-accent); }
        .auth-error { margin-bottom: 12px; padding: 8px 12px; border-radius: 8px; background: #fef2f2; font-size: 13px; color: #991b1b; }
        .auth-foot { margin: 16px 0 0; font-size: 13px; text-align: center; color: var(--ui-muted); }
        @media (max-width: 767.98px) { .auth-card .ui-input { font-size: 16px; } }
    </style>
</head>
<body>
    <main class="auth-card">
        <div class="auth-brand">
            <span class="auth-mark" style="background-image: url('{{ asset('userx/template/images/logo.png') }}')"></span>
            <span>MicroSystem<small>Imarisha Credit</small></span>
        </div>
        <h1>@yield('title')</h1>
        @if (session('error'))<div class="auth-error" role="alert">{{ session('error') }}</div>@endif
        @yield('content')
    </main>
</body>
</html>
