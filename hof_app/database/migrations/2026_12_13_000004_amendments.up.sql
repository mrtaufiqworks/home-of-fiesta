-- Captain-initiated amendment requests (e.g. add tournament records or evidence after submission).
-- Approval opens a correction request (correction_requests) for the approved sections only.
CREATE TABLE amendment_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL,
  profile_id BIGINT UNSIGNED NOT NULL,
  fields VARCHAR(500) NOT NULL,
  reason_enc TEXT NOT NULL,
  status ENUM('pending','approved','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  decision_note_enc TEXT NULL,
  decided_by BIGINT UNSIGNED NULL,
  correction_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  decided_at DATETIME NULL,
  UNIQUE KEY uq_ar_public (public_id),
  KEY idx_ar_profile (profile_id, status),
  KEY idx_ar_status (status, id),
  CONSTRAINT fk_ar_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
