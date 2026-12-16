<?php
// Các hàm tiện ích dùng chung

/** Escape HTML để chống XSS */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Lấy giá trị từ $_POST / $_GET đã trim */
function post(string $key, $default = '')
{
    return isset($_POST[$key]) ? (is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key]) : $default;
}

function get(string $key, $default = '')
{
    return isset($_GET[$key]) ? (is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key]) : $default;
}

/* ---------- Thông báo flash ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
            . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Phiên làm việc không hợp lệ (CSRF). Hãy tải lại trang.');
    }
}

/** Chỉ cho phép POST cho các thao tác ghi/xoá */
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die('Method Not Allowed');
    }
    csrf_check();
}

/* ---------- Định dạng ---------- */
function money($amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' ₫';
}

function fdate(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

function supplier_status_badge(string $status): string
{
    $map = [
        'active'      => ['success', 'Đang hợp tác'],
        'inactive'    => ['secondary', 'Ngừng hợp tác'],
        'blacklisted' => ['danger', 'Danh sách đen'],
    ];
    [$cls, $label] = $map[$status] ?? ['light', $status];
    return '<span class="badge text-bg-' . $cls . '">' . $label . '</span>';
}

function payment_status_badge(string $status): string
{
    $map = [
        'paid'    => ['success', 'Đã thanh toán'],
        'partial' => ['warning', 'Thanh toán một phần'],
        'unpaid'  => ['danger', 'Chưa thanh toán'],
    ];
    [$cls, $label] = $map[$status] ?? ['light', $status];
    return '<span class="badge text-bg-' . $cls . '">' . $label . '</span>';
}

/** Hiển thị sao đánh giá (0-5) */
function stars($rating): string
{
    $rating = (float)$rating;
    $html = '<span class="text-warning" title="' . number_format($rating, 2) . '/5">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="bi bi-star-fill"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="bi bi-star-half"></i>';
        } else {
            $html .= '<i class="bi bi-star"></i>';
        }
    }
    return $html . '</span>';
}

/* ---------- Upload file ---------- */
/**
 * Lưu file upload vào uploads/<folder>. Trả về đường dẫn tương đối, null nếu không có file.
 * Ném RuntimeException nếu file không hợp lệ.
 */
function upload_file(string $field, string $folder, array $allowedExt, int $maxBytes = 5242880): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải file lên thất bại (mã lỗi ' . $file['error'] . ').');
    }
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('File quá lớn (tối đa ' . round($maxBytes / 1048576) . 'MB).');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Chỉ chấp nhận file: ' . implode(', ', $allowedExt) . '.');
    }
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Không lưu được file.');
    }
    return 'uploads/' . $folder . '/' . $name;
}

function delete_upload(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/')) {
        $full = __DIR__ . '/../' . $path;
        if (is_file($full)) {
            unlink($full);
        }
    }
}

/* ---------- Phân trang ---------- */
function pagination(int $total, int $page, int $perPage): string
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) {
        return '';
    }
    $query = $_GET;
    $html = '<nav><ul class="pagination pagination-sm justify-content-end mb-0">';
    for ($i = 1; $i <= $pages; $i++) {
        $query['page'] = $i;
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '">'
            . '<a class="page-link" href="?' . e(http_build_query($query)) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}

/** Danh sách lựa chọn cho <select> */
function options(array $items, $selected, string $valueKey, string $labelKey): string
{
    $html = '';
    foreach ($items as $it) {
        $sel = (string)$it[$valueKey] === (string)$selected ? ' selected' : '';
        $html .= '<option value="' . e($it[$valueKey]) . '"' . $sel . '>' . e($it[$labelKey]) . '</option>';
    }
    return $html;
}

/** Thông điệp thân thiện cho lỗi ràng buộc CSDL */
function db_error_message(PDOException $e): string
{
    $code = $e->errorInfo[1] ?? 0;
    return match ((int)$code) {
        1062 => 'Dữ liệu bị trùng (mã, mã số thuế, số hoá đơn hoặc tên đã tồn tại).',
        1451 => 'Không thể xoá vì đang có dữ liệu liên quan.',
        1452 => 'Dữ liệu tham chiếu không tồn tại.',
        3819 => 'Dữ liệu vi phạm ràng buộc kiểm tra (CHECK).',
        default => 'Lỗi CSDL: ' . $e->getMessage(),
    };
}
