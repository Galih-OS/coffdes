# CoffDes POS v1.1 — QRIS Statis

Aplikasi POS PHP native + Bootstrap 5 tanpa MySQL. Menu, akun, dan transaksi disimpan sebagai file JSON pada folder `data/`.

## Fitur
- Login administrator dan kasir dengan password hash dan PHP session.
- Installer untuk membuat akun administrator dan kasir.
- Administrator mengelola menu, kategori, harga, status aktif, dan menghapus transaksi.
- Kasir memilih menu, mengatur kuantitas, dan membuat pesanan.
- Harga dan total dihitung ulang di server berdasarkan katalog.
- Setelah konfirmasi pesanan, halaman pembayaran menampilkan QRIS merchant CoffDes asli dan total belanja.
- Kasir mencatat pembayaran setelah memeriksa dana masuk pada aplikasi merchant/bank.
- Setelah status menjadi `paid`, struk thermal 58 mm dapat dicetak.

## Instalasi XAMPP
1. Ekstrak folder `coffdes-pos` ke `C:\\xampp\\htdocs\\coffdes-pos`.
2. Jalankan Apache.
3. Pastikan PHP 8.1 atau lebih baru.
4. Pastikan PHP/Apache memiliki izin tulis ke folder `data`.
5. Buka `http://localhost/coffdes-pos/install.php`.
6. Buat username dan password administrator serta kasir (minimal 10 karakter).
7. Login melalui `login.php`.
8. Setelah instalasi berhasil, hapus atau rename `install.php`.
9. Pastikan folder `data` tidak dapat diakses publik. File `.htaccess` disertakan untuk Apache.

## QRIS CoffDes
- QRIS yang diberikan pemilik disalin apa adanya ke `assets/qris-coffdes.webp`. Pola barcode tidak digambar ulang, dipotong, atau dimodifikasi.
- QRIS akan langsung tampil di halaman pembayaran setelah kasir membuat pesanan.
- QRIS pada gambar adalah QRIS statis: total pesanan ditampilkan oleh POS, tetapi pembeli perlu membayar dengan nominal yang sama. Nominal tidak otomatis tertanam di QR.
- Pembayaran masuk melalui jaringan QRIS ke merchant sesuai pengaturan bank/acquirer. POS tidak menerima notifikasi otomatis dari QRIS statis.
- Kasir wajib memeriksa dana masuk dan kecocokan nominal melalui aplikasi merchant/bank sebelum menekan tombol konfirmasi. Jangan mengonfirmasi hanya dari screenshot pembeli.

## Batasan dan keamanan
- Penyimpanan JSON cocok untuk penggunaan sederhana dengan volume dan akses bersamaan terbatas. Untuk beberapa kasir yang aktif bersamaan, diperlukan penguncian transaksi yang lebih kuat atau database.
- Tidak ada integrasi API bank, verifikasi otomatis, refund, stok, atau rekonsiliasi otomatis.
- Gunakan HTTPS, backup folder `data`, batasi akses administrator, dan jangan letakkan folder aplikasi pada hosting publik sebelum pengamanan server diperiksa.
