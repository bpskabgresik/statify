# Audit Keamanan Statify: Sebelum dan Sesudah Perbaikan

Tanggal audit: 11 Desember 2026
Cakupan: seluruh kode PHP, konfigurasi, skrip database, berkas SQL, folder upload, dokumen (statify_new.zip)
Metode: pembacaan kode manual, pemindaian pola (grep) pada seluruh berkas, uji skrip pada fungsi baru, php -l pada semua berkas.

## 1. Ringkasan

Sebelum perbaikan ditemukan 4 temuan KRITIS, 5 TINGGI, 9 SEDANG. Semua sudah diperbaiki di kode, kecuali tindakan yang hanya bisa Anda lakukan sendiri (lihat bagian 4).

Bagian yang sudah baik sejak awal (dipertahankan):
- Semua query memakai prepared statement (tidak ditemukan SQL injection).
- Password disimpan dengan bcrypt (password_hash / password_verify).
- Output nama/judul umumnya sudah memakai htmlspecialchars.
- Fungsi linkify() di index.php meng-escape HTML sebelum membuat tautan.

## 2. Temuan SEBELUM perbaikan dan statusnya SESUDAH

| No | Tingkat | Temuan sebelum | Perbaikan | Status |
|----|---------|----------------|-----------|--------|
| 1 | KRITIS | Password database tertulis langsung di config/config.php | Dipindah ke .env, dibaca oleh config.php. .env diblokir .htaccess dan masuk .gitignore | Diperbaiki (password tetap perlu diganti, lihat bagian 4) |
| 2 | KRITIS | Skrip database/*.php bisa dibuka siapa pun dari browser tanpa login. rebuild_database.php menjalankan DROP DATABASE | Setiap skrip hanya jalan dari terminal (PHP_SAPI cli). Folder database/ diblokir .htaccess | Diperbaiki |
| 3 | KRITIS | statify_fresh.sql berada di folder web: berisi nama, email, no. HP, tanggal lahir, hash password pengguna dan admin, bisa diunduh publik | Dipindah ke database/ (diblokir), masuk .gitignore. Aturan .htaccess memblokir semua *.sql | Diperbaiki |
| 4 | KRITIS | Akun admin awal di 4 berkas SQL dan 2 skrip setup memakai hash dari password "password" yang sudah dikenal umum | Hash diganti penanda GANTI_DENGAN_HASH_BARU. Skrip setup membuat password acak yang tampil sekali | Diperbaiki |
| 5 | TINGGI | Upload gambar event tanpa validasi: semua jenis file diterima, memakai nama asli (bisa menimpa file, bisa mengunggah skrip PHP) | Fungsi save_uploaded_image(): cek isi file (finfo), batas ukuran dan dimensi, gambar digambar ulang dengan GD, nama acak. uploads/.htaccess mematikan eksekusi skrip | Diperbaiki (diuji) |
| 6 | TINGGI | Tidak ada perlindungan CSRF. Hapus event, peserta, absensi, field formulir lewat tautan GET. Ubah role, hapus user lewat POST tanpa token | Token CSRF di semua 12 formulir POST dan semua 6 aksi GET yang mengubah data | Diperbaiki |
| 7 | TINGGI | Login tanpa pembatasan percobaan (brute force) | Kunci 15 menit: 5 gagal per username atau 10 gagal per IP | Diperbaiki |
| 8 | TINGGI | Sesi: ID tidak diganti setelah login/registrasi (session fixation), cookie tanpa HttpOnly/SameSite, logout tidak menghapus cookie, tidak ada batas waktu | session_regenerate_id, cookie HttpOnly + SameSite=Lax + Secure (di HTTPS), logout menghapus cookie, kedaluwarsa 2 jam tidak aktif | Diperbaiki |
| 9 | TINGGI | Hak admin hanya dibaca dari sesi. Admin yang diturunkan tetap admin sampai logout. Admin bisa menurunkan dirinya sendiri | require_admin() cek role ke database tiap permintaan. Ubah role akun sendiri ditolak | Diperbaiki |
| 10 | SEDANG | Pesan error database (getMessage) tampil ke pengunjung di 8 tempat, termasuk koneksi database | Pesan umum ke pengguna, detail masuk error_log. display_errors mati di produksi | Diperbaiki |
| 11 | SEDANG | Registrasi: password boleh 1 karakter, email tidak divalidasi, username bebas | Password minimal 8, email divalidasi, username 3-30 karakter aman. Ganti password admin juga minimal 8 | Diperbaiki |
| 12 | SEDANG | Kode sertifikat memakai rand(1000,9999): hanya 9000 kemungkinan | random_int 6 digit, CERT-YYMMDD-XXXXXX | Diperbaiki |
| 13 | SEDANG | auto_register lewat GET mendaftarkan pengguna ke event mana pun, termasuk yang tidak ada atau tidak aktif | Event harus ada dan berstatus aktif | Diperbaiki |
| 14 | SEDANG | Parameter id dan status dipakai langsung (tanpa cast int / daftar status sah) | Cast integer, status dibatasi upcoming/active/past, form_type dibatasi attendance/participant | Diperbaiki |
| 15 | SEDANG | Hapus peserta/absensi tidak dibatasi pada event yang sedang dibuka | Query DELETE ditambah AND event_id = ? | Diperbaiki |
| 16 | SEDANG | Tidak ada header keamanan HTTP | nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, HSTS (HTTPS) | Diperbaiki |
| 17 | SEDANG | Halaman depan: p_up negatif menyebabkan error SQL. data-image dicetak tanpa escape | max(1, ...) dan e() | Diperbaiki |
| 18 | SEDANG | Tidak ada .gitignore. docs/ memuat surat PDF pribadi yang bisa diunduh publik | .gitignore lengkap. docs/ diblokir .htaccess | Diperbaiki |

## 3. Fitur baru: Kelola Pejabat BPS (dan keamanannya)

- Menu baru di sidebar admin: "Kelola Pejabat BPS" (admin/manage_officials.php).
- Tambah pejabat: nama, jabatan, NIP (opsional), unggah tanda tangan (PNG disarankan, transparan, maks 2 MB).
- Ubah data atau ganti tanda tangan (file lama otomatis terhapus).
- "Jadikan Aktif": pejabat aktif otomatis dipakai oleh user/generate_cert.php (nama, jabatan, tanda tangan, NIP).
- Pejabat aktif tidak bisa dihapus. Hanya satu pejabat aktif pada satu waktu.
- Data awal otomatis diisi dengan pejabat lama (Bahrul Ulum S.Si., M.M. dan ttd.png) sehingga sertifikat tidak berubah sampai Anda menggantinya.
- Keamanan: hanya admin, CSRF di semua aksi, validasi nama/jabatan/NIP, validasi isi file gambar, nama file acak, path tanda tangan dibatasi daftar putih (tidak bisa diarahkan ke file lain).

## 4. Tindakan yang hanya bisa Anda lakukan

1. GANTI password database lama di cPanel lalu perbarui .env. Password lama sudah tercantum di berkas zip yang dibagikan dan mungkin di riwayat Git.
2. Buat file .env di server (salin dari .env.example). Paling aman letakkan satu folder di atas public_html, kode sudah mencarinya di sana lebih dulu. File .env sengaja TIDAK disertakan di zip hasil.
3. Ganti password akun admin yang ada. Kekuatan password admin pada data lama tidak diketahui.
4. Periksa isi folder uploads/. Ada berkas yang tampak pribadi (misalnya Screenshot ... .png dan Sertifikat-user.jpg) dan masih bisa dibuka lewat alamat langsung. Hapus yang tidak dipakai.
5. Jika repositori Git sudah pernah memuat .env, config.php lama, statify_fresh.sql, atau PDF di docs/, berkas itu tetap ada di riwayat commit. Bersihkan riwayat atau jadikan repositori privat.
6. Beri akun database hak akses seperlunya saja. Aplikasi perlu hak CREATE untuk membuat tabel bps_officials dan login_attempts otomatis saat pertama dipakai. Alternatifnya, jalankan database/migration_bps_officials.sql sekali.
7. .htaccess hanya bekerja di Apache (umumnya hosting cPanel). Jika memakai Nginx, aturan setara harus dibuat di konfigurasi server.

## 5. Risiko tersisa (sengaja tidak diubah, perlu keputusan Anda)

| Tingkat | Risiko | Saran |
|---------|--------|-------|
| Sedang | Belum ada Content-Security-Policy (banyak skrip inline di halaman) | Rapikan skrip inline lalu aktifkan CSP |
| Sedang | Skrip CDN (html2canvas, Font Awesome) tanpa SRI | Tambahkan atribut integrity atau simpan lokal |
| Sedang | Sertifikat dibuat dinamis: mengganti pejabat aktif juga mengubah tanda tangan pada sertifikat lama yang dicetak ulang | Tambahkan kolom official_id per event agar sertifikat lama tetap memakai penandatangan saat itu |
| Rendah | Aksi hapus lewat GET membawa token CSRF di URL | Ubah menjadi tombol POST |
| Rendah | Formulir absensi publik (tamu) bisa diisi berulang oleh bot | Tambahkan captcha atau batas per IP |
| Rendah | Export Excel berupa HTML dengan data pengguna: sel berawalan = atau + bisa dibaca sebagai rumus | Awali nilai dengan tanda petik saat ekspor |
| Rendah | Belum ada halaman verifikasi keaslian sertifikat | Tambahkan QR + halaman cek kode |

## 6. Verifikasi yang sudah dijalankan

- php -l pada seluruh berkas PHP: tidak ada kesalahan sintaks.
- 19 uji pada upload dan path tanda tangan: PNG sah diterima (transparansi terjaga, nama acak), skrip PHP berekstensi .png ditolak, payload PHP di dalam PNG terbuang, SVG/HTML/GIF ditolak, dimensi >4000 px ditolak, path ../ dan file .php ditolak.
- 11 uji pada config: pembaca .env, escape XSS, token CSRF (benar, salah, kosong), kode sertifikat, pengecekan admin (user biasa mendapat 403, admin lolos).
- Pemindaian ulang: tidak ada password di kode, tidak ada pengecekan admin lama yang tersisa, semua formulir POST dan aksi GET berpenanda CSRF, semua skrip database berpenjaga CLI.

BELUM diuji: jalan penuh di MySQL/Apache dan klik lewat browser, karena lingkungan ini tidak memiliki server MySQL. Sebelum dipublikasikan, uji di komputer atau hosting Anda: login admin, buka Kelola Pejabat BPS, unggah tanda tangan, jadikan aktif, lalu buka sertifikat dari akun peserta.
