-- Reference data: roles, permissions, default assessment criteria, settings.
INSERT INTO roles (code, name) VALUES
 ('assessor', 'Penilai'),
 ('admin', 'Pentadbir'),
 ('super_admin', 'Pentadbir Super');

INSERT INTO permissions (code, name) VALUES
 ('profiles.view_all',   'Lihat semua profil'),
 ('profiles.view_assigned', 'Lihat profil yang ditugaskan'),
 ('profiles.manage',     'Urus status profil, lanjutan & pertikaian'),
 ('pii.reveal',          'Papar maklumat peribadi penuh'),
 ('files.review',        'Semak & lepaskan fail kuarantin'),
 ('evidence.verify',     'Sahkan rekod pencapaian'),
 ('assess.own',          'Membuat penilaian sendiri'),
 ('assess.manage',       'Urus penugasan & kriteria penilaian'),
 ('ranking.view',        'Lihat kedudukan dalaman'),
 ('ranking.manage',      'Urus senarai pendek & simpanan'),
 ('ranking.approve',     'Kelulusan akhir penganjur'),
 ('export.basic',        'Eksport tanpa maklumat peribadi'),
 ('export.pii',          'Eksport dengan maklumat peribadi'),
 ('email.send',          'Hantar e-mel kepada Ketua Pasukan'),
 ('schools.manage',      'Urus senarai sekolah'),
 ('settings.manage',     'Urus tetapan tempoh & sistem'),
 ('users.manage',        'Urus akaun pentadbir'),
 ('audit.view',          'Lihat log audit'),
 ('security.view',       'Lihat log keselamatan');

-- Assessor: least privilege
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
 ON p.code IN ('profiles.view_assigned','assess.own','evidence.verify')
WHERE r.code = 'assessor';

-- Administrator
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
 ON p.code IN ('profiles.view_all','profiles.manage','pii.reveal','files.review','evidence.verify','assess.own',
               'assess.manage','ranking.view','ranking.manage','export.basic','email.send','schools.manage',
               'settings.manage','audit.view')
WHERE r.code = 'admin';

-- Super administrator: everything
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.code = 'super_admin';

INSERT INTO assessment_criteria (code, name, weight, sort_order, rubric) VALUES
('background', 'Latar belakang & pengurusan pasukan', 20.00, 1,
 '5 = Struktur pengurusan jelas, sejarah pasukan tersusun\n4 = Pengurusan baik dengan sedikit kekurangan\n3 = Asas pengurusan wujud\n2 = Pengurusan kurang jelas\n1 = Tiada maklumat bermakna\nPasukan baharu: nilai kejelasan perancangan pembentukan, bukan usia pasukan.'),
('experience', 'Pengalaman & pencapaian', 15.00, 2,
 '5 = Pencapaian disahkan yang konsisten\n4 = Beberapa pencapaian disahkan\n3 = Penyertaan kejohanan yang boleh disahkan\n2 = Pengalaman terhad / belum disahkan\n1 = Tiada maklumat\nPasukan baharu: beri skor neutral (3) jika tiada pengalaman dan kriteria lain menunjukkan kesungguhan.'),
('activity', 'Keaktifan pasukan', 20.00, 3,
 '5 = Latihan & perlawanan berkala\n4 = Perlawanan dari semasa ke semasa\n3 = Aktif bagi kejohanan tertentu\n2 = Dalam pembentukan dengan pelan jelas\n1 = Tiada bukti keaktifan'),
('readiness', 'Kesiapsiagaan (termasuk perancangan kewangan)', 25.00, 4,
 '5 = Sangat bersedia, perancangan kewangan telah dibuat\n4 = Bersedia, perancangan sedang dibuat\n3 = Sederhana bersedia\n2 = Kurang bersedia\n1 = Belum bersedia\nNilai PERANCANGAN, bukan kemampuan kewangan. Jangan beri skor lebih tinggi kerana penajaan atau dana besar.'),
('commitment', 'Motivasi & komitmen', 20.00, 5,
 '5 = Motivasi jelas dan komitmen penuh dua hari\n4 = Motivasi baik, komitmen hampir pasti\n3 = Motivasi umum, komitmen dalam perbincangan\n2 = Motivasi kabur\n1 = Tiada komitmen');

INSERT INTO settings (skey, svalue, updated_at) VALUES
 ('open_at',  '2026-12-13 07:00:00', UTC_TIMESTAMP()),
 ('close_at', '2026-12-20 07:00:00', UTC_TIMESTAMP()),
 ('tournament_dates', '11 dan 12 September 2027', UTC_TIMESTAMP()),
 ('contact_email', '', UTC_TIMESTAMP()),
 ('contact_phone', '', UTC_TIMESTAMP()),
 ('draft_retention_days', '30', UTC_TIMESTAMP()),
 ('declaration_version', '2026-12-v1', UTC_TIMESTAMP()),
 ('privacy_version', '2026-12-v1', UTC_TIMESTAMP()),
 ('tie_break_order', 'readiness,commitment,activity,submitted_at', UTC_TIMESTAMP());

INSERT INTO sequences (name, value) VALUES ('tp_ref', 0);
