@php
    use App\Support\Menu;

    $user = auth()->user();
    $role = $user->role->role;
    $menu = Menu::untuk($role);
@endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/png">
  <title>@yield('title', 'Warehouse Management System')</title>

  {{-- Browser lama (mis. handheld scanner) dapat versi tanpa oklch/color-mix, lihat App\Support\BrowserLama --}}
  <link rel="stylesheet" href="{{ asset(\App\Support\BrowserLama::tablerCss()) }}">
  <link rel="stylesheet" href="{{ asset('assets/modules/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/vendor/select2/select2.min.css') }}">
  {{-- ?v= berubah tiap file diubah, supaya browser tidak memakai CSS lama dari cache setelah deploy --}}
  <link rel="stylesheet" href="{{ asset('assets/css/tabler-app.css') }}?v={{ filemtime(public_path('assets/css/tabler-app.css')) }}">

  <script src="{{ asset('assets/vendor/jquery/jquery-3.7.0.min.js') }}"></script>

  @stack('styles')
  @livewireStyles

  @include('layouts.partials.navigate-guard', ['layout' => 'tabler'])

  {{-- Terapkan status sidebar sebelum halaman digambar supaya tidak berkedip --}}
  <script>
    try {
      if (localStorage.getItem('sidebar') === 'ringkas') document.documentElement.setAttribute('data-sidebar', 'ringkas');
    } catch (e) {}
  </script>
</head>

