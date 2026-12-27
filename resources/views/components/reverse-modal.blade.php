{{-- Asks for the reason before reversing a payment. Open it with a button whose data-bs-target is this id. --}}
@props(['id', 'action', 'subtitle', 'title' => 'Reverse this payment?'])

<x-modal :id="$id" :title="$title" :subtitle="$subtitle" :action="$action" submit="Reverse Payment">
    <p class="wide mb-0">{{ $slot }} The entry stays on record, marked as reversed.</p>
    <x-field name="reversal_reason" :id="$id.'Reason'" label="Reason" type="textarea" rows="2" maxlength="500" placeholder="e.g. Recorded on the wrong loan" wide required />
</x-modal>
