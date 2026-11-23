-- =============================================================
--  CSDL: quanlychungcu  -  He thong quan ly toa chung cu
--  Import bang phpMyAdmin: chon tab Import -> chon file nay -> Go
--  Mat khau cua tat ca tai khoan mau: 123456
-- =============================================================

CREATE DATABASE IF NOT EXISTS quanlychungcu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quanlychungcu;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS thongbao_dadoc, thongbao, hoadon, nuoc, dien, hopdong, yeucau_thanhvien, thanhvien, phong, tang, toa, users;
SET FOREIGN_KEY_CHECKS = 1;

-- quyen: 1 = quan ly, 2 = cu dan
-- trangthai: 1 = hoat dong, 0 = bi khoa, 2 = cho duyet
-- gioitinh: Nam | Nữ | Khác
-- nguon: dangky = cu dan tu dang ky (phai duyet) | quanly = quan ly tao truc tiep; id_nguoitao: quan ly da tao
-- duyet_ketqua: duyet | tuchoi; id_nguoiduyet, duyet_luc: ai duyet / tu choi, luc nao
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    ten VARCHAR(100) NOT NULL,
    ngaysinh DATE NULL,
    gioitinh VARCHAR(5) NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    sdt VARCHAR(15) NOT NULL,
    stk VARCHAR(30) NULL,
    ghichu_dangky TEXT NULL,
    password VARCHAR(255) NOT NULL,
    quyen TINYINT NOT NULL DEFAULT 2,
    trangthai TINYINT NOT NULL DEFAULT 1,
    nguon VARCHAR(10) NOT NULL DEFAULT 'quanly',
    id_nguoitao INT NULL,
    duyet_ketqua VARCHAR(10) NULL,
    id_nguoiduyet INT NULL,
    duyet_luc DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE toa (
    id_toa INT AUTO_INCREMENT PRIMARY KEY,
    ten_toa VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tang (
    id_tang INT AUTO_INCREMENT PRIMARY KEY,
    id_toa INT NOT NULL,
    ten_tang VARCHAR(50) NOT NULL,
    UNIQUE (id_toa, ten_tang),
    FOREIGN KEY (id_toa) REFERENCES toa(id_toa)
) ENGINE=InnoDB;

-- id_user: cu dan dang o phong (NULL = phong trong), songuoi: so nguoi dang o, succhua: so nguoi toi da
CREATE TABLE phong (
    id_phong INT AUTO_INCREMENT PRIMARY KEY,
    id_tang INT NOT NULL,
    ten_phong VARCHAR(50) NOT NULL,
    id_user INT NULL UNIQUE,
    songuoi TINYINT NOT NULL DEFAULT 0,
    succhua TINYINT NOT NULL DEFAULT 4,
    UNIQUE (id_tang, ten_phong),
    FOREIGN KEY (id_tang) REFERENCES tang(id_tang),
    FOREIGN KEY (id_user) REFERENCES users(id_user)
) ENGINE=InnoDB;

-- Nguoi o cung phong voi chu ho; quanhe: Vo, Chong, Con, Bo, Me, Nguoi thue chung...
-- songuoi cua phong = chu ho + so thanh vien
CREATE TABLE thanhvien (
    id_thanhvien INT AUTO_INCREMENT PRIMARY KEY,
    id_phong INT NOT NULL,
    hoten VARCHAR(100) NOT NULL,
    namsinh SMALLINT NULL,
    quanhe VARCHAR(30) NOT NULL,
    sdt VARCHAR(15) NULL,
    FOREIGN KEY (id_phong) REFERENCES phong(id_phong) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Cu dan de nghi them / bao chuyen di nguoi o cung, quan ly duyet
-- loai: them | xoa ; trangthai: 0 = cho duyet, 1 = da duyet, 2 = tu choi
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

CREATE TABLE hopdong (
    id_hopdong INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_ql INT NOT NULL,
    id_phong INT NOT NULL,
    noidung TEXT NULL,
    gia INT NOT NULL,
    ngaybatdau DATE NOT NULL,
    ngayketthuc DATE NOT NULL,
    xacnhan_ql DATETIME NULL,
    xacnhan_cd DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (id_user) REFERENCES users(id_user),
    FOREIGN KEY (id_ql) REFERENCES users(id_user),
    FOREIGN KEY (id_phong) REFERENCES phong(id_phong)
) ENGINE=InnoDB;

CREATE TABLE dien (
    id_dien INT AUTO_INCREMENT PRIMARY KEY,
    id_phong INT NOT NULL,
    thoigian DATE NOT NULL,
    chiso_cu INT NOT NULL,
    chiso_moi INT NOT NULL,
    dongia INT NOT NULL,
    FOREIGN KEY (id_phong) REFERENCES phong(id_phong)
) ENGINE=InnoDB;

CREATE TABLE nuoc (
    id_nuoc INT AUTO_INCREMENT PRIMARY KEY,
    id_phong INT NOT NULL,
    thoigian DATE NOT NULL,
    chiso_cu INT NOT NULL,
    chiso_moi INT NOT NULL,
    dongia INT NOT NULL,
    FOREIGN KEY (id_phong) REFERENCES phong(id_phong)
) ENGINE=InnoDB;

-- tinhtrang: 0 = chua thanh toan, 1 = da thanh toan
CREATE TABLE hoadon (
    id_hoadon INT AUTO_INCREMENT PRIMARY KEY,
    id_phong INT NOT NULL,
    id_dien INT NOT NULL,
    id_nuoc INT NOT NULL,
    thoigian DATE NOT NULL,
    tienphong INT NOT NULL DEFAULT 0,
    tiendien INT NOT NULL,
    tiennuoc INT NOT NULL,
    khac VARCHAR(100) NULL,
    thuthem INT NOT NULL DEFAULT 0,
    thanhtien INT NOT NULL,
    tinhtrang TINYINT NOT NULL DEFAULT 0,
    ngaythanhtoan DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE (id_phong, thoigian),
    FOREIGN KEY (id_phong) REFERENCES phong(id_phong),
    FOREIGN KEY (id_dien) REFERENCES dien(id_dien),
    FOREIGN KEY (id_nuoc) REFERENCES nuoc(id_nuoc)
) ENGINE=InnoDB;

-- loai: chung | khancap | baotri | thuphi
-- Pham vi nhan: id_user co gia tri = gui rieng 1 cu dan; id_toa co gia tri = gui ca toa; ca hai NULL = tat ca cu dan
CREATE TABLE thongbao (
    id_thongbao INT AUTO_INCREMENT PRIMARY KEY,
    id_ql INT NOT NULL,
    tieude VARCHAR(200) NOT NULL,
    noidung TEXT NOT NULL,
    loai VARCHAR(20) NOT NULL DEFAULT 'chung',
    id_toa INT NULL,
    id_user INT NULL,
    ghim TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (id_ql) REFERENCES users(id_user),
    FOREIGN KEY (id_toa) REFERENCES toa(id_toa),
    FOREIGN KEY (id_user) REFERENCES users(id_user)
) ENGINE=InnoDB;

-- Cu dan nao da doc thong bao nao
CREATE TABLE thongbao_dadoc (
    id_thongbao INT NOT NULL,
    id_user INT NOT NULL,
    thoigian DATETIME NOT NULL,
    PRIMARY KEY (id_thongbao, id_user),
    FOREIGN KEY (id_thongbao) REFERENCES thongbao(id_thongbao) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- xacnhan_ql / xacnhan_cd: thoi diem ben cho thue / ben thue xac nhan dien tu dong y hop dong (NULL = chua xac nhan)
-- ---------------- Du lieu mau ----------------
INSERT INTO users (ten, ngaysinh, gioitinh, email, sdt, stk, ghichu_dangky, password, quyen, trangthai, created_at, updated_at) VALUES
('Nguyễn Văn Quản', '1990-05-12', 'Nam', 'admin@chungcu.test', '0901234567', '0123456789 (Vietcombank)', NULL, '$2y$10$uP3QOOHLwjPbR/eknT/DNOIJ01Sks6zBxzQ32vlx4j.ecztZLKDCi', 1, 1, NOW(), NOW()),
('Trần Thị Mai', '1998-03-20', 'Nữ', 'mai@chungcu.test', '0912345678', NULL, NULL, '$2y$10$uP3QOOHLwjPbR/eknT/DNOIJ01Sks6zBxzQ32vlx4j.ecztZLKDCi', 2, 1, NOW(), NOW()),
('Lê Hoàng Nam', '1995-11-02', 'Nam', 'nam@chungcu.test', '0923456789', NULL, NULL, '$2y$10$uP3QOOHLwjPbR/eknT/DNOIJ01Sks6zBxzQ32vlx4j.ecztZLKDCi', 2, 1, NOW(), NOW()),
('Phạm Minh Thư', '2000-07-15', 'Nữ', 'thu@chungcu.test', '0934567890', NULL, NULL, '$2y$10$uP3QOOHLwjPbR/eknT/DNOIJ01Sks6zBxzQ32vlx4j.ecztZLKDCi', 2, 1, NOW(), NOW()),
('Võ Thanh Tùng', '1999-09-09', 'Nam', 'tung@chungcu.test', '0945678901', NULL, 'Mình muốn thuê phòng B102 từ đầu tháng 11, đi 2 người.', '$2y$10$uP3QOOHLwjPbR/eknT/DNOIJ01Sks6zBxzQ32vlx4j.ecztZLKDCi', 2, 2, NOW(), NOW());

-- Tai khoan co ghi chu dang ky la cu dan tu dang ky; cac tai khoan khac do quan ly (id 1) tao
UPDATE users SET nguon = 'dangky' WHERE ghichu_dangky IS NOT NULL;
UPDATE users SET id_nguoitao = 1 WHERE nguon = 'quanly' AND id_user <> 1;

INSERT INTO toa (ten_toa) VALUES ('A'), ('B');

INSERT INTO tang (id_toa, ten_tang) VALUES
(1, 'Tầng 1'), (1, 'Tầng 2'), (1, 'Tầng 3'),
(2, 'Tầng 1'), (2, 'Tầng 2'), (2, 'Tầng 3');

INSERT INTO phong (id_tang, ten_phong) VALUES
(1, 'A101'),
(1, 'A102'),
(1, 'A103'),
(1, 'A104'),
(2, 'A201'),
(2, 'A202'),
(2, 'A203'),
(2, 'A204'),
(3, 'A301'),
(3, 'A302'),
(3, 'A303'),
(3, 'A304'),
(4, 'B101'),
(4, 'B102'),
(4, 'B103'),
(4, 'B104'),
(5, 'B201'),
(5, 'B202'),
(5, 'B203'),
(5, 'B204'),
(6, 'B301'),
(6, 'B302'),
(6, 'B303'),
(6, 'B304');

-- Cu dan dang o: Mai - A101, Nam - A102, Thu - B101
UPDATE phong SET id_user = 2, songuoi = 3 WHERE id_phong = 1;
UPDATE phong SET id_user = 3, songuoi = 2 WHERE id_phong = 2;
UPDATE phong SET id_user = 4, songuoi = 4 WHERE id_phong = 13;

-- Nguoi o cung phong
INSERT INTO thanhvien (id_phong, hoten, namsinh, quanhe, sdt) VALUES
(1, 'Nguyễn Văn Hùng', 1990, 'Chồng', '0912000111'),
(1, 'Nguyễn Gia Bảo', 2018, 'Con', NULL),
(2, 'Trần Minh Khang', 2001, 'Người thuê chung', '0934000222'),
(13, 'Phạm Văn Lộc', 1965, 'Bố', NULL),
(13, 'Lê Thị Hoa', 1968, 'Mẹ', NULL),
(13, 'Phạm Minh Tú', 2006, 'Em', '0978000333');

INSERT INTO hopdong (id_user, id_ql, id_phong, noidung, gia, ngaybatdau, ngayketthuc, created_at, updated_at) VALUES
(2, 1, 1, 'Thuê căn hộ A101, đặt cọc 1 tháng, thanh toán trước ngày 5 hằng tháng.', 4500000, '2026-04-01', '2027-03-31', NOW(), NOW()),
(3, 1, 2, 'Thuê căn hộ A102, đặt cọc 1 tháng, thanh toán trước ngày 5 hằng tháng.', 5000000, '2026-04-01', '2026-11-01', NOW(), NOW()),
(4, 1, 13, 'Thuê căn hộ B101, đặt cọc 1 tháng, thanh toán trước ngày 5 hằng tháng.', 4000000, '2026-04-01', '2027-03-31', NOW(), NOW());

INSERT INTO dien (id_phong, thoigian, chiso_cu, chiso_moi, dongia) VALUES
(1, '2026-08-01', 100, 220, 3500),
(1, '2026-09-01', 220, 340, 3500),
(2, '2026-08-01', 140, 275, 3500),
(2, '2026-09-01', 275, 410, 3500),
(13, '2026-08-01', 180, 330, 3500),
(13, '2026-09-01', 330, 480, 3500);

INSERT INTO nuoc (id_phong, thoigian, chiso_cu, chiso_moi, dongia) VALUES
(1, '2026-08-01', 20, 28, 15000),
(1, '2026-09-01', 28, 36, 15000),
(2, '2026-08-01', 25, 34, 15000),
(2, '2026-09-01', 34, 43, 15000),
(13, '2026-08-01', 30, 40, 15000),
(13, '2026-09-01', 40, 50, 15000);

INSERT INTO hoadon (id_phong, id_dien, id_nuoc, thoigian, tienphong, tiendien, tiennuoc, khac, thuthem, thanhtien, tinhtrang, ngaythanhtoan, created_at, updated_at) VALUES
(1, 1, 1, '2026-08-01', 4500000, 420000, 120000, 'Phí vệ sinh', 50000, 5090000, 1, '2026-09-05 19:30:00', '2026-08-28 08:00:00', '2026-08-28 08:00:00'),
(1, 2, 2, '2026-09-01', 4500000, 420000, 120000, 'Phí vệ sinh', 50000, 5090000, 0, NULL, '2026-09-28 08:00:00', '2026-09-28 08:00:00'),
(2, 3, 3, '2026-08-01', 5000000, 472500, 135000, 'Phí vệ sinh', 50000, 5657500, 1, '2026-09-05 19:30:00', '2026-08-28 08:00:00', '2026-08-28 08:00:00'),
(2, 4, 4, '2026-09-01', 5000000, 472500, 135000, 'Phí vệ sinh', 50000, 5657500, 0, NULL, '2026-09-28 08:00:00', '2026-09-28 08:00:00'),
(13, 5, 5, '2026-08-01', 4000000, 525000, 150000, 'Phí vệ sinh', 50000, 4725000, 1, '2026-09-05 19:30:00', '2026-08-28 08:00:00', '2026-08-28 08:00:00'),
(13, 6, 6, '2026-09-01', 4000000, 525000, 150000, 'Phí vệ sinh', 50000, 4725000, 0, NULL, '2026-09-28 08:00:00', '2026-09-28 08:00:00');

INSERT INTO thongbao (id_ql, tieude, noidung, loai, id_toa, id_user, ghim, created_at, updated_at) VALUES
(1, 'Lịch cúp nước bảo trì bồn chứa', 'Ban quản lý sẽ vệ sinh bồn nước tòa A vào 8:00–11:00 sáng Chủ nhật tuần này. Trong thời gian này nước sẽ bị cúp, cư dân vui lòng trữ nước trước.', 'baotri', 1, NULL, 0, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(1, 'Nhắc thanh toán hóa đơn tháng 09/2026', 'Hạn thanh toán hóa đơn là ngày 5 hằng tháng. Cư dân có thể quét mã QR trong trang Hóa đơn để thanh toán nhanh.', 'thuphi', NULL, NULL, 1, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(1, 'Diễn tập phòng cháy chữa cháy', 'Toàn bộ chung cư diễn tập PCCC lúc 15:00 thứ Bảy. Khi nghe chuông báo, cư dân di chuyển xuống sảnh theo cầu thang bộ.', 'khancap', NULL, NULL, 0, NOW(), NOW());

-- Hop dong mau: ban quan ly da xac nhan; Mai va Thu da xac nhan, Nam chua
UPDATE hopdong SET xacnhan_ql = created_at;
UPDATE hopdong SET xacnhan_cd = created_at WHERE id_hopdong IN (1, 3);
