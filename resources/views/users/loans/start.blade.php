@extends('users.users.layout')

@section('content')
<style>
    .search-box { position: relative; }
    .search-box .loading-spinner { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); display: none; color: var(--ui-muted); }
    #clientResults { margin: 0 -16px -12px; }
    .client-result-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 16px; border-top: 1px solid var(--ui-line); }
    .client-result-item:first-child { margin-top: 12px; }
    .client-result-item:hover { background: var(--ui-soft); }
    .client-name { font-weight: 600; color: var(--ui-ink); }
    .client-meta { font-size: 12px; color: var(--ui-muted); }
    .no-results { padding: 8px 16px 12px; font-size: 13px; color: var(--ui-muted); }
    .new-client-form { display: none; }
    .new-client-form.open { display: block; }
    .new-client .section-header { margin-bottom: 0; }
    .new-client-form.open { padding-top: 12px; }
</style>

<div class="page-wrapper">

    <h1 class="ui-sr">New Loan Application</h1>
    {{-- Steps --}}
    @include('users.loans.partials.steps', ['done' => []])

    {{-- ═══════════════ SEARCH EXISTING CLIENT ═══════════════ --}}
    <div class="premium-card">
        <div class="section-header"><h2 class="section-title"><label for="clientSearch" class="mb-0">Find an existing client</label></h2></div>
        <div class="search-box">
            <input type="search" class="ui-input" id="clientSearch" placeholder="Name, phone or national ID" autocomplete="off" autofocus>
            <span class="loading-spinner" id="loadingSpinner"><i class="fas fa-circle-notch fa-spin"></i></span>
        </div>
        <div id="clientResults" aria-live="polite"></div>
    </div>

    {{-- ═══════════════ OR CREATE NEW CLIENT ═══════════════════ --}}
    <div class="premium-card new-client">
        <div class="section-header">
            <h2 class="section-title">Or register a new client</h2>
            <button type="button" class="ui-btn ui-btn-sm" id="toggleNewClientBtn" onclick="toggleNewClientForm()"><i class="fas fa-plus"></i> New Client</button>
        </div>
            <div class="new-client-form" id="newClientForm">
                <form action="{{ route('loan.start.createClient') }}" method="POST">
                    @csrf

                    <div class="ui-sr">Personal Information</div>
                    <div class="form-grid">
                        <div class="fg">
                            <label>First Name <span class="required-star">*</span></label>
                            <input type="text" name="name" placeholder="e.g. John" required value="{{ old('name') }}">
                        </div>
                        <div class="fg">
                            <label>Last Name <span class="required-star">*</span></label>
                            <input type="text" name="lname" placeholder="e.g. Doe" required value="{{ old('lname') }}">
                        </div>
                        <div class="fg">
                            <label>Phone Number <span class="required-star">*</span></label>
                            <input type="tel" name="phone" placeholder="e.g. 0712345678" required value="{{ old('phone') }}">
                        </div>
                        <div class="fg">
                            <label>National ID No. <span class="required-star">*</span></label>
                            <input type="text" name="id_no" placeholder="e.g. 12345678" required value="{{ old('id_no') }}">
                        </div>
                        <div class="fg">
                            <label>Email Address</label>
                            <input type="email" name="email" placeholder="e.g. john@email.com" value="{{ old('email') }}">
                        </div>
                        <div class="fg">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" value="{{ old('dob') }}">
                        </div>
                    </div>

                    <div class="ui-form-section">Location &amp; Work</div>
                    <div class="form-grid">
                        <div class="fg">
                            <label>Residential Address</label>
                            <input type="text" name="address" placeholder="e.g. Nairobi, Westlands" value="{{ old('address') }}">
                        </div>
                        <div class="fg">
                            <label>County</label>
                            <input type="text" name="county" placeholder="e.g. Nairobi" value="{{ old('county') }}">
                        </div>
                        <div class="fg">
                            <label>Town / Sub-location</label>
                            <input type="text" name="town" placeholder="e.g. Kasarani" value="{{ old('town') }}">
                        </div>
                        <div class="fg">
                            <label>Place of Work</label>
                            <input type="text" name="place_of_work" placeholder="e.g. ABC Company" value="{{ old('place_of_work') }}">
                        </div>
                        <div class="fg">
                            <label>KRA PIN No.</label>
                            <input type="text" name="pin_no" placeholder="e.g. A012345678K" value="{{ old('pin_no') }}">
                        </div>
                        <div class="fg">
                            <label>Group</label>
                            <select name="group_id">
                                <option value="">— No Group —</option>
                                @foreach($groups as $group)
                                    <option value="{{ $group->id }}" {{ old('group_id') == $group->id ? 'selected' : '' }}>
                                        {{ $group->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="ui-form-actions">
                        <button type="submit" class="ui-btn ui-btn-primary">
                            Create Client &amp; Start Loan
                        </button>
                        <button type="button" class="ui-btn" onclick="toggleNewClientForm()">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
    </div>

</div>

<script>
    // ── Live Client Search ─────────────────────────────
    let searchTimeout;

    document.getElementById('clientSearch').addEventListener('input', function () {
        const query = this.value.trim();
        clearTimeout(searchTimeout);

        if (query.length < 2) {
            document.getElementById('clientResults').innerHTML = '';
            return;
        }

        document.getElementById('loadingSpinner').style.display = 'block';

        searchTimeout = setTimeout(() => {
            fetch(`{{ route('loan.start.search') }}?q=${encodeURIComponent(query)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(clients => {
                document.getElementById('loadingSpinner').style.display = 'none';
                renderClients(clients, query);
            })
            .catch(() => {
                document.getElementById('loadingSpinner').style.display = 'none';
            });
        }, 350);
    });

    // Names and search text are shown as plain text, never as HTML
    const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => `&#${ch.charCodeAt(0)};`);

    function renderClients(clients, query) {
        const container = document.getElementById('clientResults');
        if (!clients.length) {
            container.innerHTML = `
                <div class="no-results">No clients found for "${esc(query)}". Try another search, or register the client below.</div>`;
            return;
        }

        container.innerHTML = clients.map(c => {
            return `
            <div class="client-result-item">
                <div>
                        <div class="client-name">${esc(c.name)} ${esc(c.lname)}</div>
                        <div class="client-meta">IMC/${String(c.id).padStart(4,'0')} &nbsp;·&nbsp; ${esc(c.phone || 'No phone')} &nbsp;·&nbsp; ID ${esc(c.id_no || 'N/A')}</div>
                </div>
                <a href="{{ url('/client') }}/${c.id}/loan/create" class="ui-btn ui-btn-primary ui-btn-sm">
                    Start Loan
                </a>
            </div>`;
        }).join('');
    }

    // ── Toggle New Client Form ─────────────────────────
    function toggleNewClientForm() {
        const form = document.getElementById('newClientForm');
        const btn  = document.getElementById('toggleNewClientBtn');
        const isOpen = form.classList.contains('open');

        form.classList.toggle('open');
        btn.classList.toggle('open');

        if (!isOpen) {
            btn.innerHTML = 'Cancel';
            setTimeout(() => form.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 50);
        } else {
            btn.innerHTML = '<i class="fas fa-plus"></i> New Client';
        }
    }

    // Auto-open form if there were validation errors
    @if($errors->any())
        window.addEventListener('load', toggleNewClientForm);
    @endif
</script>
@endsection
