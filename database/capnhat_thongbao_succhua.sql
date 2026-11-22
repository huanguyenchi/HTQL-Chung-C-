-- =============================================================
--  CAP NHAT CSDL (giu nguyen du lieu dang co)
--  Them: suc chua phong + bang thong bao
--  Cach chay: phpMyAdmin -> chon CSDL quanlychungcu -> tab SQL (hoac Import) -> chay file nay 1 lan
-- =============================================================

USE quanlychungcu;

-- Suc chua (so nguoi toi da) cua phong
ALTER TABLE phong ADD COLUMN succhua TINYINT NOT NULL DEFAULT 4 AFTER songuoi;
UPDATE phong SET succhua = songuoi WHERE songuoi > succhua;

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

INSERT INTO thongbao (id_ql, tieude, noidung, loai, id_toa, id_user, ghim, created_at, updated_at)
SELECT id_user, 'Chào mừng đến với trang thông báo', 'Từ nay ban quản lý sẽ gửi các thông báo về bảo trì, thu phí và sự kiện của chung cư tại đây.', 'chung', NULL, NULL, 0, NOW(), NOW()
FROM users WHERE quyen = 1 ORDER BY id_user LIMIT 1;
