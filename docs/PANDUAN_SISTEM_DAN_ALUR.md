# Panduan Sistem & Alur Peserta - STATIFY (Pojok Statistik)

Dokumen ini berisi panduan penggunaan sistem Statify versi terbaru, mencakup hak akses Admin dan User, serta alur lengkap keikutsertaan peserta dalam event.

---

## 1. Alur Keikutsertaan Peserta (User Flow)

Berikut adalah langkah-langkah yang dilalui peserta mulai dari belum memiliki akun hingga mendapatkan sertifikat.

### A. Pendaftaran Akun (Register)
1.  **Akses Web**: Pengguna membuka halaman utama `index.php`.
2.  **Login/Register**: Jika belum punya akun, klik tombol **"Login"** di pojok kanan atas, lalu pilih **"Register"**.
3.  **Isi Form**: Lengkapi Nama Lengkap, Username, Email, Institution, Gender, dan Password.
4.  **Sukses**: Setelah berhasil, user akan diarahkan ke halaman Login.

### B. Mendaftar Event (Upcoming)
1.  **Pilih Event**: Di halaman utama, cari event dengan label **"Mendatang"** (Upcoming).
2.  **Klik "Rincian / Daftar"**: Tombol ini akan membuka pop-up detail event.
3.  **Klik "Daftar Sekarang"**:
    *   Sistem akan mengarahkan ke formulir pendaftaran event (`user/event_register.php`).
    *   Formulir ini dinamis sesuai yang diatur admin (misal: motivasi, no HP).
4.  **Konfirmasi**: Setelah mengisi, klik "Daftar". User resmi terdaftar.
    *   Status tombol di halaman utama berubah menjadi **"Tunggu Event"** (Abu-abu/Disabled).

### C. Menunggu Event Berjalan
1.  Peserta mengikuti kegiatan sesuai jadwal (Zoom/Offline).
2.  Selama event belum selesai (Status: Upcoming), peserta **TIDAK BISA** mencetak sertifikat.

### D. Mengambil Sertifikat (Past Event)
1.  **Event Selesai**: Admin mengubah status event menjadi **"Past (Selesai)"**.
2.  **Akses Sertifikat**:
    *   Peserta login kembali ke website.
    *   Cari event yang sudah diikuti di bagian "Riwayat Event" (di Profile) atau di halaman utama untuk event lampau.
    *   Tombol akan berubah menjadi **"Ambil Sertifikat"** (Hijau).
3.  **Unduh**: Klik tombol tersebut untuk melihat dan mencetak sertifikat.

---

## 2. Panduan Admin (Administrator Guide)

Admin memiliki kendali penuh atas event dan data peserta.

### A. Dashboard Admin
*   Akses link **"Dashboard Admin"** di menu navigasi utama (hanya muncul jika login sebagai admin).
*   **Sidebar Navigasi**:
    *   **Dashboard**: Ringkasan statistik (Total Event, Peserta, User).
    *   **Kelola Event**: Menu utama manajemen kegiatan.

### B. Mengelola Event
1.  **Tambah Event**: Klik tombol **"+ Tambah Event"**. Isi Judul, Deskripsi, Tanggal, Jam, Lokasi, dan Upload Gambar.
2.  **Ubah Status Event**:
    *   Di tabel daftar event, terdapat kolom **"Status Event"**.
    *   Gunakan **Dropdown** untuk mengubah status dari "Upcoming" ke "Past (Selesai)".
    *   **PENTING**: Mengubah ke "Past" akan otomatis membuka akses sertifikat bagi peserta yang terdaftar.
3.  **Atur Formulir**: Klik tombol **"Atur Form"** untuk menambah pertanyaan khusus (misal: "Ukuran Kaos", "Harapan", dll) untuk event tersebut.

### C. Mengelola Peserta
1.  **Lihat Peserta**: Di halaman Kelola Event, klik tombol **"Lihat Peserta"**.
2.  **Tabel Peserta**: Menampilkan Nama, Email, Instansi, dll.
    *   *Fitur Baru*: Jika data profil user kosong, sistem akan mencoba mengambil data dari jawaban form pendaftaran (Email/Instansi/Gender) secara otomatis.
3.  **Detail Jawaban**: Klik tombol **"Detail"** untuk melihat jawaban lengkap formulir pendaftaran peserta tersebut.
4.  **Hapus Peserta**: Admin dapat menghapus peserta jika diperlukan.

---

## 3. Fitur Teknis Unggulan

*   **Smart Modal**: Tombol di detail event beradaptasi dengan status user (Guest/Registered) dan status event (Upcoming/Past).
*   **Auto-Fallback Data**: Kolom tabel peserta yang kosong akan otomatis terisi jika data ditemukan di jawaban formulir.
*   **Akses Cepat Admin**: Link dashboard tersedia langsung di navbar tanpa perlu mengetik URL manual.
