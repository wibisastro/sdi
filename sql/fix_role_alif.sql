-- Data-fix STAGING: turunkan role EMAIL-PERSONAL-DIHAPUS (member id 5, account_id 10)
-- dari 'webmaster' (warisan clone DB legacy) menjadi 'member', agar akun bisa
-- ditugaskan ke OPD (alasanTolakTag hanya menerima member/admin) dan halaman Role
-- portal tidak bisa menurunkan webmaster. Jalankan sekali di sdi_staging.
UPDATE `member`
SET `role` = 'member'
WHERE `id` = 5
  AND `account_id` = '10'
  AND `email` = 'EMAIL-PERSONAL-DIHAPUS'
  AND `role` = 'webmaster';

-- verifikasi hasil
SELECT `id`, `account_id`, `fullname`, `email`, `role`, `status`
FROM `member`
WHERE `id` = 5;
