# Panduan Update Database untuk Fitur Pengaturan Urutan Form

## Langkah-langkah:

### 1. Jalankan SQL Update
Buka phpMyAdmin atau MySQL client, lalu jalankan query berikut pada database `statify`:

```sql
-- Update untuk menambahkan kolom order_position pada tabel form_fields
ALTER TABLE form_fields 
ADD COLUMN order_position INT DEFAULT 0 AFTER field_options;

-- Update field_type untuk menambahkan tipe baru (date, email)
ALTER TABLE form_fields 
MODIFY COLUMN field_type ENUM('text', 'email', 'number', 'date', 'select', 'textarea') DEFAULT 'text';

-- Update order_position untuk field yang sudah ada (berdasarkan ID)
UPDATE form_fields SET order_position = id WHERE order_position = 0;

-- Tambahkan kolom is_completed pada tabel events jika belum ada
ALTER TABLE events 
ADD COLUMN is_completed BOOLEAN DEFAULT FALSE AFTER status;
```

### 2. Cara Menggunakan Fitur Pengaturan Urutan:

1. **Login sebagai Admin**
2. Masuk ke **Dashboard** → Pilih event → Klik **"Atur Form"**
3. Anda akan melihat daftar field dengan:
   - **Nomor urutan** (bulatan biru di kiri)
   - **Tombol ↑** untuk memindahkan field ke atas
   - **Tombol ↓** untuk memindahkan field ke bawah
   - **Tombol × Hapus** untuk menghapus field

4. **Menambah Field Baru:**
   - Field baru akan otomatis ditambahkan di urutan paling bawah
   - Anda bisa mengatur urutannya setelah ditambahkan

5. **Mengatur Urutan:**
   - Klik tombol **↑** untuk memindahkan field ke atas
   - Klik tombol **↓** untuk memindahkan field ke bawah
   - Field pertama tidak bisa dipindah ke atas
   - Field terakhir tidak bisa dipindah ke bawah

### 3. Fitur yang Ditambahkan:

✅ **Pengaturan urutan field** dengan tombol naik/turun
✅ **Numbering visual** untuk melihat urutan dengan jelas
✅ **Tipe input baru**: Date (untuk tanggal lahir) dan Email
✅ **UI yang lebih baik** dengan hover effects dan visual feedback
✅ **Urutan tersimpan di database** (kolom order_position)
✅ **Form user otomatis menampilkan sesuai urutan** yang diatur admin

### 4. Troubleshooting:

**Jika tombol urutan tidak muncul:**
- Pastikan sudah menjalankan SQL update di atas
- Refresh halaman dengan Ctrl+F5
- Cek apakah kolom `order_position` sudah ada di tabel `form_fields`

**Jika urutan tidak berubah:**
- Pastikan tidak ada error di browser console (F12)
- Cek apakah nilai `order_position` sudah terisi di database
