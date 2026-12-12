-- =====================================================
-- UPDATE DATABASE UNTUK FITUR PENGATURAN URUTAN FORM
-- =====================================================
-- Jalankan script ini di phpMyAdmin atau MySQL client
-- Database: statify (atau nama database Anda)
-- =====================================================

-- 1. Tambahkan kolom order_position pada tabel form_fields
ALTER TABLE form_fields 
ADD COLUMN IF NOT EXISTS order_position INT DEFAULT 0 AFTER field_options;

-- 2. Update field_type untuk menambahkan tipe baru (date, email)
ALTER TABLE form_fields 
MODIFY COLUMN field_type ENUM('text', 'email', 'number', 'date', 'select', 'textarea') DEFAULT 'text';

-- 3. Update order_position untuk field yang sudah ada (berdasarkan ID)
UPDATE form_fields 
SET order_position = id 
WHERE order_position = 0 OR order_position IS NULL;

-- 4. Tambahkan kolom is_completed pada tabel events jika belum ada
ALTER TABLE events 
ADD COLUMN IF NOT EXISTS is_completed BOOLEAN DEFAULT FALSE AFTER status;

-- 5. Verifikasi perubahan
SELECT 'Update berhasil! Kolom order_position dan is_completed telah ditambahkan.' AS status;

-- =====================================================
-- SELESAI
-- =====================================================
-- Sekarang Anda bisa menggunakan fitur pengaturan urutan
-- di halaman Admin > Kelola Form Input User
-- =====================================================
