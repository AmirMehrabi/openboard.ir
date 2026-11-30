@props(['name', 'type' => 'text', 'value' => null])
<label class="block">
    {{ __('board.'.$name) }}
    <input name="{{ $name }}" type="{{ $type }}" value="{{ is_scalar($value) ? $value : '' }}" {{ $attributes->class('block w-full border border-slate-400 px-2 py-1') }}>
</label>
@error($name)<p class="text-xs text-red-700">{{ $message }}</p>@enderror
