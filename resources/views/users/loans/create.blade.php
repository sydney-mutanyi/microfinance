@extends('users.users.layout')

@section('content')
    <div class="page-wrapper">
        @include('users.loans.partials.steps', ['done' => ['client']])

        <div class="premium-card">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Loan Details</h1>
                    <p class="page-subtitle">{{ $client->name }} {{ $client->lname }} &middot; {{ $client->client_no }} &middot; LAF balance: Ksh <span id="laf_balance">{{ number_format($client->laf_balance ?? 0, 2) }}</span></p>
                </div>
            </div>

            @if ($products->isEmpty())
                <div class="empty-state">
                    <h5>No loan products are available</h5>
                    <p>An admin must add or activate one under Loan Products before a loan can be applied for.</p>
                </div>
            @else
            <form action="{{ route('client.loan.store') }}" method="POST" id="loan_form">
                @csrf
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <div class="ui-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 185px), 1fr));">
                    <x-field name="loan_product_id" label="Loan product" type="select" id="loan_product_id" onchange="applyProduct()" wide required>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(old('loan_product_id') == $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </x-field>
                    <div class="wide ui-note mb-0 d-flex flex-wrap" style="gap: 2px 20px;" id="product_summary" aria-live="polite"></div>
                    <x-field name="amount" label="Principal amount (Ksh)" type="number" step="0.01" id="amount" placeholder="e.g. 50000" required />
                    <x-field name="interest_rate" label="Interest rate (%)" type="number" step="0.01" id="interest_rate" placeholder="e.g. 12" required />
                    {{-- Its options are filled in from the chosen product --}}
                    <x-field name="repayment_frequency" label="Repayments" type="select" id="repayment_frequency" required />
                    <x-field name="period" label="Loan term (months)" type="number" min="1" id="period" placeholder="e.g. 12" required />
                    <div id="fee_input_group">
                        <x-field name="application_fee_percentage" label="Fee (% of the loan)" type="number" step="0.01" id="application_fee_percentage" />
                    </div>
                    <div class="wide align-items-center flex-wrap" style="display: none; gap: 6px 16px;" id="laf_line" aria-live="polite">
                        <span>LAF needed: <strong id="laf_needed"></strong></span>
                        <span>Client has: <strong id="laf_has"></strong></span>
                        <span id="laf_state"></span>
                        <button type="button" class="ui-btn ui-btn-sm" id="laf_pay" data-bs-toggle="modal" data-bs-target="#payLafModal">Record LAF Payment</button>
                    </div>
                    <x-field name="start_date" label="Start date" type="date" id="start_date" required />
                    <x-field name="end_date" label="End date" type="date" id="end_date" readonly tabindex="-1" hint="Filled in from the start date and loan term" />
                    <div class="wide ui-note mb-0" id="repayment_preview" aria-live="polite" hidden></div>
                </div>
                <div class="ui-form-actions">
                    <button type="submit" class="ui-btn ui-btn-primary">Save and Continue <i class="fas fa-arrow-right"></i></button>
                </div>
            </form>

            {{-- Saved by the script below without leaving the page, so the loan form keeps what was typed --}}
            <x-modal id="payLafModal" title="Record LAF Payment" :subtitle="$client->name.' '.$client->lname" :action="route('payLaf', $client->id)" submit="Record Payment">
                <x-field name="amount_paid" label="Amount paid (Ksh)" type="number" step="0.01" min="0.01" id="laf_amount" hint="Record it only once the money is received" required />
                <x-field name="payment_date" label="Payment date" type="date" id="laf_date" :value="now('Africa/Nairobi')->toDateString()" required />
                <p class="wide ui-error mb-0" id="laf_error" role="alert" hidden></p>
            </x-modal>

            @php
                // isDirty: the client's own changes are applied on top of the stored product
                $productRules = $products->mapWithKeys(fn ($p) => [$p->id => $p->rulesSnapshot() + ['frequencies' => array_intersect_key(\App\Models\Loan::FREQUENCIES, array_flip($p->frequencies())), 'summary' => [
                    ...($p->isDirty() ? ['Some rules are changed for this client'] : []),
                    'Fee: '.$p->feeLabel(),
                    'Amount: '.$p->amountLabel(),
                    'Interest: '.$p->interestLabel(),
                    'Term: '.($p->period_max ? 'up to '.$p->period_max.' months' : 'any'),
                    'Repaid: '.$p->frequencyLabel(),
                    'Needed: '.(implode(', ', $p->requirementLabels()) ?: 'nothing extra'),
                ]]]);
            @endphp
            <script>
                var products = {{ Js::from($productRules) }};

                // Show the chosen product's rules and limit the fields to them. The server checks them again.
                function applyProduct() {
                    var product = products[document.getElementById('loan_product_id').value];
                    var limit = function (id, min, max) {
                        var input = document.getElementById(id);
                        input.min = min;
                        if (max === null) input.removeAttribute('max'); else input.max = max;
                        return input;
                    };
                    limit('amount', product.amount_min, product.amount_max);

                    // Keep the frequency already chosen if this product allows it
                    var frequency = document.getElementById('repayment_frequency');
                    var chosen = frequency.value || {{ Js::from(old('repayment_frequency')) }};
                    frequency.textContent = '';
                    var keys = Object.keys(product.frequencies);
                    if (keys.length > 1) frequency.add(new Option('Choose…', ''));
                    keys.forEach(function (key) { frequency.add(new Option(product.frequencies[key], key, false, key === chosen)); });
                    limit('interest_rate', product.interest_min, product.interest_max);

                    var range = product.fee_min !== product.fee_max;
                    document.getElementById('fee_input_group').hidden = !range;
                    var fee = limit('application_fee_percentage', product.fee_min, product.fee_max);
                    fee.required = range;
                    fee.disabled = !range;

                    var summary = document.getElementById('product_summary');
                    summary.textContent = '';
                    product.summary.forEach(function (line) {
                        summary.appendChild(document.createElement('div')).textContent = line;
                    });
                    updateLaf();
                    updateTerm();
                }

                // LAF: what this loan needs against what the client has
                var lafBalance = {{ Js::from(round((float) $client->laf_balance, 2)) }};
                var lafShort = 0;
                var el = function (id) { return document.getElementById(id); };
                var ksh = function (n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

                function updateLaf() {
                    var product = products[el('loan_product_id').value];
                    var percent = product.fee_min !== product.fee_max ? el('application_fee_percentage').value : product.fee_min;
                    var needed = product.fee_type === 'standard' ? Math.round(el('amount').value * percent) / 100 : 0;
                    lafShort = Math.max(0, Math.round((needed - lafBalance) * 100) / 100);

                    el('laf_balance').textContent = ksh(lafBalance);
                    el('laf_line').style.display = needed > 0 ? 'flex' : 'none';
                    el('laf_needed').textContent = 'Ksh ' + ksh(needed);
                    el('laf_has').textContent = 'Ksh ' + ksh(lafBalance);
                    el('laf_state').className = 'ui-badge ' + (lafShort ? 'wait' : 'ok');
                    el('laf_state').textContent = lafShort ? 'Short by Ksh ' + ksh(lafShort) : 'LAF covered';
                    el('laf_pay').hidden = !lafShort;
                }

                // Date of payment number n. Months keep the start date's day, or use the month's last day if it is shorter.
                function dueDate(start, frequency, n) {
                    if (frequency !== 'monthly') {
                        return new Date(Date.UTC(start[0], start[1] - 1, start[2] + n * (frequency === 'weekly' ? 7 : 14)));
                    }
                    var lastDay = new Date(Date.UTC(start[0], start[1] + n, 0)).getUTCDate();
                    return new Date(Date.UTC(start[0], start[1] - 1 + n, Math.min(start[2], lastDay)));
                }

                // The term's unit and limit, the end date and the payments. The server works them out again.
                function updateTerm() {
                    var product = products[el('loan_product_id').value];
                    var frequency = el('repayment_frequency').value;
                    var units = { weekly: 'Loan term (weeks)', biweekly: 'Number of payments (one every 2 weeks)', monthly: 'Loan term (months)' };
                    document.querySelector('label[for="period"]').firstChild.textContent = (units[frequency] || 'Loan term') + ' ';

                    var start = el('start_date').value.split('-').map(Number);
                    var hasStart = start.length === 3;
                    if (!hasStart) { var today = new Date(); start = [today.getFullYear(), today.getMonth() + 1, today.getDate()]; }

                    var max = 600;
                    if (frequency && product.period_max) {
                        var days = (dueDate(start, 'monthly', product.period_max) - dueDate(start, 'monthly', 0)) / 86400000;
                        max = frequency === 'monthly' ? product.period_max : Math.floor(days / (frequency === 'weekly' ? 7 : 14));
                    }
                    el('period').max = max;

                    var count = Number(el('period').value);
                    var ready = frequency && Number.isInteger(count) && count >= 1 && count <= 600;
                    el('end_date').value = ready && hasStart ? dueDate(start, frequency, count).toISOString().slice(0, 10) : '';

                    // Same split as Loan::splitInstalments, in cents
                    var principal = Math.round(el('amount').value * 100);
                    var rate = el('interest_rate').value;
                    el('repayment_preview').hidden = !(ready && principal > 0 && rate !== '');
                    if (el('repayment_preview').hidden) return;
                    var interest = Math.round(el('amount').value * rate);
                    var total = principal + interest;
                    var each = function (sum) { return count === 1 ? sum : Math.min(Math.round(sum / count), Math.floor(sum / (count - 1))); };
                    var payment = each(total);
                    var interestPart = Math.min(each(interest), payment);
                    if ((payment - interestPart) * (count - 1) > principal) {
                        interestPart = Math.floor(interest / count);
                        payment = Math.floor(principal / count) + interestPart;
                    }
                    var last = total - payment * (count - 1);
                    var names = { weekly: 'weekly ', biweekly: '', monthly: 'monthly ' };
                    var money = function (cents) { return ksh(cents / 100); };
                    el('repayment_preview').textContent = count + ' ' + names[frequency] + (count === 1 ? 'payment' : 'payments') + (frequency === 'biweekly' && count > 1 ? ', one every 2 weeks,' : '') + ' of Ksh ' + money(payment)
                        + ' (loan ' + money(payment - interestPart) + ' + interest ' + money(interestPart) + ')'
                        + (last !== payment ? ', the last one Ksh ' + money(last) : '')
                        + '. Total: Ksh ' + money(total) + ' = loan ' + money(principal) + ' + interest ' + money(interest) + '.'
                        + (product.insurance_percentage > 0 ? ' Insurance to pay before approval: Ksh ' + money(Math.round(el('amount').value * product.insurance_percentage)) + '.' : '');
                }

                ['amount', 'application_fee_percentage'].forEach(function (id) { el(id).addEventListener('input', updateLaf); });
                ['start_date', 'period', 'repayment_frequency', 'amount', 'interest_rate'].forEach(function (id) { el(id).addEventListener('input', updateTerm); });
                // The browser may put typed values back when returning to this page
                window.addEventListener('pageshow', applyProduct);

                el('payLafModal').addEventListener('show.bs.modal', function () {
                    el('laf_amount').value = lafShort.toFixed(2);
                    el('laf_error').hidden = true;
                });

                // Not enough LAF: offer to record it instead of sending a form that will be refused
                el('loan_form').addEventListener('submit', function (e) {
                    if (!lafShort) return;
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(el('payLafModal')).show();
                });

                el('payLafModal').querySelector('form').addEventListener('submit', async function (e) {
                    e.preventDefault();
                    var button = this.querySelector('[type="submit"]');
                    if (button.disabled) return;
                    button.disabled = true;
                    el('laf_error').hidden = true;
                    var problem = null;
                    try {
                        var response = await fetch(this.action, { method: 'POST', body: new FormData(this), headers: { Accept: 'application/json' } });
                        var data = await response.json();
                        if (response.ok) {
                            lafBalance = data.laf_balance;
                        } else if (response.status === 422) {
                            problem = Object.values(data.errors)[0][0];
                        } else if (response.status === 401 || response.status === 419) {
                            problem = 'The payment was not saved because you were signed out. Reload the page and sign in again.';
                        } else {
                            throw new Error(response.status);
                        }
                    } catch (error) {
                        problem = 'Could not confirm that the payment was saved. Check the client\'s LAF balance before trying again.';
                    }
                    button.disabled = false;
                    if (problem) {
                        el('laf_error').textContent = problem;
                        el('laf_error').hidden = false;
                        return;
                    }
                    updateLaf();
                    bootstrap.Modal.getOrCreateInstance(el('payLafModal')).hide();
                });

                applyProduct();
            </script>
            @endif
        </div>
    </div>
@endsection
