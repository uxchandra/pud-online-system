import './bootstrap';
import Swal from 'sweetalert2';

// Livewire 3 sudah membawa Alpine sendiri; jangan import alpinejs terpisah
// supaya tidak ada dua instance Alpine yang berjalan bersamaan.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

window.Alpine = Alpine;
window.Swal = Swal;

/**
 * Dialog konfirmasi standar (pengganti confirm() browser). Menghasilkan Promise<boolean>.
 * Contoh: konfirmasi({ title: 'Hapus?', text: '...', variant: 'danger' }).then(ok => ok && $wire.hapus())
 */
window.konfirmasi = function ({ title, text = '', html = null, confirmText = 'Ya, Lanjutkan', variant = 'primary', icon = 'question' } = {}) {
    return Swal.fire({
        title,
        text: html ? undefined : text,
        html: html ?? undefined,
        icon,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Batal',
        confirmButtonColor: variant === 'danger' ? '#dc2626' : '#364e4c',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        focusCancel: variant === 'danger',
    }).then((hasil) => hasil.isConfirmed);
};

Livewire.start();
