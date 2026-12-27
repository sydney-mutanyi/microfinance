{{-- Record of every requirement waived on a loan, withdrawn ones included. Shows nothing if there are none. --}}
@props(['loan'])

@php $waivers = $loan->waivers()->orderBy('id')->get(); @endphp
@if ($waivers->isNotEmpty())
<div class="premium-card">
    <div class="section-header">
        <h2 class="section-title">Waivers</h2>
    </div>
    <div class="table-container">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Requirement</th>
                    <th>Reason</th>
                    <th>Waived By</th>
                    <th>Date</th>
                    <th>Withdrawn</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($waivers as $waiver)
                    <tr>
                        <td class="strong">{{ $waiver->label }}</td>
                        <td>{{ $waiver->reason }}</td>
                        <td>{{ $waiver->created_by_name }}</td>
                        <td>{{ $waiver->created_at->format('M d, Y H:i') }}</td>
                        <td>{{ $waiver->withdrawn_at ? $waiver->withdrawn_at->format('M d, Y H:i').' by '.$waiver->withdrawn_by_name : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
