-- Patch update untuk database lama db_ja.
-- Jalankan file ini kalau database lama SUDAH ada dan kamu tidak mau import ulang.
-- Aman dipakai untuk memperbarui struktur tanpa menghapus data lama.

ALTER TABLE data_pribadi
    ADD COLUMN IF NOT EXISTS domisili VARCHAR(100) NULL AFTER alamat,
    ADD COLUMN IF NOT EXISTS angkatan VARCHAR(20) NULL AFTER lulusan_tahun,
    ADD COLUMN IF NOT EXISTS kelas VARCHAR(50) NULL AFTER angkatan,
    ADD COLUMN IF NOT EXISTS email_kontak VARCHAR(100) NULL AFTER status_pekerjaan,
    ADD COLUMN IF NOT EXISTS instagram VARCHAR(100) NULL AFTER email_kontak,
    ADD COLUMN IF NOT EXISTS linkedin VARCHAR(150) NULL AFTER instagram,
    ADD COLUMN IF NOT EXISTS whatsapp VARCHAR(30) NULL AFTER linkedin,
    ADD COLUMN IF NOT EXISTS bio TEXT NULL AFTER whatsapp,
    ADD COLUMN IF NOT EXISTS foto_profile VARCHAR(255) NULL AFTER bio,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

ALTER TABLE status_bekerja
    MODIFY COLUMN mulai_bekerja DATE NULL;

ALTER TABLE status_wirausaha
    MODIFY COLUMN mulai_usaha DATE NULL;

ALTER TABLE status_kuliah
    MODIFY COLUMN semester VARCHAR(10) NOT NULL;

ALTER TABLE status_selesai_kuliah
    MODIFY COLUMN semester VARCHAR(10) NOT NULL;

CREATE TABLE IF NOT EXISTS alumni_quotes (
    id INT(11) NOT NULL AUTO_INCREMENT,
    alumni_id INT(11) NOT NULL,
    institusi_label VARCHAR(150) DEFAULT NULL,
    kategori VARCHAR(50) DEFAULT NULL,
    quote_text TEXT NOT NULL,
    approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_alumni_quote (alumni_id),
    KEY idx_quote_status (approval_status),
    CONSTRAINT fk_alumni_quotes_alumni FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
