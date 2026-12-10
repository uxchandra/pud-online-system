@php
    $input = fn (string $field) => 'w-full rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div>
    <x-form-card title="Informasi Department" :submit-label="$department ? 'Update Department' : 'Simpan Department'"
                 :cancel-url="route('admin.departments.index')">
        <x-form-field label="Nama Department" for="name" required error="name">
            <input type="text" id="name" wire:model="name" class="{{ $input('name') }}">
        </x-form-field>

        <x-form-field label="Kode" for="code" required error="code">
            <input type="text" id="code" wire:model="code" class="{{ $input('code') }}">
        </x-form-field>

        <x-form-field label="Deskripsi" for="description" error="description">
            <textarea id="description" wire:model="description" rows="3" class="{{ $input('description') }}"></textarea>
        </x-form-field>

        <x-form-field label="Nama Pejabat" for="nama_pejabat" error="nama_pejabat">
            <input type="text" id="nama_pejabat" wire:model="nama_pejabat" placeholder="Contoh: Yamada Y" class="{{ $input('nama_pejabat') }}">
            <p class="text-xs text-slate-500 mt-1">Kepala department, tanda tangan di kolom "Checked by" dokumen PO warehouse.</p>
        </x-form-field>

        <x-form-field label="Jabatan" for="jabatan" error="jabatan">
            <input type="text" id="jabatan" wire:model="jabatan" list="daftar-jabatan" placeholder="Contoh: General Manager" class="{{ $input('jabatan') }}">
            <datalist id="daftar-jabatan">
                <option value="President Director"><option value="Director"><option value="General Manager"><option value="Manager"><option value="Ast. Manager">
            </datalist>
        </x-form-field>

        <x-form-field label="Status" required error="is_active">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" wire:model="is_active" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]"> Active
            </label>
        </x-form-field>
    </x-form-card>
</div>
