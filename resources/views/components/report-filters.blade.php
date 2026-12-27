{{-- Dates and search above a report. $filters: search, start_date, end_date and the choice named by $by, which is kept. --}}
@props(['route', 'filters', 'placeholder', 'by' => 'type'])

@php use App\Support\ReportPeriod; @endphp
<div class="premium-card ui-report-bar">
    <form method="GET" action="{{ route($route) }}" class="ui-filters">
        <nav class="ui-segments" aria-label="Quick dates">
            @foreach (ReportPeriod::quick() as $label => [$from, $to])
                <a href="{{ ReportPeriod::link($route, ['start_date' => $from, 'end_date' => $to] + $filters) }}" @if ($from === $filters['start_date'] && $to === $filters['end_date']) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="ui-dates">
            <label for="start_date">From</label>
            <input type="date" id="start_date" class="ui-input" name="start_date" value="{{ $filters['start_date'] }}">
            <label for="end_date">To</label>
            <input type="date" id="end_date" class="ui-input" name="end_date" value="{{ $filters['end_date'] }}">
        </div>
        <div class="ui-report-find">
            <label for="search" class="ui-sr">Search</label>
            <input type="search" id="search" class="ui-input" name="search" value="{{ $filters['search'] }}" placeholder="{{ $placeholder }}">
            @if ($filters[$by])<input type="hidden" name="{{ $by }}" value="{{ $filters[$by] }}">@endif
            <button type="submit" class="ui-btn ui-btn-primary">Apply</button>
            @if (array_filter($filters))
                <a class="ui-btn" href="{{ route($route) }}">Clear</a>
            @endif
        </div>
    </form>
</div>
