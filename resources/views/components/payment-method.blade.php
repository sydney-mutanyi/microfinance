{{--
    How a repayment was made. $id keeps the fields apart when a page has several forms; $returned says
    whether this is the form that came back with mistakes.
--}}
@props(['id', 'returned' => true])

<div class="ui-field">
    <label class="ui-label" for="{{ $id }}Method">Paid by <span class="ui-req" aria-hidden="true">*</span></label>
    <select id="{{ $id }}Method" name="payment_method" class="ui-input" required>
        <option value="">Select method</option>
        @foreach (\App\Models\LoanPayment::METHODS as $key => $label)
            <option value="{{ $key }}" @selected($returned && old('payment_method') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($returned) @error('payment_method')<span class="ui-error">{{ $message }}</span>@enderror @endif
</div>
<div class="ui-field">
    <label class="ui-label" for="{{ $id }}Reference">Reference</label>
    <input type="text" id="{{ $id }}Reference" name="payment_reference" class="ui-input" maxlength="100" value="{{ $returned ? old('payment_reference') : '' }}">
    <p class="ui-hint">M-Pesa code, bank or cheque number. Not needed for cash.</p>
    @if ($returned) @error('payment_reference')<span class="ui-error">{{ $message }}</span>@enderror @endif
</div>
