@props(['label', 'for' => null, 'required' => false, 'error' => null, 'hint' => null])

{{-- Label + input (slot) + pesan error validasi. error = nama field untuk @error. --}}
<div {{ $attributes }}>
    <label @if($for) for="{{ $for }}" @endif class="block text-sm font-medium text-slate-700 mb-1">
        {{ $label }} @if($required)<span class="text-red-500">*</span>@endif
    </label>
    {{ $slot }}
    @if($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if($error)
        @error($error) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @endif
</div>
