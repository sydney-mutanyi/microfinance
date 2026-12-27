{{-- Coloured status label. A status without a colour here (draft, closed) is shown in grey. --}}
@props(['value'])

<span @class(['ui-badge',
    'ok' => in_array(strtolower($value), ['approved', 'paid', 'active']),
    'wait' => in_array(strtolower($value), ['pending', 'partial']),
    'bad' => in_array(strtolower($value), ['rejected', 'inactive']),
])>{{ ucfirst($value) }}</span>
