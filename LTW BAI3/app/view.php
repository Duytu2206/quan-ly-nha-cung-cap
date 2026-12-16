<?php
// Hàm hỗ trợ hiển thị: các thành phần giao diện dùng lại ở nhiều trang
defined('APP_ROOT') || exit;

/** Escape HTML để chống XSS */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Địa chỉ trang đã escape, dùng trong thuộc tính HTML */
function href(string $route, array $params = []): string
{
    return e(url($route, $params));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Trường ẩn giữ tên trang cho các form lọc dùng phương thức GET */
function route_field(string $route): string
{
    return '<input type="hidden" name="r" value="' . e($route) . '">';
}

function render_flash(): string
{
    $icons = ['success' => 'check-circle', 'danger' => 'x-circle', 'warning' => 'exclamation-triangle', 'info' => 'info-circle'];
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $icon = $icons[$f['type']] ?? 'info-circle';
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
            . '<i class="bi bi-' . $icon . ' me-2"></i>' . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

function render_errors(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $items = '';
    foreach ($errors as $err) {
        $items .= '<li>' . e($err) . '</li>';
    }
    return '<div class="alert alert-danger" role="alert"><ul class="mb-0 ps-3">' . $items . '</ul></div>';
}

/* ---------- Định dạng ---------- */
function money($amount): string
{
    return number_format((float)$amount, 0, ',', '.') . "\u{00A0}₫";
}

function fdate(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

/* ---------- Thành phần giao diện ---------- */
function page_header(string $title, string $subtitle = '', string $actions = ''): string
{
    return '<div class="page-header"><div><h1>' . e($title) . '</h1>'
        . ($subtitle !== '' ? '<p>' . e($subtitle) . '</p>' : '') . '</div>'
        . ($actions !== '' ? '<div class="page-actions">' . $actions . '</div>' : '') . '</div>';
}

function back_link(string $route, array $params, string $label): string
{
    return '<a class="back-link" href="' . href($route, $params) . '"><i class="bi bi-arrow-left"></i> ' . e($label) . '</a>';
}

/** Ô số liệu. $tone: accent | good | warn | bad */
function stat_card(string $label, string $value, string $icon, string $tone = 'accent', string $note = ''): string
{
    return '<div class="stat-card"><span class="stat-icon tone-' . e($tone) . '"><i class="bi bi-' . e($icon) . '"></i></span>'
        . '<div class="stat-body"><div class="stat-label">' . e($label) . '</div>'
        . '<div class="stat-value">' . e($value) . '</div>'
        . ($note !== '' ? '<div class="stat-note">' . e($note) . '</div>' : '') . '</div></div>';
}

function empty_state(string $message, string $icon = 'inbox'): string
{
    return '<div class="empty-state"><i class="bi bi-' . e($icon) . '"></i><p>' . e($message) . '</p></div>';
}

function pill(string $tone, string $label): string
{
    return '<span class="pill pill-' . e($tone) . '">' . e($label) . '</span>';
}

function supplier_status_badge(string $status): string
{
    $map = [
        'active'      => ['good', 'Đang hợp tác'],
        'inactive'    => ['muted', 'Ngừng hợp tác'],
        'blacklisted' => ['bad', 'Danh sách đen'],
    ];
    [$tone, $label] = $map[$status] ?? ['muted', $status];
    return pill($tone, $label);
}

function payment_status_badge(string $status): string
{
    $map = [
        'paid'    => ['good', 'Đã thanh toán'],
        'partial' => ['warn', 'Trả một phần'],
        'unpaid'  => ['bad', 'Chưa thanh toán'],
    ];
    [$tone, $label] = $map[$status] ?? ['muted', $status];
    return pill($tone, $label);
}

/** Hiển thị sao đánh giá (0-5) */
function stars($rating): string
{
    $rating = (float)$rating;
    $html = '<span class="stars" role="img" aria-label="' . number_format($rating, 1) . ' trên 5 sao" title="' . number_format($rating, 2) . '/5">';
    for ($i = 1; $i <= 5; $i++) {
        $icon = $rating >= $i ? 'star-fill' : ($rating >= $i - 0.5 ? 'star-half' : 'star');
        $html .= '<i class="bi bi-' . $icon . '"></i>';
    }
    return $html . '</span>';
}

/** Logo nhà cung cấp, hoặc chữ cái đầu của tên riêng nếu chưa có logo. $size: '' | lg */
function supplier_logo(array $s, string $size = ''): string
{
    $cls = 'logo' . ($size ? ' logo-' . $size : '');
    if (!empty($s['logo_url'])) {
        return '<img src="' . e($s['logo_url']) . '" class="' . $cls . '" alt="">';
    }
    $name = preg_replace('/^((công ty|cty|tnhh|cổ phần|cp)\s+)+/iu', '', (string)$s['supplier_name']);
    $hue  = crc32((string)$s['supplier_name']) % 5;
    return '<span class="' . $cls . ' logo-tint-' . $hue . '" aria-hidden="true">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
}

/* ---------- Phân trang ---------- */
function pagination(int $total, int $page, int $perPage): string
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) {
        return '';
    }
    $query = $_GET;
    $html = '<nav class="card-pagination" aria-label="Phân trang"><ul class="pagination pagination-sm justify-content-end mb-0">';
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
