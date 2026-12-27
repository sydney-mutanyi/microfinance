{{-- One labelled form field. For type="select" the options go in the slot. Other attributes go on the input. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'wide' => false])

@php $id = $attributes->get('id', 'field-'.$name); @endphp
<div @class(['ui-field', 'wide' => $wide, 'has-error' => $errors->has($name)])>
    <label class="ui-label" for="{{ $id }}">{{ $label }}@if ($required) <span class="ui-req" aria-hidden="true">*</span>@endif</label>
    @if ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->except('id')->class('ui-input') }}>{{ $slot }}</select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->except('id')->class('ui-input') }}>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" @if ($type !== 'file') value="{{ old($name, $value) }}" @endif @required($required) {{ $attributes->except('id')->class('ui-input') }}>
    @endif
    @if ($hint)<p class="ui-hint">{{ $hint }}</p>@endif
    @error($name)<span class="ui-error">{{ $message }}</span>@enderror
</div>
