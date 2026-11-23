-- =============================================================
--  CAP NHAT CSDL: cu dan de nghi them / bao chuyen di nguoi o cung, quan ly duyet
--  Can chay capnhat_thanhvien.sql truoc. Cach chay: phpMyAdmin -> CSDL quanlychungcu -> Import -> file nay -> Go (1 lan)
-- =============================================================

USE quanlychungcu;

-- loai: them = de nghi them nguoi o cung | xoa = bao nguoi o cung da chuyen di
-- trangthai: 0 = cho duyet, 1 = da duyet, 2 = tu choi
CREATE TABLE yeucau_thanhvien (
    id_yeucau INT AUTO_INCREMENT PRIMARY KEY,
    id_phong INT NOT NULL,
    id_user INT NOT NULL,
    loai VARCHAR(10) NOT NULL,
    id_thanhvien INT NULL,
    hoten VARCHAR(100) NOT NULL,
    namsinh SMALLINT NULL,
    quanhe VARCHAR(30) NULL,
    sdt VARCHAR(15) NULL,
    ghichu VARCHAR(255) NULL,
    trangthai TINYINT NOT NULL DEFAULT 0,
    lydo_tuchoi VARCHAR(255) NULL,
    id_ql INT NULL,
    xuly_luc DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (id_phong) REFERENCES phong(id_phong) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_thanhvien) REFERENCES thanhvien(id_thanhvien) ON DELETE SET NULL,
    FOREIGN KEY (id_ql) REFERENCES users(id_user)
) ENGINE=InnoDB;
