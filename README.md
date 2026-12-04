# GwiTagihan

Plugin WordPress informasi tagihan siswa untuk kalamkudusjayapura.sch.id.

- Post type **Tagihan** per siswa (kunci: No Virtual Account), halaman `/tagihan/{va}` dan shortcode `[search_tagihan]`.
- **Alat Tagihan**: import data dari XLSX dan broadcast tagihan lewat WhatsApp (Qiscus) dan/atau email.
- **WhatsApp**: pengaturan Qiscus (bisa memakai kredensial UNIQ Form), cek template, kirim tes, riwayat.

## Rilis & update otomatis

1. Ubah kode, naikkan `Version:` **dan** `GWITAGIHAN_VERSION` di `gwi-tagihan.php` (harus sama).
2. Push ke `main`. GitHub Actions membuat rilis `v<versi>` dengan aset `gwi-tagihan.zip`.
3. Situs WordPress menawarkan update di Dashboard → Updates (cek tiap 6 jam, atau klik **Cek update** di halaman Plugins).

`vendor/` ikut di-commit karena salah satu dependensi diambil dari repo git khusus; jalankan `composer install` hanya jika mengubah dependensi.

Jangan pernah menyimpan kredensial (Qiscus, SMTP, dll.) di kode. Semua kredensial diisi lewat halaman pengaturan di WordPress.
