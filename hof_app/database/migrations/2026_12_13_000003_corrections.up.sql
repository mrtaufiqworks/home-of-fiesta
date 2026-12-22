-- Admin-initiated correction requests: only the listed fields become editable by the captain.
CREATE TABLE correction_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  fields VARCHAR(500) NOT NULL,
  message_enc TEXT NULL,
  deadline DATETIME NOT NULL,
  status ENUM('open','completed','cancelled') NOT NULL DEFAULT 'open',
  version_before INT UNSIGNED NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  closed_at DATETIME NULL,
  CONSTRAINT fk_cr_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE,
  KEY idx_cr_profile (profile_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
