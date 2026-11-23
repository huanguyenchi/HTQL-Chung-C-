-- =============================================================
--  CAP NHAT CSDL: them gioi tinh cho tai khoan
--  Cach chay: phpMyAdmin -> CSDL quanlychungcu -> Import -> file nay -> Go (chay 1 lan)
-- =============================================================

USE quanlychungcu;

-- gioitinh: Nam | Nữ | Khác (NULL = chua cap nhat)
ALTER TABLE users ADD COLUMN gioitinh VARCHAR(5) NULL AFTER ngaysinh;

UPDATE users SET gioitinh = 'Nam' WHERE email IN ('admin@chungcu.test', 'nam@chungcu.test', 'tung@chungcu.test');
UPDATE users SET gioitinh = 'Nữ' WHERE email IN ('mai@chungcu.test', 'thu@chungcu.test');
