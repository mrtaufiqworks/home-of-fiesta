-- Home of FIESTA / ASF2027 Team Profiling — initial schema (MySQL 5.7+/8, MariaDB 10.4+)
-- All timestamps are UTC. Engine InnoDB, utf8mb4.

CREATE TABLE IF NOT EXISTS schools (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  name_normalized VARCHAR(150) NOT NULL,
  school_type VARCHAR(10) NOT NULL,
  state VARCHAR(40) NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  CONSTRAINT uq_school_norm UNIQUE (name_normalized),
  KEY idx_school_type (school_type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  skey VARCHAR(64) NOT NULL PRIMARY KEY,
  svalue TEXT NULL,
  updated_at DATETIME NOT NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sequences (
  name VARCHAR(32) NOT NULL PRIMARY KEY,
  value BIGINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- identities
CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email_bidx CHAR(64) NOT NULL,
  email_enc TEXT NOT NULL,
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  max_profiles TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  last_login_at DATETIME NULL,
  CONSTRAINT uq_users_email UNIQUE (email_bidx)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(48) NOT NULL UNIQUE,
  name VARCHAR(128) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE admin_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  display_name VARCHAR(100) NOT NULL,
  email_enc TEXT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  must_change_password TINYINT NOT NULL DEFAULT 1,
  totp_secret_enc TEXT NULL,
  totp_enabled_at DATETIME NULL,
  totp_last_step BIGINT NOT NULL DEFAULT 0,
  recovery_codes TEXT NULL,
  failed_logins INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  session_epoch INT NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  last_login_at DATETIME NULL,
  password_changed_at DATETIME NULL,
  CONSTRAINT fk_admin_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions (
  id CHAR(64) NOT NULL PRIMARY KEY,
  data MEDIUMBLOB NOT NULL,
  user_kind VARCHAR(10) NULL,
  user_ref BIGINT UNSIGNED NULL,
  created_at INT UNSIGNED NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  KEY idx_sess_user (user_kind, user_ref),
  KEY idx_sess_last (last_activity)
) ENGINE=InnoDB;

CREATE TABLE email_verifications (
  id CHAR(36) NOT NULL PRIMARY KEY,
  email_bidx CHAR(64) NOT NULL,
  email_enc TEXT NOT NULL,
  purpose VARCHAR(20) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  code_hmac CHAR(64) NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  ip_hash CHAR(32) NULL,
  KEY idx_ev_email (email_bidx, purpose, created_at),
  KEY idx_ev_exp (expires_at)
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
  rkey CHAR(64) NOT NULL,
  window_start INT UNSIGNED NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (rkey, window_start),
  KEY idx_rl_exp (expires_at)
) ENGINE=InnoDB;

CREATE TABLE turnstile_tokens (
  token_hash CHAR(64) NOT NULL PRIMARY KEY,
  used_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE idempotency_keys (
  ikey CHAR(64) NOT NULL PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  response_json TEXT NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- profiles
CREATE TABLE team_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED NOT NULL,
  school_id BIGINT UNSIGNED NULL,
  category ENUM('ASF06','ASF07') NULL,
  team_name VARCHAR(60) NULL,
  founded_year SMALLINT UNSIGNED NULL,
  instagram VARCHAR(30) NULL,
  background TEXT NULL,
  active_players SMALLINT UNSIGNED NULL,
  activity_level VARCHAR(20) NULL,
  asf_experience ENUM('Y','N') NULL,
  comp_experience ENUM('Y','N') NULL,
  readiness VARCHAR(20) NULL,
  motivation TEXT NULL,
  commitment VARCHAR(20) NULL,
  constraints_text TEXT NULL,
  status ENUM('draft','submitted','amending','withdrawn') NOT NULL DEFAULT 'draft',
  slot_key VARCHAR(40) GENERATED ALWAYS AS (CASE WHEN status IN ('submitted','amending') THEN CONCAT(school_id, ':', category) ELSE NULL END) STORED,
  reference_no VARCHAR(20) NULL,
  current_version INT UNSIGNED NOT NULL DEFAULT 0,
  row_version INT UNSIGNED NOT NULL DEFAULT 1,
  first_submitted_at DATETIME NULL,
  submitted_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT uq_profile_slot UNIQUE (slot_key),
  CONSTRAINT uq_profile_ref UNIQUE (reference_no),
  CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_profile_school FOREIGN KEY (school_id) REFERENCES schools(id),
  KEY idx_profile_status (status, category),
  KEY idx_profile_updated (status, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE captain_contacts (
  profile_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  name_enc TEXT NULL,
  phone_enc TEXT NULL,
  phone_bidx CHAR(64) NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_cc_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE financial_planning (
  profile_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  plan_status VARCHAR(20) NULL,
  sources VARCHAR(255) NULL,
  other_text VARCHAR(150) NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_fp_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE team_achievements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL UNIQUE,
  profile_id BIGINT UNSIGNED NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  name VARCHAR(120) NULL,
  year SMALLINT UNSIGNED NULL,
  organizer VARCHAR(120) NULL,
  result VARCHAR(20) NULL,
  result_other VARCHAR(120) NULL,
  detail VARCHAR(150) NULL,
  proof_url VARCHAR(500) NULL,
  verify_status ENUM('belum','disahkan','tidak_dapat','tidak_sah') NOT NULL DEFAULT 'belum',
  verify_reason VARCHAR(500) NULL,
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_ach_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE,
  KEY idx_ach_profile (profile_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE uploaded_files (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL UNIQUE,
  profile_id BIGINT UNSIGNED NOT NULL,
  achievement_id BIGINT UNSIGNED NULL,
  kind ENUM('logo','document','evidence') NOT NULL,
  storage_name VARCHAR(80) NOT NULL,
  original_name VARCHAR(120) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  status ENUM('quarantine','released','rejected') NOT NULL DEFAULT 'quarantine',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  uploaded_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  CONSTRAINT fk_file_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_file_ach FOREIGN KEY (achievement_id) REFERENCES team_achievements(id) ON DELETE SET NULL,
  KEY idx_file_profile (profile_id, kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE profile_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  snapshot_enc MEDIUMTEXT NOT NULL,
  snapshot_sha256 CHAR(64) NOT NULL,
  relevant_sha256 CHAR(64) NOT NULL,
  submitted_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT uq_pv UNIQUE (profile_id, version_no),
  CONSTRAINT fk_pv_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE declarations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  declaration_version VARCHAR(20) NOT NULL,
  privacy_version VARCHAR(20) NOT NULL,
  accepted_items VARCHAR(64) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_decl_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE profile_extensions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  extend_until DATETIME NOT NULL,
  reason VARCHAR(255) NOT NULL,
  granted_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  CONSTRAINT fk_ext_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE profile_disputes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  category ENUM('ASF06','ASF07') NOT NULL,
  claimant_profile_id BIGINT UNSIGNED NOT NULL,
  message_enc TEXT NULL,
  status ENUM('open','resolved','rejected') NOT NULL DEFAULT 'open',
  resolution_note VARCHAR(500) NULL,
  resolved_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  resolved_at DATETIME NULL,
  CONSTRAINT fk_disp_profile FOREIGN KEY (claimant_profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE,
  KEY idx_disp_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- assessment (internal only)
CREATE TABLE assessment_criteria (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  weight DECIMAL(5,2) NOT NULL,
  rubric TEXT NOT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assessment_assignments (
  profile_id BIGINT UNSIGNED NOT NULL,
  admin_user_id BIGINT UNSIGNED NOT NULL,
  assigned_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (profile_id, admin_user_id),
  CONSTRAINT fk_aa_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_aa_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE team_assessments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  assessor_id BIGINT UNSIGNED NOT NULL,
  profile_version_no INT UNSIGNED NOT NULL,
  status ENUM('draft','final','stale') NOT NULL DEFAULT 'draft',
  coi_declared TINYINT NOT NULL DEFAULT 0,
  coi_has_conflict TINYINT NOT NULL DEFAULT 0,
  coi_note VARCHAR(300) NULL,
  total_score DECIMAL(6,2) NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  finalized_at DATETIME NULL,
  CONSTRAINT uq_ta UNIQUE (profile_id, assessor_id),
  CONSTRAINT fk_ta_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_ta_admin FOREIGN KEY (assessor_id) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assessment_scores (
  assessment_id BIGINT UNSIGNED NOT NULL,
  criterion_id INT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(500) NULL,
  PRIMARY KEY (assessment_id, criterion_id),
  CONSTRAINT fk_as_ass FOREIGN KEY (assessment_id) REFERENCES team_assessments(id) ON DELETE CASCADE,
  CONSTRAINT fk_as_crit FOREIGN KEY (criterion_id) REFERENCES assessment_criteria(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assessment_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  assessment_id BIGINT UNSIGNED NOT NULL,
  revision INT UNSIGNED NOT NULL,
  data_json TEXT NOT NULL,
  changed_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_ah_ass FOREIGN KEY (assessment_id) REFERENCES team_assessments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assessment_notes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  author_id BIGINT UNSIGNED NOT NULL,
  note_enc TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_an_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shortlist_records (
  profile_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  decision ENUM('pending','shortlisted','reserve','not_selected') NOT NULL DEFAULT 'pending',
  reserve_rank SMALLINT UNSIGNED NULL,
  note_enc TEXT NULL,
  decided_by BIGINT UNSIGNED NULL,
  decided_at DATETIME NULL,
  approved_by BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  CONSTRAINT fk_sl_profile FOREIGN KEY (profile_id) REFERENCES team_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- logging & messaging
CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  occurred_at DATETIME NOT NULL,
  actor_kind VARCHAR(10) NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  action VARCHAR(64) NOT NULL,
  resource_type VARCHAR(32) NULL,
  resource_id VARCHAR(64) NULL,
  outcome VARCHAR(16) NOT NULL,
  correlation_id VARCHAR(32) NULL,
  ip_hash CHAR(32) NULL,
  context TEXT NULL,
  prev_hash CHAR(64) NOT NULL,
  hash CHAR(64) NOT NULL,
  KEY idx_audit_time (occurred_at),
  KEY idx_audit_action (action),
  KEY idx_audit_res (resource_type, resource_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE security_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  occurred_at DATETIME NOT NULL,
  event_type VARCHAR(64) NOT NULL,
  severity ENUM('low','medium','high','critical') NOT NULL DEFAULT 'low',
  ip_hash CHAR(32) NULL,
  path VARCHAR(190) NULL,
  detail TEXT NULL,
  KEY idx_se_time (occurred_at),
  KEY idx_se_type (event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_campaigns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(150) NOT NULL,
  heading VARCHAR(150) NULL,
  body_enc MEDIUMTEXT NOT NULL,
  audience VARCHAR(255) NOT NULL,
  recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  recipient_enc TEXT NOT NULL,
  template VARCHAR(32) NOT NULL,
  subject VARCHAR(190) NOT NULL,
  payload_enc MEDIUMTEXT NOT NULL,
  priority TINYINT NOT NULL DEFAULT 5,
  status ENUM('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at DATETIME NOT NULL,
  locked_until DATETIME NULL,
  last_error VARCHAR(255) NULL,
  campaign_id BIGINT UNSIGNED NULL,
  profile_id BIGINT UNSIGNED NULL,
  dedupe_key VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  CONSTRAINT uq_outbox_dedupe UNIQUE (dedupe_key),
  KEY idx_outbox_due (status, priority, next_attempt_at),
  KEY idx_outbox_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
