// Dropdown & scroll sidebar. Dipisah dari layout supaya saat wire:navigate
// tetap dijalankan setelah scripts.js (Stisla), sama seperti saat reload biasa.
$(document).ready(function() {
    $('[data-toggle="sidebar"]').on('click', function() {
        // Close all dropdown menus when sidebar is toggled
        $('.sidebar-menu .dropdown-menu').slideUp(300).removeClass('show');
        $('.sidebar-menu .has-dropdown').removeClass('expanded');
        localStorage.removeItem('openDropdown');
    });

    var sidebar = $('.main-sidebar');

    // Posisi scroll awal dipulihkan oleh script inline di layout.
    // Simpan posisi scroll saat sebelum berpindah halaman
    sidebar.on('scroll', function() {
        localStorage.setItem('sidebarScroll', sidebar.scrollTop());
    });

    // Hentikan event Stisla untuk dropdown
    $('.sidebar-menu .has-dropdown').off('click.stisla').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var $this = $(this);
        var $dropdownMenu = $this.next('.dropdown-menu');
        var $dropdown = $this.closest('.dropdown');
        var dropdownId = $dropdown.attr('id');
        var isOpen = $dropdownMenu.hasClass('show');

        // Tutup semua dropdown lain
        $('.sidebar-menu .dropdown-menu').not($dropdownMenu).slideUp(300).removeClass('show');
        $('.sidebar-menu .has-dropdown').not($this).removeClass('active');

        // Toggle dropdown yang diklik - MODIFIED: Don't add 'active' class here
        if (!isOpen) {
            $this.addClass('expanded'); // Use 'expanded' class instead of 'active'
            $dropdownMenu.slideDown(300).addClass('show');
            localStorage.setItem('openDropdown', dropdownId);
        } else {
            $this.removeClass('expanded'); // Remove 'expanded' instead of 'active'
            $dropdownMenu.slideUp(300).removeClass('show');
            localStorage.removeItem('openDropdown');
        }
    });

    // Tutup dropdown saat klik di luar
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.sidebar-menu .dropdown').length) {
            $('.sidebar-menu .dropdown-menu').slideUp(300).removeClass('show');
            $('.sidebar-menu .has-dropdown').removeClass('expanded'); // Change from 'active' to 'expanded'
            localStorage.removeItem('openDropdown');
        }
    });

    // Dropdown awal (yang tersimpan / berisi menu aktif) dibuka tanpa animasi
    // oleh script inline di layout, tepat setelah markup sidebar.
});
