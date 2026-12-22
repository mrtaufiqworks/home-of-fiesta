DELETE FROM sequences WHERE name = 'tp_ref';
DELETE FROM settings WHERE skey IN ('open_at','close_at','tournament_dates','contact_email','contact_phone','draft_retention_days','declaration_version','privacy_version','tie_break_order');
DELETE FROM assessment_criteria WHERE code IN ('background','experience','activity','readiness','commitment');
DELETE FROM role_permissions;
DELETE FROM permissions;
DELETE FROM roles WHERE code IN ('assessor','admin','super_admin');
