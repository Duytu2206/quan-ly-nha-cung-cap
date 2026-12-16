-- =============================================================
--  CSDL QUẢN LÝ NHÀ CUNG CẤP  (MySQL 8 / MariaDB 10.4+ - XAMPP)
--  Import bằng phpMyAdmin (tab Import) hoặc:
--     mysql -u root -p < supplier_db.sql
-- =============================================================
--  Các chỉnh sửa so với sơ đồ gốc:
--   * Thêm created_at / updated_at cho các bảng chính.
--   * users: thêm email; role = ENUM('admin','customer')
--     (admin toàn quyền, customer là khách hàng chỉ được xem).
--   * suppliers.status = ENUM('active','inactive','blacklisted');
--     avg_rating là cột cache, được TRIGGER tự cập nhật khi có đánh giá.
--   * supply_transactions: invoice_number UNIQUE, thêm note,
--     remaining_amount và payment_status là cột GENERATED (tự tính),
--     CHECK paid_amount <= total_amount, due_date >= transaction_date.
--   * supplier_evaluations: điểm 1..5 có CHECK, overall_score GENERATED,
--     mỗi NCC chỉ được 1 người đánh giá 1 lần / ngày (UNIQUE).
--   * supplier_contacts: tối đa 1 người liên hệ chính được xử lý ở backend.
--   * Quan hệ: categories->suppliers RESTRICT, suppliers->contacts CASCADE,
--     suppliers->transactions RESTRICT, suppliers->evaluations CASCADE,
--     users->transactions/evaluations RESTRICT.
-- =============================================================

DROP DATABASE IF EXISTS supplier_db;
CREATE DATABASE supplier_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE supplier_db;

