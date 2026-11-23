-- =============================================================
--  CAP NHAT CSDL: khai bao nguoi o cung phong (thanh vien)
--  Cach chay: phpMyAdmin -> chon CSDL quanlychungcu -> tab Import -> chon file nay -> Go (chay 1 lan)
--  So nguoi o cua phong = chu ho + so thanh vien (he thong tu tinh khi luu phong)
-- =============================================================

USE quanlychungcu;

-- quanhe: quan he voi chu ho (Vo, Chong, Con, Bo, Me, Nguoi thue chung...)
CREATE TABLE thanhvien (
    id_thanhvien INT AUTO_INCREMENT PRIMARY KEY,
    id_phong INT NOT NULL,
    hoten VARCHAR(100) NOT NULL,
    namsinh SMALLINT NULL,
    quanhe VARCHAR(30) NOT NULL,
    sdt VARCHAR(15) NULL,
    FOREIGN KEY (id_phong) REFERENCES phong(id_phong) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Thanh vien cho cac phong mau (chi them khi phong van dung chu ho cua du lieu mau)
INSERT INTO thanhvien (id_phong, hoten, namsinh, quanhe, sdt)
SELECT 1, 'Nguyễn Văn Hùng', 1990, 'Chồng', '0912000111' FROM phong WHERE id_phong = 1 AND id_user = 2
UNION ALL SELECT 1, 'Nguyễn Gia Bảo', 2018, 'Con', NULL FROM phong WHERE id_phong = 1 AND id_user = 2
UNION ALL SELECT 2, 'Trần Minh Khang', 2001, 'Người thuê chung', '0934000222' FROM phong WHERE id_phong = 2 AND id_user = 3
UNION ALL SELECT 13, 'Phạm Văn Lộc', 1965, 'Bố', NULL FROM phong WHERE id_phong = 13 AND id_user = 4
UNION ALL SELECT 13, 'Lê Thị Hoa', 1968, 'Mẹ', NULL FROM phong WHERE id_phong = 13 AND id_user = 4
UNION ALL SELECT 13, 'Phạm Minh Tú', 2006, 'Em', '0978000333' FROM phong WHERE id_phong = 13 AND id_user = 4;

-- Tinh lai so nguoi o cho cac phong da khai bao thanh vien
UPDATE phong p
SET p.songuoi = (p.id_user IS NOT NULL) + (SELECT COUNT(*) FROM thanhvien t WHERE t.id_phong = p.id_phong)
WHERE EXISTS (SELECT 1 FROM thanhvien t WHERE t.id_phong = p.id_phong);
