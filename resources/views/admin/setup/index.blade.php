{{-- Simple name list used for client groups and expense types. Each row is edited in place. --}}
@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <div class="premium-card narrow">
        <h1 class="ui-sr">{{ $title }}</h1>
        <form method="POST" action="{{ route($routes . '.store') }}" class="d-flex flex-wrap align-items-end mb-3" style="gap: 8px;">
            @csrf
            <div style="flex: 1 1 200px;">
                <label class="ui-label" for="new-name">New {{ $singular }}</label>
                <input class="ui-input" id="new-name" name="name" maxlength="255" required value="{{ old('_row') ? '' : old('name') }}">
            </div>
            @if ($hasDescription)
                <div style="flex: 1 1 200px;">
                    <label class="ui-label" for="new-description">Description (optional)</label>
                    <input class="ui-input" id="new-description" name="description" maxlength="255" value="{{ old('_row') ? '' : old('description') }}">
                </div>
            @endif
            <button type="submit" class="ui-btn ui-btn-primary">Add {{ $singular }}</button>
        </form>

        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        @if ($hasDescription)<th>Description</th>@endif
                        <th>{{ $usedBy }}</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php $returned = old('_row') == $item->id; @endphp
                        <tr>
                            <td><input class="ui-input" form="edit-{{ $item->id }}" name="name" maxlength="255" required aria-label="Name of {{ $item->name }}" value="{{ $returned ? old('name') : $item->name }}"></td>
                            @if ($hasDescription)
                                <td><input class="ui-input" form="edit-{{ $item->id }}" name="description" maxlength="255" aria-label="Description of {{ $item->name }}" value="{{ $returned ? old('description') : $item->description }}"></td>
                            @endif
                            <td>{{ $item->used_count }}</td>
                            <td class="actions">
                                <div class="row-actions">
                                    <form id="edit-{{ $item->id }}" method="POST" action="{{ route($routes . '.update', $item) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="_row" value="{{ $item->id }}">
                                        <button type="submit" class="ui-btn ui-btn-sm">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route($routes . '.destroy', $item) }}" data-danger
                                        data-confirm="&quot;{{ $item->name }}&quot; will be removed from the list." data-confirm-title="Delete this {{ $singular }}?" data-confirm-button="Delete">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ui-btn ui-btn-sm ui-btn-quiet-danger" @disabled($item->used_count) @if ($item->used_count) title="In use, so it cannot be deleted" @endif>Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Nothing here yet. Add the first {{ $singular }} above.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
