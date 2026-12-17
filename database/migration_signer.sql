SET @signer_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'bps_signer')
  AND NOT EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'bps_signer'),
);
PREPARE signer_migration FROM @signer_sql;
EXECUTE signer_migration;
DEALLOCATE PREPARE signer_migration;

CREATE TABLE IF NOT EXISTS bps_signers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
   position_title VARCHAR(150) NOT NULL DEFAULT 'Plt Kepala BPS Kabupaten Gresik',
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

INSERT INTO bps_signers (full_name, position_title, signature_path, is_active)
SELECT 'Bahrul Ulum S.Si., M.M.', 'Plt Kepala BPS Kabupaten Gresik', 'assets/img/ttd.png', 1
WHERE NOT EXISTS (SELECT 1 FROM bps_signers);

-- NULL mengikuti penandatangan aktif, termasuk untuk event yang sudah ada.
SET @signer_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'events' AND column_name = 'signer_id'),
  'DO 0',
  'ALTER TABLE events ADD COLUMN signer_id INT NULL, ADD CONSTRAINT fk_events_signer FOREIGN KEY (signer_id) REFERENCES bps_signers(id) ON DELETE RESTRICT'
);
PREPARE signer_migration FROM @signer_sql;
EXECUTE signer_migration;
DEALLOCATE PREPARE signer_migration;
