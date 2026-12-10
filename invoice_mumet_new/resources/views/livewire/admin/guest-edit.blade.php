@php
    $input = fn (string $field) => 'w-full rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200">
        <h3 class="text-lg font-semibold text-slate-900">Guest Registration Information</h3>
    </div>

    <form wire:submit="update" class="p-6">
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="date" class="block text-sm font-medium text-slate-700 mb-1">Date <span class="text-red-500">*</span></label>
                    <input type="date" id="date" wire:model="date" class="{{ $input('date') }}">
                    @error('date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="time" class="block text-sm font-medium text-slate-700 mb-1">Time <span class="text-red-500">*</span></label>
                    <input type="text" id="time" wire:model="time" placeholder="HH:MM" class="{{ $input('time') }}">
                    @error('time') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Register By (Karyawan) <span class="text-red-500">*</span></label>
                <x-searchable-select wire:model="register" :options="$karyawanOptions" placeholder="-- Pilih Karyawan --" :invalid="$errors->has('register')" />
                @error('register') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="company" class="block text-sm font-medium text-slate-700 mb-1">Company <span class="text-red-500">*</span></label>
                <input type="text" id="company" wire:model="company" class="{{ $input('company') }}">
                @error('company') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="total_person" class="block text-sm font-medium text-slate-700 mb-1">Total Person <span class="text-red-500">*</span></label>
                <input type="number" id="total_person" wire:model="total_person" min="1" class="{{ $input('total_person') }}">
                @error('total_person') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="purpose" class="block text-sm font-medium text-slate-700 mb-1">Purpose <span class="text-red-500">*</span></label>
                <textarea id="purpose" wire:model="purpose" rows="3" class="{{ $input('purpose') }}"></textarea>
                @error('purpose') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Genba <span class="text-red-500">*</span></label>
                <div class="flex gap-6 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="radio" wire:model="genba" value="yes" class="text-[#364e4c] focus:ring-[#364e4c]"> Yes
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="radio" wire:model="genba" value="no" class="text-[#364e4c] focus:ring-[#364e4c]"> No
                    </label>
                </div>
                @error('genba') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="bg-slate-50 p-4 rounded-lg">
                <h4 class="text-sm font-semibold text-slate-700 mb-2">Check In/Out Information</h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-slate-600">Check In:</span>
                        <span class="font-medium text-slate-900">{{ $guest->check_in?->format('d/m/Y H:i') ?? 'Not checked in' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-600">Check Out:</span>
                        <span class="font-medium text-slate-900">{{ $guest->check_out?->format('d/m/Y H:i') ?? 'Not checked out' }}</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-2">* Check in/out times are set automatically and cannot be edited here.</p>
            </div>
        </div>

        <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-slate-200">
            <a href="{{ route('admin.guests.index') }}" wire:navigate
               class="px-4 py-2 border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="update"
                    class="px-4 py-2 bg-[#364e4c] text-white rounded-lg hover:bg-[#2d403e] transition disabled:opacity-60">
                <span wire:loading.remove wire:target="update">Update Guest Registration</span>
                <span wire:loading wire:target="update">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
