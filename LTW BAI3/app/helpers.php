<?php
// Hàm tiện ích không liên quan đến giao diện: địa chỉ trang, dữ liệu vào, CSRF, upload, lỗi CSDL
defined('APP_ROOT') || exit;

/* ---------- Địa chỉ trang ---------- */
function url(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(['r' => $route] + $params);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Dữ liệu gửi lên (luôn là chuỗi đã trim) ---------- */
function post(string $key, string $default = ''): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : $default;
}

function get(string $key, string $default = ''): string
{
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : $default;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Chỉ cho phép POST cho các thao tác ghi/xoá (CSRF đã được kiểm tra trong authorize) */
function require_post(): void
{
    if (!is_post()) {
        http_response_code(405);
        exit('Method Not Allowed');
    }
}

/* ---------- Thông báo flash ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', post('csrf'))) {
        flash('warning', 'Phiên làm việc đã hết hạn hoặc file gửi lên quá lớn. Vui lòng thử lại.');
        redirect('index.php');
    }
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
    $dir = APP_ROOT . '/uploads/' . $folder;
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
    if ($path && str_starts_with($path, 'uploads/') && !str_contains($path, '..')) {
        $full = APP_ROOT . '/' . $path;
        if (is_file($full)) {
            unlink($full);
        }
    }
}

/* ---------- Lỗi CSDL ---------- */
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
