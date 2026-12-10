@php
    $inputClass = 'w-full border-gray-300 rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
    $pageIds = $companies->pluck('id')->map(fn ($id) => (string) $id)->all();
    $allPageSelected = $pageIds && ! array_diff($pageIds, $selected);
@endphp

<div>
    {{-- Toolbar: per page, filter kategori, pencarian --}}
    <div class="mb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="companyPerPage" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <select wire:model.live="categoryId" class="border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <div class="relative w-full sm:w-80">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </svg>
                <input type="text" wire:model.live.debounce.350ms="search" placeholder="Cari nama / email / phone / NPWP..."
                       class="pl-9 pr-9 py-2 border-gray-300 rounded-md shadow-sm text-sm w-full focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                <div wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2">
                    <svg class="w-4 h-4 text-slate-400 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Bar aksi massal (muncul saat ada baris dicentang) --}}
    @if($selected)
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg border border-[#364e4c]/30 bg-[#364e4c]/5 px-4 py-3 text-sm">
            <span class="font-semibold text-[#364e4c]">{{ count($selected) }} supplier dipilih</span>

            <div class="flex items-center gap-2">
                <select wire:model.live="bulkCategoryId" class="border-gray-300 rounded-md shadow-sm text-sm py-1.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                    <option value="">- Ubah kategori ke -</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="bulkCategory" @disabled($bulkCategoryId === '') wire:loading.attr="disabled"
                        class="px-3 py-1.5 rounded-md bg-[#364e4c] text-white font-medium hover:bg-[#2f4240] disabled:opacity-50">Terapkan</button>
            </div>

            <span class="hidden sm:block h-6 w-px bg-gray-300"></span>

            <button type="button" wire:click="bulkStatus(true)" wire:loading.attr="disabled"
                    class="px-3 py-1.5 rounded-md border border-green-600 text-green-700 font-medium hover:bg-green-50 disabled:opacity-50">Aktifkan</button>
            <button type="button" wire:click="bulkStatus(false)" wire:loading.attr="disabled"
                    class="px-3 py-1.5 rounded-md border border-gray-400 text-gray-700 font-medium hover:bg-gray-50 disabled:opacity-50">Nonaktifkan</button>
            <button type="button" wire:click="bulkDelete" wire:confirm="Hapus {{ count($selected) }} supplier terpilih?" wire:loading.attr="disabled"
                    class="px-3 py-1.5 rounded-md border border-red-500 text-red-600 font-medium hover:bg-red-50 disabled:opacity-50">Hapus</button>

            <span class="hidden sm:block h-6 w-px bg-gray-300"></span>

            <button type="button" wire:click="export" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-emerald-600 text-emerald-700 font-medium hover:bg-emerald-50 disabled:opacity-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Export Excel
            </button>

            <button type="button" wire:click="clearSelection" class="ml-auto text-gray-500 hover:text-gray-700">Batal</button>
        </div>
    @endif

    {{-- Tabel; agak transparan selama Livewire memuat data --}}
    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,categoryId,perPage,gotoPage,nextPage,previousPage,delete,bulkCategory,bulkStatus,bulkDelete" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">
                        <input type="checkbox" title="Pilih semua di halaman ini"
                               wire:click="toggleSelectPage(@js($pageIds))" @checked($allPageSelected) @disabled(! $pageIds)
                               class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                    </x-table.th>
                    <x-table.th>Nama</x-table.th>
                    <x-table.th>Kategori</x-table.th>
                    <x-table.th>Email</x-table.th>
                    <x-table.th>Phone</x-table.th>
                    <x-table.th>NPWP</x-table.th>
                    <x-table.th class="text-center">Users</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th class="w-28">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($companies as $company)
                <x-table.row wire:key="company-{{ $company->id }}" class="has-[:checked]:bg-[#364e4c]/5">
                    <x-table.td class="text-center">
                        <input type="checkbox" wire:model.live="selected" value="{{ $company->id }}"
                               class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $company->name }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $company->category->name ?? '-' }}</x-table.td>
                    <x-table.td>{{ $company->email ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $company->phone ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $company->npwp ?: '-' }}</x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $company->users_count }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-semibold">
                        @if($company->is_active)
                            <span class="text-green-700">Active</span>
                        @else
                            <span class="text-slate-500">Inactive</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center justify-start gap-0.5">
                            <x-icon-button wire:click="edit({{ $company->id }})" title="Edit">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </x-icon-button>
                            <x-icon-button wire:click="delete({{ $company->id }})" wire:confirm="Hapus supplier {{ $company->name }}?" variant="danger" title="Hapus">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </x-icon-button>
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="9" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' || $categoryId !== '' ? 'Tidak ada supplier yang cocok dengan pencarian' : 'Belum ada supplier' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($companies->hasPages())
        <div class="pt-4">
            {{ $companies->links() }}
        </div>
    @endif

    {{-- Modal Tambah / Edit Supplier --}}
    @if($showForm)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-on:keydown.escape.window="$wire.closeForm()">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-black/50" wire:click="closeForm"></div>
                <form wire:submit="save" class="relative bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center px-6 py-4 border-b border-slate-200 shrink-0">
                        <h3 class="text-lg font-semibold text-slate-900">{{ $editingId ? 'Edit Supplier' : 'Tambah Supplier' }}</h3>
                        <button type="button" wire:click="closeForm" class="text-slate-400 hover:text-slate-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Supplier <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="form.name" x-init="$el.focus()" @class([$inputClass, 'border-red-500' => $errors->has('form.name')])>
                            @error('form.name') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori</label>
                            <select wire:model="form.supplier_category_id" @class([$inputClass, 'border-red-500' => $errors->has('form.supplier_category_id')])>
                                <option value="">- Pilih Kategori -</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('form.supplier_category_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                            <input type="email" wire:model="form.email" @class([$inputClass, 'border-red-500' => $errors->has('form.email')])>
                            @error('form.email') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Telepon</label>
                            <input type="text" wire:model="form.phone" @class([$inputClass, 'border-red-500' => $errors->has('form.phone')])>
                            @error('form.phone') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">NPWP</label>
                            <input type="text" wire:model="form.npwp" @class([$inputClass, 'border-red-500' => $errors->has('form.npwp')])>
                            @error('form.npwp') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat</label>
                            <textarea wire:model="form.address" rows="2" @class([$inputClass, 'border-red-500' => $errors->has('form.address')])></textarea>
                            @error('form.address') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi</label>
                            <textarea wire:model="form.description" rows="2" @class([$inputClass, 'border-red-500' => $errors->has('form.description')])></textarea>
                            @error('form.description') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model="form.is_active" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                <span class="ml-2 text-sm text-gray-700">Active</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-200 shrink-0">
                        <button type="button" wire:click="closeForm" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-5 py-2 rounded-lg font-medium text-sm">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save" class="bg-[#364e4c] hover:bg-[#2f4240] disabled:opacity-60 text-white px-5 py-2 rounded-lg font-medium text-sm">
                            <span wire:loading.remove wire:target="save">Simpan</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Kelola Kategori --}}
    @if($showCategories)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-on:keydown.escape.window="$wire.set('showCategories', false)">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-black/50" wire:click="$set('showCategories', false)"></div>
                <div class="relative bg-white rounded-lg shadow-xl max-w-lg w-full p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Kelola Kategori Supplier</h3>

                    <form wire:submit="addCategory" class="flex gap-2 mb-1">
                        <input type="text" wire:model="newCategory" x-init="$el.focus()" placeholder="Nama kategori baru..."
                               class="flex-1 border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                        <button type="submit" wire:loading.attr="disabled" wire:target="addCategory" class="bg-[#364e4c] hover:bg-[#2f4240] disabled:opacity-60 text-white px-4 py-2 rounded-md font-medium text-sm">Tambah</button>
                    </form>
                    @error('newCategory') <p class="text-sm text-red-500">{{ $message }}</p> @enderror

                    <ul class="mt-4 divide-y divide-gray-200 border border-gray-200 rounded-md max-h-80 overflow-y-auto">
                        @forelse($categories as $category)
                            <li class="px-4 py-2 text-sm" wire:key="category-{{ $category->id }}">
                                @if($editingCategoryId === $category->id)
                                    <form wire:submit="updateCategory" class="flex gap-2">
                                        <input type="text" wire:model="editingCategoryName" x-init="$el.focus()"
                                               class="flex-1 border-gray-300 rounded-md shadow-sm text-sm py-1 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                        <button type="submit" class="text-[#364e4c] font-medium">Simpan</button>
                                        <button type="button" wire:click="$set('editingCategoryId', null)" class="text-gray-500">Batal</button>
                                    </form>
                                    @error('editingCategoryName') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                                @else
                                    <div class="flex items-center justify-between gap-3">
                                        <span>
                                            {{ $category->name }}
                                            <span class="text-xs text-gray-400">({{ $category->companies_count }} supplier)</span>
                                        </span>
                                        <div class="flex gap-3 shrink-0">
                                            <button type="button" wire:click="editCategory({{ $category->id }})" class="text-blue-600 hover:text-blue-900">Edit</button>
                                            <button type="button" wire:click="deleteCategory({{ $category->id }})" wire:confirm="Hapus kategori {{ $category->name }}?" class="text-red-600 hover:text-red-900">Delete</button>
                                        </div>
                                    </div>
                                @endif
                            </li>
                        @empty
                            <li class="px-4 py-3 text-sm text-gray-500 text-center">Belum ada kategori</li>
                        @endforelse
                    </ul>

                    <div class="mt-6 flex justify-end">
                        <button type="button" wire:click="$set('showCategories', false)" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md font-medium text-sm">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Import Excel --}}
    @if($showImport)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-on:keydown.escape.window="$wire.closeImport()">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-black/50" wire:click="closeImport"></div>
                <form wire:submit="import" class="relative bg-white rounded-lg shadow-xl max-w-lg w-full p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-3">Import Supplier dari Excel</h3>

                    <ol class="mb-4 list-decimal pl-5 text-sm text-gray-600 space-y-1">
                        <li>Centang supplier lalu klik <b>Export Excel</b>, atau
                            <button type="button" wire:click="downloadTemplate" class="text-[#364e4c] font-semibold underline hover:no-underline">download template kosong</button>.</li>
                        <li>Ubah / tambah baris di file tersebut (kolom <b>No</b> &amp; <b>Jumlah User</b> diabaikan).</li>
                        <li>Upload file di sini. Supplier dengan nama yang sama akan <b>diupdate</b>, nama baru akan <b>ditambahkan</b>.
                            Kategori yang belum ada otomatis dibuat. Status diisi <i>Active</i> / <i>Inactive</i>.</li>
                    </ol>

                    <input type="file" wire:model="importFile" accept=".xlsx,.xls"
                           class="block w-full text-sm text-gray-700 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-[#364e4c] file:text-white file:font-medium hover:file:bg-[#2f4240]">
                    <div wire:loading wire:target="importFile" class="mt-1 text-xs text-gray-500">Mengupload file...</div>
                    @error('importFile') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror

                    @if($importErrors)
                        <div class="mt-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            <p class="font-semibold mb-1">{{ count($importErrors) }} baris tidak diimport:</p>
                            <ul class="list-disc pl-5 space-y-0.5 max-h-48 overflow-y-auto">
                                @foreach($importErrors as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" wire:click="closeImport" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md font-medium text-sm">Tutup</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="import,importFile" class="bg-[#364e4c] hover:bg-[#2f4240] disabled:opacity-60 text-white px-4 py-2 rounded-md font-medium text-sm">
                            <span wire:loading.remove wire:target="import">Import</span>
                            <span wire:loading wire:target="import">Mengimport...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-toast />
</div>