<body>
  <div class="page">
    @if ($menu)
      {{-- Sidebar --}}
      <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
        <div class="container-fluid">
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
          </button>
          <div class="navbar-brand">
            <a href="/dashboard" class="d-flex align-items-center text-decoration-none">
              <img src="{{ asset('images/logo.png') }}" alt="Logo STEP" class="navbar-brand-image me-2">
              <span class="app-brand-text">WAREHOUSE</span>
            </a>
          </div>

          <div class="navbar-nav flex-row d-lg-none">
            <a href="{{ route('profile.edit') }}" class="nav-link px-2 text-white" title="Profil Saya" wire:navigate.hover>
              <span class="avatar avatar-sm rounded-circle bg-primary-lt">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            </a>
            <a href="#" class="nav-link px-2 text-white" title="Keluar" onclick="event.preventDefault(); konfirmasiKeluar();">
              <i class="fas fa-sign-out-alt"></i>
            </a>
          </div>

          <div class="collapse navbar-collapse" id="sidebar-menu">
            <ul class="navbar-nav pt-lg-3">
              @foreach ($menu as $item)
                @if (isset($item['judul']))
                  <li class="nav-item app-nav-heading">{{ $item['judul'] }}</li>
                @elseif (isset($item['items']))
                  @php $grupAktif = collect($item['items'])->contains(fn ($sub) => Menu::aktif($sub['url'])); @endphp
                  <li class="nav-item dropdown {{ $grupAktif ? 'active' : '' }}">
                    <a class="nav-link dropdown-toggle {{ $grupAktif ? 'show' : '' }}" href="#menu-{{ $item['id'] }}" data-bs-toggle="dropdown"
                       data-bs-auto-close="false" role="button" aria-expanded="{{ $grupAktif ? 'true' : 'false' }}">
                      <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="fas {{ $item['ikon'] }}"></i></span>
                      <span class="nav-link-title">{{ $item['label'] }}</span>
                      @isset($item['badge'])
                        <span id="{{ $item['badge'] }}" class="badge badge-sm bg-red text-red-fg ms-auto me-2" style="display: none;">0</span>
                      @endisset
                    </a>
                    <div class="dropdown-menu {{ $grupAktif ? 'show' : '' }}">
                      <div class="app-flyout-judul">{{ $item['label'] }}</div>
                      @foreach ($item['items'] as $sub)
                        <a class="dropdown-item {{ Menu::aktif($sub['url']) ? 'active' : '' }}" href="{{ $sub['url'] }}"
                           @if (in_array($sub['url'], config('navigasi.tabler.halaman'))) wire:navigate.hover @endif>
                          {{ $sub['label'] }}
                          @isset($sub['badge'])
                            <span id="{{ $sub['badge'] }}" class="badge badge-sm bg-blue text-blue-fg ms-auto" style="display: none;">0</span>
                          @endisset
                        </a>
                      @endforeach
                    </div>
                  </li>
                @else
                  <li class="nav-item {{ Menu::aktif($item['url']) ? 'active' : '' }}">
                    <a class="nav-link" href="{{ $item['url'] }}"
                       @if (in_array($item['url'], config('navigasi.tabler.halaman'))) wire:navigate.hover @endif>
                      <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="fas {{ $item['ikon'] }}"></i></span>
                      <span class="nav-link-title">{{ $item['label'] }}</span>
                      @isset($item['badge'])
                        <span id="{{ $item['badge'] }}" class="badge badge-sm bg-blue text-blue-fg ms-auto" style="display: none;">0</span>
                      @endisset
                    </a>
                  </li>
                @endif
              @endforeach
            </ul>
          </div>
        </div>
      </aside>
    @endif

    <div class="page-wrapper">
      {{-- Header atas: profil & keluar --}}
      <header class="navbar navbar-expand-md d-none d-lg-flex d-print-none">
        <div class="container-xl">
          @if ($menu)
            <button type="button" class="btn btn-ghost-secondary btn-icon" data-toggle-sidebar title="Ringkas/lebarkan sidebar" aria-label="Ringkas/lebarkan sidebar">
              <i class="fas fa-bars"></i>
            </button>
          @endif
          <div class="navbar-nav flex-row order-md-last ms-auto">
            <div class="nav-item dropdown">
              <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Menu pengguna">
                <span class="avatar avatar-sm rounded-circle bg-primary-lt">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="d-none d-xl-block ps-2">
                  <div>{{ $user->name }}</div>
                  <div class="mt-1 small text-secondary text-capitalize">{{ $role }}</div>
                </div>
              </a>
              <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                <a href="{{ route('profile.edit') }}" class="dropdown-item" wire:navigate.hover>
                  <i class="fas fa-user me-2"></i> Profil Saya
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item text-danger" onclick="event.preventDefault(); konfirmasiKeluar();">
                  <i class="fas fa-sign-out-alt me-2"></i> Keluar
                </a>
              </div>
            </div>
          </div>
        </div>
      </header>
      <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>

      <div class="page-body mt-3">
        <div class="container-xl">
          @yield('content')
        </div>
      </div>

      <footer class="footer footer-transparent d-print-none">
        <div class="container-xl text-secondary small">Copyright STEP &copy; {{ date('Y') }}</div>
      </footer>
    </div>
  </div>

  {{-- data-navigate-once: library cukup dimuat sekali, tidak dijalankan ulang saat pindah halaman lewat wire:navigate --}}
  <script src="{{ asset('assets/vendor/tabler-1.6.1/tabler.min.js') }}" data-navigate-once></script>
  <script src="{{ asset('assets/vendor/sweetalert2/sweetalert2.all.min.js') }}" data-navigate-once></script>
  <script src="{{ asset('assets/vendor/select2/select2.min.js') }}" data-navigate-once></script>
  @include('sweetalert::alert')

  {{-- Sidebar akordeon: membuka satu grup menu menutup grup lain yang sedang terbuka.
       Listener dipasang di document (tidak ikut diganti saat wire:navigate), jadi cukup sekali. --}}
  <script data-navigate-once>
    document.addEventListener('show.bs.dropdown', function (event) {
      var toggle = event.target;
      if (!toggle.closest('#sidebar-menu')) return;

      document.querySelectorAll('#sidebar-menu .dropdown-toggle.show').forEach(function (lain) {
        if (lain !== toggle) tabler.Dropdown.getOrCreateInstance(lain).hide();
      });
    });

    // Tombol sidebar ringkas/lebar (layar lebar). Status disimpan di localStorage dan
    // diterapkan lagi setelah wire:navigate untuk jaga-jaga atribut <html> ikut tertimpa.
    function terapkanSidebar(ringkas) {
      if (ringkas) document.documentElement.setAttribute('data-sidebar', 'ringkas');
      else document.documentElement.removeAttribute('data-sidebar');
    }

    document.addEventListener('click', function (event) {
      if (!event.target.closest('[data-toggle-sidebar]')) return;

      var ringkas = document.documentElement.getAttribute('data-sidebar') !== 'ringkas';
      terapkanSidebar(ringkas);
      try { localStorage.setItem('sidebar', ringkas ? 'ringkas' : 'lebar'); } catch (e) {}
    });

    document.addEventListener('livewire:navigated', function () {
      var ringkas = false;
      try { ringkas = localStorage.getItem('sidebar') === 'ringkas'; } catch (e) {}
      terapkanSidebar(ringkas);
    });

    // Mode ringkas: flyout (label/submenu) diletakkan sejajar item menu yang sedang di-hover
    document.addEventListener('mouseover', function (event) {
      if (document.documentElement.getAttribute('data-sidebar') !== 'ringkas') return;
      var item = event.target.closest('#sidebar-menu .nav-item');
      if (!item || item.contains(event.relatedTarget)) return;

      item.style.setProperty('--flyout-top', item.getBoundingClientRect().top + 'px');
    });
  </script>

  <script>
    // Dialog standar untuk semua halaman Tabler. konfirmasi*() menghasilkan Promise<boolean>.
    window.konfirmasi = function (opsi) {
      return Swal.fire(Object.assign({
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Lanjutkan',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#066fd1',
        reverseButtons: true
      }, opsi)).then(function (hasil) { return hasil.isConfirmed; });
    };

    window.konfirmasiHapus = function (judul, teks) {
      return konfirmasi({
        icon: 'warning',
        title: judul || 'Hapus data ini?',
        text: teks || 'Data yang dihapus tidak bisa dikembalikan.',
        confirmButtonText: 'Ya, Hapus',
        confirmButtonColor: '#d63939'
      });
    };

    // Sukses/info menutup sendiri; peringatan & error perlu ditutup manual
    // Perbesar gambar barang (klik thumbnail)
    window.previewGambarBarang = function (src) {
      Swal.fire({
        imageUrl: src,
        imageAlt: 'Gambar barang',
        showConfirmButton: false,
        showCloseButton: true,
        width: 'auto',
        customClass: { image: 'img-fluid' },
        backdrop: 'rgba(0,0,0,0.8)'
      });
    };

    window.notifikasi = function (icon, pesan, judul) {
      var otomatis = icon === 'success' || icon === 'info';
      return Swal.fire({
        icon: icon,
        title: judul || ({ success: 'Berhasil', error: 'Gagal', warning: 'Perhatian', info: 'Info' }[icon] || ''),
        text: pesan,
        showConfirmButton: !otomatis,
        confirmButtonColor: '#066fd1',
        timer: otomatis ? 2000 : undefined
      });
    };

    function konfirmasiKeluar() {
      Swal.fire({
        title: 'Konfirmasi Keluar',
        text: 'Apakah Anda yakin ingin keluar?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d63939',
        confirmButtonText: 'Ya, Keluar',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) document.getElementById('logout-form').submit();
      });
    }
  </script>

  {{-- Pesan dari redirect controller (->with('success'|'error'|'warning')) --}}
  @foreach (['success', 'error', 'warning'] as $jenisFlash)
    @if (session()->has($jenisFlash) && is_string(session($jenisFlash)))
      <script>notifikasi(@js($jenisFlash), @js(session($jenisFlash)));</script>
      @break
    @endif
  @endforeach

  @stack('scripts')

  @include('layouts.partials.notification-counts')

  @livewireScripts
</body>
</html>
