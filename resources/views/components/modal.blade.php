{{--
    Pop-up form. The buttons stay visible while long forms scroll.
    $size: '' (500px), 'modal-lg' (800px). If the form comes back with mistakes, ui.js opens it again.
--}}
@props(['id', 'title', 'action', 'subtitle' => null, 'size' => '', 'submit' => 'Save'])

@php $returned = $errors->any() && old('_modal') === $id; @endphp
<div class="modal fade ui-modal" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Title" aria-hidden="true" data-bs-backdrop="static" @if ($returned) data-open @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $size }}">
        <form method="POST" action="{{ $action }}" {{ $attributes->class('modal-content') }}>
            @csrf
            <input type="hidden" name="_modal" value="{{ $id }}">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="{{ $id }}Title">{{ $title }}</h2>
                    @if ($subtitle)<p class="modal-subtitle">{{ $subtitle }}</p>@endif
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="ui-form-grid">{{ $slot }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ui-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="ui-btn ui-btn-primary">{{ $submit }}</button>
            </div>
        </form>
    </div>
</div>
