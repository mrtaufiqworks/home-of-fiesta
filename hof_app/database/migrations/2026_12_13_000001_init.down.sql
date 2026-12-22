-- Reverts 2026_12_13_000001_init. DESTRUCTIVE: run only with explicit authorisation and a verified backup.
-- The `schools` table is intentionally NOT dropped (it may be shared/reused data).
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notification_outbox, email_campaigns, security_events, audit_logs,
  shortlist_records, assessment_notes, assessment_history, assessment_scores, team_assessments,
  assessment_assignments, assessment_criteria, profile_disputes, profile_extensions, declarations,
  profile_versions, uploaded_files, team_achievements, financial_planning, captain_contacts,
  team_profiles, idempotency_keys, turnstile_tokens, rate_limits, email_verifications, sessions,
  admin_users, role_permissions, permissions, roles, users, sequences, settings;
SET FOREIGN_KEY_CHECKS = 1;
