@php
    $input = fn (string $field) => 'w-full rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div>
    <x-form-card title="Informasi Karyawan" :submit-label="$karyawan ? 'Update Karyawan' : 'Simpan Karyawan'"
                 :cancel-url="route('admin.karyawan.index')">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-field label="NIK" for="nik" required error="nik">
                <input type="text" id="nik" wire:model="nik" class="{{ $input('nik') }}">
            </x-form-field>

            <x-form-field label="Nama" for="nama" required error="nama">
                <input type="text" id="nama" wire:model="nama" class="{{ $input('nama') }}">
            </x-form-field>
        </div>

        <x-form-field label="Department" required error="dept">
            <x-searchable-select wire:model="dept" :options="$departmentOptions" placeholder="-- Pilih Department --" :invalid="$errors->has('dept')" />
        </x-form-field>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-field label="Jabatan" for="jabatan" error="jabatan">
                <input type="text" id="jabatan" wire:model="jabatan" class="{{ $input('jabatan') }}">
            </x-form-field>

            <x-form-field label="Status" for="status" required error="status">
                <select id="status" wire:model="status" class="{{ $input('status') }}">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </x-form-field>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-form-field label="No. Polisi" for="nopol" error="nopol">
                <input type="text" id="nopol" wire:model="nopol" class="{{ $input('nopol') }}">
            </x-form-field>

            <x-form-field label="No. SIM" for="sim" error="sim">
                <input type="text" id="sim" wire:model="sim" class="{{ $input('sim') }}">
            </x-form-field>

            <x-form-field label="No. STNK" for="stnk" error="stnk">
                <input type="text" id="stnk" wire:model="stnk" class="{{ $input('stnk') }}">
            </x-form-field>
        </div>
    </x-form-card>
</div>
