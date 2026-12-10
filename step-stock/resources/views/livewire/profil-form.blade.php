<div>
    <x-ui.page-header judul="Profil Saya" pretitle="Akun" />

    <div class="row row-cards">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center py-4">
                    <span class="avatar avatar-xl bg-primary-lt mb-3">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <h3 class="mb-0">{{ $user->name }}</h3>
                    <div class="text-secondary">{{ $user->username }}</div>
                    <div class="mt-3"><span class="badge bg-blue-lt text-capitalize">{{ $user->role->role ?? '-' }}</span></div>
                    @php
                        $dept = $user->userDepartments->isNotEmpty()
                            ? $user->userDepartments->map(fn ($ud) => $ud->department?->kode)->filter()
                            : collect([$user->department?->kode])->filter();
                    @endphp
                    @if ($dept->isNotEmpty())
                        <div class="mt-2">
                            @foreach ($dept as $kode)
                                <span class="badge bg-secondary-lt">{{ $kode }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <form class="card mb-3" wire:submit="simpanNama">
                <div class="card-header"><h3 class="card-title">Informasi Akun</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" value="{{ $user->username }}" disabled>
                        <div class="form-hint">Username hanya bisa diubah oleh superadmin.</div>
                    </div>
                    <div>
                        <label class="form-label required">Nama</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpanNama">Simpan</button>
                </div>
            </form>

            <form class="card" wire:submit="simpanPassword">
                <div class="card-header"><h3 class="card-title">Ganti Password</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Password Lama</label>
                        <input type="password" class="form-control @error('password_lama') is-invalid @enderror" wire:model="password_lama" autocomplete="current-password">
                        @error('password_lama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required">Password Baru</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" wire:model="password" autocomplete="new-password">
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Ulangi Password Baru</label>
                            <input type="password" class="form-control" wire:model="password_confirmation" autocomplete="new-password">
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpanPassword">Ganti Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

@script
<script>
    $wire.on('profil-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
