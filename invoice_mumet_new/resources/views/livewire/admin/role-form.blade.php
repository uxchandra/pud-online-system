@php
    $input = fn (string $field) => 'w-full rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div>
    <x-form-card title="Informasi Role" :submit-label="$role ? 'Update Role' : 'Simpan Role'"
                 :cancel-url="route('admin.roles.index')">
        <x-form-field label="Nama Role" for="name" required error="name" hint="Contoh: admin, supplier, security, reception">
            <input type="text" id="name" wire:model="name" class="{{ $input('name') }}">
        </x-form-field>

        <x-form-field label="Deskripsi" for="description" error="description">
            <textarea id="description" wire:model="description" rows="3" class="{{ $input('description') }}"></textarea>
        </x-form-field>
    </x-form-card>
</div>
