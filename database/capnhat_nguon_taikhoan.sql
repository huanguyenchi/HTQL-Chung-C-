-- =============================================================
--  CAP NHAT CSDL: phan biet tai khoan cu dan tu dang ky / quan ly tao, ghi nhan nguoi duyet
--  Cach chay: phpMyAdmin -> CSDL quanlychungcu -> Import -> file nay -> Go (chay 1 lan)
-- =============================================================

USE quanlychungcu;

-- nguon: dangky = cu dan tu dang ky (phai duyet) | quanly = quan ly tao truc tiep (khong can duyet)
-- id_nguoitao: quan ly da tao tai khoan (nguon = quanly)
-- duyet_ketqua: duyet | tuchoi ; id_nguoiduyet, duyet_luc: ai duyet / tu choi, luc nao
ALTER TABLE users
    ADD COLUMN nguon VARCHAR(10) NOT NULL DEFAULT 'quanly' AFTER trangthai,
    ADD COLUMN id_nguoitao INT NULL AFTER nguon,
    ADD COLUMN duyet_ketqua VARCHAR(10) NULL AFTER id_nguoitao,
    ADD COLUMN id_nguoiduyet INT NULL AFTER duyet_ketqua,
    ADD COLUMN duyet_luc DATETIME NULL AFTER id_nguoiduyet,
    ADD FOREIGN KEY (id_nguoitao) REFERENCES users(id_user) ON DELETE SET NULL,
    ADD FOREIGN KEY (id_nguoiduyet) REFERENCES users(id_user) ON DELETE SET NULL;

-- Tai khoan cu: co ghi chu dang ky = cu dan tu dang ky; con lai = quan ly tao
UPDATE users SET nguon = 'dangky' WHERE ghichu_dangky IS NOT NULL;
UPDATE users u JOIN (SELECT MIN(id_user) AS id FROM users WHERE quyen = 1) q
SET u.id_nguoitao = q.id WHERE u.nguon = 'quanly' AND u.id_user <> q.id;
-- Tu dang ky da hoat dong hoac da duoc xep phong = da duyet; bi khoa ma chua co phong = tu choi
UPDATE users u JOIN (SELECT MIN(id_user) AS id FROM users WHERE quyen = 1) q
SET u.duyet_ketqua = IF(u.trangthai = 1 OR EXISTS (SELECT 1 FROM phong p WHERE p.id_user = u.id_user), 'duyet', 'tuchoi'),
    u.id_nguoiduyet = q.id, u.duyet_luc = u.updated_at
WHERE u.nguon = 'dangky' AND u.trangthai IN (0, 1);
