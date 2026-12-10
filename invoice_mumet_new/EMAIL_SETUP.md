# Setup Email Notification untuk PO Release

Email notification sudah diimplementasikan dan akan otomatis terkirim ke supplier ketika admin import/release Purchase Order.

## Cara Kerja

1. Ketika admin import PO via Excel, sistem akan:
   - Membuat PO dan items di database
   - Group PO berdasarkan supplier
   - Kirim email ke email company supplier (jika ada)

2. Email berisi:
   - Informasi PO yang dirilis
   - Detail nomor PO, tanggal, jumlah items, dan total amount
   - Link ke website untuk akses sistem invoice
   - CTA button untuk login

## Setup Email (Gmail)

Untuk mengaktifkan pengiriman email, update `.env` file:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

### Cara Mendapatkan App Password Gmail:

1. Buka Google Account Settings: https://myaccount.google.com/
2. Pilih "Security"
3. Aktifkan "2-Step Verification" (jika belum)
4. Scroll ke bawah, pilih "App passwords"
5. Generate password untuk "Mail"
6. Copy password tersebut dan paste ke `MAIL_PASSWORD` di `.env`

## Setup Email (SMTP Provider Lain)

### Mailtrap (untuk testing):
```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-mailtrap-username
MAIL_PASSWORD=your-mailtrap-password
MAIL_ENCRYPTION=tls
```

### SendGrid:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your-sendgrid-api-key
MAIL_ENCRYPTION=tls
```

## Testing Email

Untuk test apakah email sudah bekerja:

1. Pastikan company supplier sudah ada email
2. Import PO dengan supplier tersebut
3. Cek inbox email company supplier

## Troubleshooting

Jika email tidak terkirim:

1. **Cek Log**: Laravel menyimpan email di `storage/logs/laravel.log` jika masih menggunakan `MAIL_MAILER=log`
2. **Cek Email Company**: Pastikan field email di table companies sudah diisi
3. **Test Connection**: Gunakan command:
   ```bash
   php artisan tinker
   Mail::raw('Test email', function($message) {
       $message->to('test@example.com')->subject('Test');
   });
   ```

## Cara Update Email Company

Via Menu Admin:
1. Login sebagai admin
2. Buka menu "Companies" di sidebar
3. Klik "Edit" pada company yang ingin diupdate
4. Isi field "Email"
5. Klik "Update"

## Queue (Opsional untuk Performance)

Agar import PO tidak lambat karena mengirim email, bisa gunakan queue:

1. Update `.env`:
   ```env
   QUEUE_CONNECTION=database
   ```

2. Update `POReleasedNotification.php`, tambahkan `implements ShouldQueue`

3. Run queue worker:
   ```bash
   php artisan queue:work
   ```

## Template Email

Email template ada di: `resources/views/emails/po-released.blade.php`

Customize sesuka hati untuk:
- Ubah warna brand
- Tambah logo company
- Edit isi pesan
- Tambah informasi lain
