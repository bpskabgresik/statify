-- Migrasi opsional: tabel pejabat BPS penandatangan sertifikat.
-- (Aplikasi juga membuat tabel ini otomatis saat panel dibuka pertama kali.)
CREATE TABLE IF NOT EXISTS bps_officials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  position_title VARCHAR(150) NOT NULL DEFAULT 'Kepala BPS Kabupaten Gresik',
  nip VARCHAR(30) NULL,
  signature_path VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  username VARCHAR(100) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip, attempted_at),
  INDEX idx_user_time (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO bps_officials (full_name, position_title, signature_path, is_active)
SELECT 'Bahrul Ulum S.Si., M.M.', 'Kepala BPS Kabupaten Gresik', 'assets/img/ttd.png', 1
WHERE NOT EXISTS (SELECT 1 FROM bps_officials);
