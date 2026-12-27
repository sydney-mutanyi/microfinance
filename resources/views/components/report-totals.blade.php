{{--
    The total of a report and a box for each type. Click a box to see only that type; the bar is its share of the total.
    $items: type key => [label, total, count].
--}}
@props(['route', 'filters', 'items', 'title', 'total', 'count', 'noun'])

@php use App\Support\ReportPeriod; @endphp
<nav class="ui-totals" aria-label="{{ $title }} by type">
    <a class="ui-total" href="{{ ReportPeriod::link($route, ['type' => null] + $filters) }}" @if (!$filters['type']) aria-current="true" @endif>
        <span>{{ $title }}</span>
        <strong>Ksh {{ number_format($total, 2) }}</strong>
        <small>{{ ReportPeriod::text($filters['start_date'], $filters['end_date']) }} &middot; {{ $count }} {{ str($noun)->plural($count) }}</small>
    </a>
    <div class="ui-types">
        @foreach ($items as $key => $item)
            @php $share = $total > 0 ? $item['total'] / $total * 100 : 0; @endphp
            <a @class(['ui-type', 'is-zero' => !$item['count']]) href="{{ ReportPeriod::link($route, ['type' => $key] + $filters) }}" @if ((string) $filters['type'] === (string) $key) aria-current="true" @endif>
                <div class="ui-type-name"><span>{{ $item['label'] }}</span><span>{{ $share > 0 && $share < 1 ? '<1' : round($share) }}%</span></div>
                <div class="ui-type-amount">Ksh {{ number_format($item['total'], 2) }}</div>
                <div class="ui-type-bar" aria-hidden="true">@if ($share > 0)<i style="width: {{ max(1, round($share, 1)) }}%"></i>@endif</div>
            </a>
        @endforeach
    </div>
</nav>
