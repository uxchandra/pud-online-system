import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Tambahkan ini ke file JS utama Anda
document.addEventListener('livewire:init', () => {
    // Listen untuk event dari backend
    Livewire.on('refreshOrderList', () => {
        // Livewire akan me-refresh komponen secara otomatis
        // Bisa juga tambahkan notification atau sound alert di sini
        const audio = new Audio('/notification.mp3'); // Jika Anda ingin menambahkan sound
        audio.play();
        
        // Atau tampilkan notifikasi
        if (Notification.permission === 'granted') {
            new Notification('Permintaan Barang Baru', {
                body: 'Ada permintaan barang baru yang memerlukan approval',
                icon: '/logo.png'
            });
        }
    });
});