-- ---------- users ----------
CREATE TABLE users (
    user_id        INT AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NULL,
    role           ENUM('admin','customer') NOT NULL DEFAULT 'customer',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- supplier_categories ----------
CREATE TABLE supplier_categories (
    category_id    INT AUTO_INCREMENT PRIMARY KEY,
    category_name  VARCHAR(100) NOT NULL UNIQUE,
    description    VARCHAR(255) NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- suppliers ----------
CREATE TABLE suppliers (
    supplier_id    INT AUTO_INCREMENT PRIMARY KEY,
    supplier_code  VARCHAR(20)  NOT NULL UNIQUE,
    category_id    INT          NOT NULL,
    supplier_name  VARCHAR(150) NOT NULL,
    tax_code       VARCHAR(20)  NOT NULL UNIQUE,
    email          VARCHAR(100) NULL,
    phone          VARCHAR(20)  NULL,
    address        VARCHAR(255) NULL,
    logo_url       VARCHAR(255) NULL,
    credit_limit   DECIMAL(15,2) NOT NULL DEFAULT 0,
    avg_rating     DECIMAL(3,2)  NOT NULL DEFAULT 0,   -- cache, cập nhật bằng trigger
    status         ENUM('active','inactive','blacklisted') NOT NULL DEFAULT 'active',
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_credit_limit CHECK (credit_limit >= 0),
    CONSTRAINT fk_suppliers_category FOREIGN KEY (category_id)
        REFERENCES supplier_categories(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- supplier_contacts ----------
CREATE TABLE supplier_contacts (
    contact_id     INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id    INT          NOT NULL,
    full_name      VARCHAR(100) NOT NULL,
    position       VARCHAR(100) NULL,
    email          VARCHAR(100) NULL,
    phone          VARCHAR(20)  NULL,
    is_primary     TINYINT(1)   NOT NULL DEFAULT 0,
    CONSTRAINT fk_contacts_supplier FOREIGN KEY (supplier_id)
        REFERENCES suppliers(supplier_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- supply_transactions ----------
CREATE TABLE supply_transactions (
    transaction_id    INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id       INT          NOT NULL,
    invoice_number    VARCHAR(50)  NOT NULL UNIQUE,
    transaction_date  DATE         NOT NULL,
    due_date          DATE         NOT NULL,
    total_amount      DECIMAL(15,2) NOT NULL,
    paid_amount       DECIMAL(15,2) NOT NULL DEFAULT 0,
    remaining_amount  DECIMAL(15,2) AS (total_amount - paid_amount) STORED,
    payment_status    VARCHAR(10) AS (
        CASE
            WHEN paid_amount = 0             THEN 'unpaid'
            WHEN paid_amount >= total_amount THEN 'paid'
            ELSE 'partial'
        END) STORED,
    invoice_file_path VARCHAR(255) NULL,
    note              VARCHAR(255) NULL,
    created_by        INT NOT NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_amounts CHECK (total_amount > 0 AND paid_amount >= 0 AND paid_amount <= total_amount),
    CONSTRAINT chk_dates   CHECK (due_date >= transaction_date),
    CONSTRAINT fk_trans_supplier FOREIGN KEY (supplier_id)
        REFERENCES suppliers(supplier_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_trans_user FOREIGN KEY (created_by)
        REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- supplier_evaluations ----------
CREATE TABLE supplier_evaluations (
    evaluation_id    INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id      INT     NOT NULL,
    evaluation_date  DATE    NOT NULL,
    quality_score    TINYINT NOT NULL,
    delivery_score   TINYINT NOT NULL,
    service_score    TINYINT NOT NULL,
    overall_score    DECIMAL(3,2) AS (ROUND((quality_score + delivery_score + service_score) / 3, 2)) STORED,
    comment          TEXT NULL,
    evaluated_by     INT NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_scores CHECK (quality_score  BETWEEN 1 AND 5
                             AND delivery_score BETWEEN 1 AND 5
                             AND service_score  BETWEEN 1 AND 5),
    CONSTRAINT uq_eval_once_per_day UNIQUE (supplier_id, evaluated_by, evaluation_date),
    CONSTRAINT fk_eval_supplier FOREIGN KEY (supplier_id)
        REFERENCES suppliers(supplier_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_eval_user FOREIGN KEY (evaluated_by)
        REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_suppliers_name   ON suppliers(supplier_name);
CREATE INDEX idx_trans_status     ON supply_transactions(payment_status);
CREATE INDEX idx_trans_due        ON supply_transactions(due_date);

-- ---------- Triggers: cập nhật cache suppliers.avg_rating ----------
DELIMITER $$
CREATE TRIGGER trg_eval_after_insert AFTER INSERT ON supplier_evaluations
FOR EACH ROW
BEGIN
    UPDATE suppliers
       SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                           FROM supplier_evaluations WHERE supplier_id = NEW.supplier_id)
     WHERE supplier_id = NEW.supplier_id;
END$$

CREATE TRIGGER trg_eval_after_update AFTER UPDATE ON supplier_evaluations
FOR EACH ROW
BEGIN
    UPDATE suppliers
       SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                           FROM supplier_evaluations WHERE supplier_id = NEW.supplier_id)
     WHERE supplier_id = NEW.supplier_id;
    -- Nếu đổi nhà cung cấp của đánh giá thì tính lại cho NCC cũ
    IF OLD.supplier_id <> NEW.supplier_id THEN
        UPDATE suppliers
           SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                               FROM supplier_evaluations WHERE supplier_id = OLD.supplier_id)
         WHERE supplier_id = OLD.supplier_id;
    END IF;
END$$

CREATE TRIGGER trg_eval_after_delete AFTER DELETE ON supplier_evaluations
FOR EACH ROW
BEGIN
    UPDATE suppliers
       SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                           FROM supplier_evaluations WHERE supplier_id = OLD.supplier_id)
     WHERE supplier_id = OLD.supplier_id;
END$$
DELIMITER ;

-- ---------- View: công nợ theo nhà cung cấp ----------
CREATE VIEW v_supplier_debt AS
SELECT s.supplier_id, s.supplier_code, s.supplier_name, s.credit_limit,
       COUNT(t.transaction_id)             AS total_transactions,
       COALESCE(SUM(t.total_amount), 0)     AS total_amount,
       COALESCE(SUM(t.paid_amount), 0)      AS paid_amount,
       COALESCE(SUM(t.remaining_amount), 0) AS debt_amount
  FROM suppliers s
  LEFT JOIN supply_transactions t ON t.supplier_id = s.supplier_id
 GROUP BY s.supplier_id, s.supplier_code, s.supplier_name, s.credit_limit;

-- =============================================================
--  DỮ LIỆU MẪU
-- =============================================================
-- Mật khẩu mẫu ghi dạng "plain:<mật khẩu>"; lần đăng nhập đầu tiên
-- backend sẽ tự đổi sang password_hash() (bcrypt).  Mật khẩu: 123456
INSERT INTO users (username, password_hash, full_name, email, role, is_active) VALUES
('admin',  'plain:123456', 'Quản trị viên',   'admin@ncc.vn',  'admin', 1),
('khachhang1', 'plain:123456', 'Nguyễn Văn An', 'an.nv@ncc.vn',  'customer', 1),
('khachhang2', 'plain:123456', 'Trần Thị Bình', 'binh.tt@ncc.vn','customer', 1);

INSERT INTO supplier_categories (category_name, description) VALUES
('Nguyên vật liệu',   'Cung cấp nguyên liệu thô cho sản xuất'),
('Thiết bị điện tử',  'Máy tính, linh kiện, thiết bị văn phòng'),
('Văn phòng phẩm',    'Giấy, bút, dụng cụ văn phòng'),
('Vận chuyển - Logistics', 'Dịch vụ vận tải, kho bãi'),
('Thực phẩm',         'Thực phẩm, đồ uống cho căng tin');

INSERT INTO suppliers (supplier_code, category_id, supplier_name, tax_code, email, phone, address, credit_limit, status) VALUES
('NCC001', 1, 'Công ty TNHH Thép Hòa Phát',        '0100100001', 'sales@thephp.vn',      '02438123456', 'KCN Phố Nối A, Hưng Yên',         500000000, 'active'),
('NCC002', 2, 'Công ty CP Thế Giới Số',            '0100100002', 'b2b@thegioiso.vn',     '02838111222', '120 Lê Lợi, Q.1, TP.HCM',         300000000, 'active'),
('NCC003', 3, 'Văn phòng phẩm Hồng Hà',            '0100100003', 'kd@vpphongha.vn',      '02438999888', '25 Lý Thường Kiệt, Hà Nội',        50000000, 'active'),
('NCC004', 4, 'Công ty Giao vận Nhanh Việt',       '0100100004', 'cs@nhanhviet.vn',      '19001234',    '88 Nguyễn Văn Linh, Đà Nẵng',     150000000, 'active'),
('NCC005', 5, 'Công ty Thực phẩm Sạch Xanh',       '0100100005', 'order@sachxanh.vn',    '02873001122', '15 Phạm Văn Đồng, Thủ Đức',        80000000, 'inactive'),
('NCC006', 2, 'Công ty TNHH Linh kiện Phương Nam', '0100100006', 'info@phuongnam.vn',    '02923777666', '47 Hòa Bình, Cần Thơ',            200000000, 'active'),
('NCC007', 1, 'Công ty Nhựa Tiền Phong',           '0100100007', 'sale@nhuatp.vn',       '02253555444', 'Số 2 An Đà, Hải Phòng',           250000000, 'blacklisted');

INSERT INTO supplier_contacts (supplier_id, full_name, position, email, phone, is_primary) VALUES
(1, 'Lê Văn Cường',   'Trưởng phòng kinh doanh', 'cuong.lv@thephp.vn',   '0912345678', 1),
(1, 'Phạm Thị Dung',  'Kế toán',                 'dung.pt@thephp.vn',    '0912345679', 0),
(2, 'Hoàng Minh Đức', 'Account Manager',         'duc.hm@thegioiso.vn',  '0987654321', 1),
(3, 'Vũ Thị Hà',      'Nhân viên kinh doanh',    'ha.vt@vpphongha.vn',   '0903111222', 1),
(4, 'Đỗ Quang Huy',   'Điều phối viên',          'huy.dq@nhanhviet.vn',  '0935666777', 1),
(5, 'Ngô Thị Lan',    'Quản lý đơn hàng',        'lan.nt@sachxanh.vn',   '0977888999', 1),
(6, 'Bùi Văn Long',   'Giám đốc',                'long.bv@phuongnam.vn', '0918222333', 1);

INSERT INTO supply_transactions (supplier_id, invoice_number, transaction_date, due_date, total_amount, paid_amount, note, created_by) VALUES
(1, 'HD2026-0001', '2026-07-05', '2026-08-05', 120000000, 120000000, 'Thép cuộn đợt 1', 1),
(1, 'HD2026-0002', '2026-08-12', '2026-09-12',  95000000,  40000000, 'Thép tấm',        1),
(2, 'HD2026-0003', '2026-08-20', '2026-09-20',  65500000,         0, '20 laptop văn phòng', 1),
(3, 'HD2026-0004', '2026-09-01', '2026-10-01',   8750000,   8750000, 'Văn phòng phẩm quý 3', 1),
(4, 'HD2026-0005', '2026-09-10', '2026-11-10',  32000000,  10000000, 'Vận chuyển hàng miền Trung', 1),
(6, 'HD2026-0006', '2026-10-02', '2026-11-30',  47800000,         0, 'Linh kiện máy chủ', 1),
(2, 'HD2026-0007', '2026-10-15', '2026-11-15',  12300000,  12300000, 'Màn hình 24 inch', 1);

INSERT INTO supplier_evaluations (supplier_id, evaluation_date, quality_score, delivery_score, service_score, comment, evaluated_by) VALUES
(1, '2026-08-10', 5, 4, 5, 'Chất lượng thép tốt, giao đúng hẹn.', 1),
(1, '2026-09-15', 4, 4, 4, 'Ổn định.', 1),
(2, '2026-09-01', 4, 3, 5, 'Hàng tốt nhưng giao trễ 2 ngày.', 1),
(3, '2026-09-05', 4, 5, 4, NULL, 1),
(4, '2026-09-20', 3, 4, 3, 'Thái độ tài xế cần cải thiện.', 1),
(6, '2026-10-10', 5, 5, 4, 'Rất hài lòng.', 1),
(7, '2026-06-01', 1, 2, 1, 'Hàng lỗi nhiều, đã đưa vào danh sách đen.', 1);
