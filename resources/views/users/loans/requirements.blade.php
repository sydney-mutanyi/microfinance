@extends('users.users.layout')

@section('content')
<style>
    .premium-card > .inline-form-panel { display: none; margin: 0 -16px; padding: 12px 16px; border-top: 1px solid var(--ui-line); background: var(--ui-soft); }
    .premium-card > .inline-form-panel.open { display: block; }
    .inline-form-panel.open + .empty-state { display: none; }
    .form-row-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 210px), 1fr)); gap: 12px; margin-bottom: 12px; }
    .form-row-grid.full { grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); }
    .req-card > .section-header { margin-bottom: 12px; }
    .req-card > .empty-state { padding: 0 0 4px; text-align: left; }
    .submit-card { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
    .submit-info { flex: 1 1 320px; font-size: 13px; color: var(--ui-muted); }
    .submit-info strong { display: block; font-size: 14px; font-weight: 600; color: var(--ui-ink); }
    @media (max-width: 767.98px) { .premium-card > .inline-form-panel { margin: 0 -12px; padding: 12px; } }
</style>

    @php
        $requirements = $loan->requirements();
        $missingKeys = collect($requirements)->where('met', false)->pluck('key')->all();
    @endphp
    <div class="page-wrapper">

        {{-- ── Wizard Progress Bar ─────────────────────── --}}
        @include('users.loans.partials.steps', ['done' => array_merge(
            ['client', 'details'],
            array_diff(['guarantors', 'collateral', 'documents'], $missingKeys),
        )])

        <div class="ui-hero">
            <div>
                <h1>{{ $loan->loan_no }} — {{ $client->name }} {{ $client->lname }}</h1>
                <p>Ksh {{ number_format($loan->amount, 0) }} &nbsp;·&nbsp; {{ $loan->term }} &nbsp;·&nbsp; {{ $loan->interest_rate }}% interest &nbsp;·&nbsp; <x-status :value="$loan->status" /></p>
            </div>
        </div>


        {{-- ═══════════════════════════════════════════════
             SECTION 1: GUARANTORS
        ══════════════════════════════════════════════════ --}}
        <div class="premium-card req-card">
            <div class="section-header">
                <h2 class="section-title">
                    Guarantors
                    <span class="ui-badge">{{ $loanguarantors->count() }} added</span>
                </h2>
                <button class="ui-btn ui-btn-sm btn-add-inline" id="toggleGuarantorBtn" onclick="togglePanel('guarantorPanel', 'toggleGuarantorBtn')">
                    <i class="fas fa-plus"></i> Add Guarantor
                </button>
            </div>

            {{-- Inline Add Guarantor Form --}}
            <div class="inline-form-panel" id="guarantorPanel">
                <form action="{{ route('guarantor.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="loanId" value="{{ $loan->id }}">

                    <div class="form-row-grid">
                        <div class="fg">
                            <label>Full Name <span class="ui-req">*</span></label>
                            <input type="text" name="name" placeholder="e.g. John Doe" required>
                        </div>
                        <div class="fg">
                            <label>Phone Number <span class="ui-req">*</span></label>
                            <input type="tel" name="phone" placeholder="e.g. 0712345678" required>
                        </div>
                        <div class="fg">
                            <label>National ID Number <span class="ui-req">*</span></label>
                            <input type="text" name="id_number" placeholder="e.g. 12345678" required>
                        </div>
                        <div class="fg">
                            <label>Relationship with Client <span class="ui-req">*</span></label>
                            <input type="text" name="relationship" placeholder="e.g. Brother, Friend, Colleague" required>
                        </div>
                        <div class="fg">
                            <label>Residential Address <span class="ui-req">*</span></label>
                            <input type="text" name="address" placeholder="e.g. Nairobi, Kasarani" required>
                        </div>
                        <div class="fg">
                            <label>Employment Details</label>
                            <input type="text" name="employment_details" placeholder="e.g. Teacher at ABC School">
                        </div>
                    </div>
                    <div class="form-row-grid full">
                        <div class="fg">
                            <label>Business Details (if any)</label>
                            <textarea name="business_details" placeholder="Describe business, nature and location…"></textarea>
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="ui-btn ui-btn-primary"><i class="fas fa-save"></i> Save Guarantor</button>
                        <button type="button" class="ui-btn" onclick="togglePanel('guarantorPanel', 'toggleGuarantorBtn')">Cancel</button>
                    </div>
                </form>
            </div>

            {{-- Guarantors Table --}}
                @if($loanguarantors->count())
                    <div class="table-container"><table class="modern-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>ID Number</th>
                                <th>Relationship</th>
                                <th>Address</th>
                                <th>Employment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($loanguarantors as $i => $g)
                                <tr>
                                    <td class="strong muted">{{ $i + 1 }}</td>
                                    <td class="strong">{{ $g->name }}</td>
                                    <td>{{ $g->phone ?? $g->phone_number }}</td>
                                    <td>{{ $g->id_number }}</td>
                                    <td>{{ $g->relationship ?? $g->relationship_with_client }}</td>
                                    <td>{{ $g->address ?? $g->town }}</td>
                                    <td class="muted">{{ $g->employment_details ?? $g->occupation ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <div class="empty-state">
                        <i class="fas fa-user-slash"></i>
                        <p>No guarantors added yet. Click "Add Guarantor".</p>
                    </div>
                @endif
        </div>


        {{-- ═══════════════════════════════════════════════
             SECTION 2: COLLATERAL / SECURITY
        ══════════════════════════════════════════════════ --}}
        <div class="premium-card req-card">
            <div class="section-header">
                <h2 class="section-title">
                    Security / Collateral
                    <span class="ui-badge">{{ $collaterals->count() }} added</span>
                </h2>
                <button class="ui-btn ui-btn-sm btn-add-inline" id="toggleCollateralBtn" onclick="togglePanel('collateralPanel', 'toggleCollateralBtn')">
                    <i class="fas fa-plus"></i> Add Collateral
                </button>
            </div>

            {{-- Inline Add Collateral Form --}}
            <div class="inline-form-panel" id="collateralPanel">
                <form action="{{ route('collateral.store', $loan->id) }}" method="POST">
                    @csrf

                    <div class="form-row-grid">
                        <div class="fg">
                            <label>Security Type <span class="ui-req">*</span></label>
                            <select name="security_type" required>
                                <option value="">— Select Type —</option>
                                <option>Logbook</option>
                                <option>Title Deed</option>
                                <option>Household Items</option>
                                <option>Electronics</option>
                                <option>Business Assets</option>
                                <option>Jewellery</option>
                                <option>Other</option>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Estimated Value (Ksh) <span class="ui-req">*</span></label>
                            <input type="number" step="0.01" name="estimated_value" placeholder="e.g. 150000" required>
                        </div>
                    </div>
                    <div class="form-row-grid full">
                        <div class="fg">
                            <label>Description of Security <span class="ui-req">*</span></label>
                            <textarea name="description" placeholder="Describe the item/asset being offered as collateral…" required></textarea>
                        </div>
                        <div class="fg">
                            <label>Ownership Details</label>
                            <textarea name="ownership_details" placeholder="Who owns it, registration number, location, etc."></textarea>
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="ui-btn ui-btn-primary"><i class="fas fa-save"></i> Save Collateral</button>
                        <button type="button" class="ui-btn" onclick="togglePanel('collateralPanel', 'toggleCollateralBtn')">Cancel</button>
                    </div>
                </form>
            </div>

            {{-- Collateral Table --}}
                @if($collaterals->count())
                    <div class="table-container"><table class="modern-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Security Type</th>
                                <th>Description</th>
                                <th class="num">Estimated Value</th>
                                <th>Ownership Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($collaterals as $i => $c)
                                <tr>
                                    <td class="strong muted">{{ $i + 1 }}</td>
                                    <td class="strong">{{ $c->security_type }}</td>
                                    <td>{{ $c->description }}</td>
                                    <td class="num strong pos">Ksh {{ number_format($c->estimated_value, 0) }}</td>
                                    <td class="muted">{{ $c->ownership_details ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>No collateral added yet. Click "Add Collateral".</p>
                    </div>
                @endif
        </div>


        {{-- ═══════════════════════════════════════════════
             SECTION 3: DOCUMENTS
        ══════════════════════════════════════════════════ --}}
        <div class="premium-card req-card">
            <div class="section-header">
                <h2 class="section-title">
                    Required Documents
                    <span class="ui-badge">{{ $loanDocuments->count() }} uploaded</span>
                </h2>
                <button class="ui-btn ui-btn-sm btn-add-inline" id="toggleDocumentBtn" onclick="togglePanel('documentPanel', 'toggleDocumentBtn')">
                    <i class="fas fa-upload"></i> Upload Document
                </button>
            </div>

            {{-- Inline Upload Document Form --}}
            <div class="inline-form-panel" id="documentPanel">
                <form action="{{ route('document.upload', $loan->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="form-row-grid">
                        <div class="fg">
                            <label>Document Type <span class="ui-req">*</span></label>
                            <select name="document_type" required>
                                <option value="">— Select Document Type —</option>
                                @foreach (\App\Models\LoanDocument::TYPES as $type)
                                    <option value="{{ $type }}" @selected(old('document_type') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="fg">
                            <label>File (PDF, JPG, PNG — max 5MB) <span class="ui-req">*</span></label>
                            <input type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png" required
                                  >
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="ui-btn ui-btn-primary"><i class="fas fa-cloud-upload-alt"></i> Upload Document</button>
                        <button type="button" class="ui-btn" onclick="togglePanel('documentPanel', 'toggleDocumentBtn')">Cancel</button>
                    </div>
                </form>
            </div>

            {{-- Documents Table --}}
                @if($loanDocuments->count())
                    <div class="table-container"><table class="modern-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Document Type</th>
                                <th>Uploaded On</th>
                                <th>View</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($loanDocuments as $i => $doc)
                                <tr>
                                    <td class="strong muted">{{ $i + 1 }}</td>
                                    <td><span class="ui-badge info">{{ $doc->document_type }}</span></td>
                                    <td class="muted">{{ $doc->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <a href="{{ route('document.show', $doc->id) }}" target="_blank" class="ui-btn ui-btn-sm">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <div class="empty-state">
                        <i class="fas fa-file-upload"></i>
                        <p>No documents uploaded yet. Click "Upload Document".</p>
                    </div>
                @endif
        </div>


        {{-- ═══════════════════════════════════════════════
             SUBMIT FINAL APPLICATION
        ══════════════════════════════════════════════════ --}}
        @if ($requirements)
        <div class="premium-card">
            <h2 class="section-title mb-3">What {{ $loan->product_rules['name'] }} Requires</h2>
            <x-loan-checklist :items="$requirements" :loan="$loan" />
        </div>
        @endif
        <div class="premium-card submit-card">
            <div class="submit-info">
                <strong>{{ $missingKeys ? 'Not ready to submit yet' : 'Ready to submit?' }}</strong>
                @if ($missingKeys) Complete the requirements listed above first. @endif
                Once submitted, this application will be sent for admin review. You will not be able to make changes after submission.
            </div>
            <form action="{{ route('loan.application.submit', $loan->id) }}" method="POST">
                @csrf
                <button type="submit" class="ui-btn ui-btn-primary" @disabled($missingKeys)>
                    <i class="fas fa-paper-plane"></i>
                    Submit Application for Review
                </button>
            </form>
        </div>

    </div>

    <script>
        function togglePanel(panelId, btnId, scroll = true) {
            const panel = document.getElementById(panelId);
            const btn   = document.getElementById(btnId);
            const isOpen = panel.classList.contains('open');

            // Close all panels first
            document.querySelectorAll('.inline-form-panel').forEach(p => p.classList.remove('open'));
            document.querySelectorAll('.btn-add-inline').forEach(b => {
                b.classList.remove('active');
                // Reset button text
                if (b.id === 'toggleGuarantorBtn')  b.innerHTML = '<i class="fas fa-plus"></i> Add Guarantor';
                if (b.id === 'toggleCollateralBtn') b.innerHTML = '<i class="fas fa-plus"></i> Add Collateral';
                if (b.id === 'toggleDocumentBtn')   b.innerHTML = '<i class="fas fa-upload"></i> Upload Document';
            });

            // If it was closed, open it
            if (!isOpen) {
                panel.classList.add('open');
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-times"></i> Cancel';
                // Scroll to the open panel smoothly
                if (scroll) setTimeout(() => panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 50);
            }
        }

        // Auto-open the relevant panel based on URL hash or auto-detect what's missing
        @if(in_array('guarantors', $missingKeys))
            window.addEventListener('load', () => togglePanel('guarantorPanel', 'toggleGuarantorBtn', false));
        @elseif(in_array('collateral', $missingKeys))
            window.addEventListener('load', () => togglePanel('collateralPanel', 'toggleCollateralBtn', false));
        @elseif(in_array('documents', $missingKeys))
            window.addEventListener('load', () => togglePanel('documentPanel', 'toggleDocumentBtn', false));
        @endif
    </script>

@endsection
