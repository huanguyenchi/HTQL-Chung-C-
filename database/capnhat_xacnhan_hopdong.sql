-- =============================================================
--  CAP NHAT CSDL: xac nhan dien tu hop dong cua 2 ben
--  Cach chay: phpMyAdmin -> chon CSDL quanlychungcu -> tab Import -> chon file nay -> Go (chay 1 lan)
-- =============================================================

USE quanlychungcu;

ALTER TABLE hopdong
    ADD COLUMN xacnhan_ql DATETIME NULL AFTER ngayketthuc,
    ADD COLUMN xacnhan_cd DATETIME NULL AFTER xacnhan_ql;

-- Hop dong da lap truoc day: coi nhu ben cho thue (quan ly) da xac nhan luc lap; cu dan xac nhan tren trang cua minh
UPDATE hopdong SET xacnhan_ql = created_at WHERE xacnhan_ql IS NULL;
