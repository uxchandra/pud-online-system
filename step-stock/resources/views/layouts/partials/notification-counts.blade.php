{{-- Badge jumlah permintaan di sidebar (dipakai layout Stisla & Tabler) --}}
@auth
@if (auth()->check() && auth()->user()->role && in_array(auth()->user()->role->role, ['superadmin', 'kepala gudang', 'admin gudang', 'admin divisi', 'kepala divisi']))
<script>
  // Function untuk fetch notification counts
  function fetchNotificationCounts() {
      $.ajax({
          url: '{{ route("orders.notification-counts") }}',
          method: 'GET',
          success: function(response) {
              // Update badge untuk Transaksi Out - Permintaan Barang
              if (response.pb_out_count > 0) {
                  $('#pbOutBadge').text(response.pb_out_count).show();
                  $('#totalTransaksiOutBadge').text(response.pb_out_count).show();
              } else {
                  $('#pbOutBadge').hide();
                  $('#totalTransaksiOutBadge').hide();
              }

              // Update badge untuk Transaksi In - Permintaan Barang
              if (response.pb_in_count > 0) {
                  $('#pbInBadge').text(response.pb_in_count).show();
                  $('#totalTransaksiInBadge').text(response.pb_in_count).show();
              } else {
                  $('#pbInBadge').hide();
                  $('#totalTransaksiInBadge').hide();
              }

              // Update badge untuk Admin Divisi / Kepala Divisi - Permintaan Barang
              if (response.pb_out_count > 0) {
                  $('#pbDivisionBadge').text(response.pb_out_count).show();
              } else {
                  $('#pbDivisionBadge').hide();
              }
          },
          error: function(xhr, status, error) {
              console.error('Error fetching notification counts:', error);
          }
      });
  }

  // Jalankan saat halaman load
  $(document).ready(function() {
      fetchNotificationCounts();

      // Auto refresh setiap 30 detik (cukup sekali, script ini jalan ulang tiap wire:navigate)
      if (!window.notificationCountsInterval) {
          window.notificationCountsInterval = setInterval(fetchNotificationCounts, 30000);
      }
  });
</script>
@endif
@endauth
