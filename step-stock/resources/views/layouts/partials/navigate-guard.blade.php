{{--
    Penjaga wire:navigate: hanya halaman yang terdaftar di config/navigasi.php yang dibuka tanpa reload.
    Halaman lain (print, dll) selalu dimuat ulang penuh, termasuk saat tombol Back/Forward.
    Variabel: $layout (kunci di config/navigasi.php, saat ini 'tabler').
--}}
<script>
  window.livewireNavigatePages = {{ Js::from(array_map('url', config("navigasi.$layout.halaman"))) }};
  window.livewireNavigatePrefixes = {{ Js::from(array_map('url', config("navigasi.$layout.awalan"))) }};

  document.addEventListener('livewire:navigate', function (event) {
    var url = new URL(event.detail.url, window.location.origin);

    // Halaman lama yang meng-include modal sebelum section content mengeluarkan HTML sebelum <!DOCTYPE>,
    // sehingga isi <head> (termasuk jQuery) jatuh ke <body>. Kalau dari halaman seperti itu, Livewire akan
    // memuat ulang jQuery dan plugin Bootstrap (modal dll) hilang, jadi pakai reload biasa.
    var headUtuh = !!document.head.querySelector('meta[name="csrf-token"]');

    var alamat = url.origin + url.pathname;
    var bolehNavigate = window.livewireNavigatePages.includes(alamat)
      || window.livewireNavigatePrefixes.some(function (prefix) { return alamat.indexOf(prefix) === 0; });

    if (!headUtuh || !bolehNavigate) {
      event.preventDefault();
      window.location.href = url.href;
    }
  });
</script>
