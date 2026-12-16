<?php
// Xử lý thêm / sửa / xoá người liên hệ, gọi từ trang chi tiết nhà cung cấp (admin)
defined('APP_ROOT') || exit;
require_post();

$pdo    = db();
$action = get('action');

if ($action === 'delete') {
    $id = (int)post('id');
    $q = $pdo->prepare('SELECT supplier_id FROM supplier_contacts WHERE contact_id = ?');
    $q->execute([$id]);
    $supplierId = (int)$q->fetchColumn();
    $pdo->prepare('DELETE FROM supplier_contacts WHERE contact_id = ?')->execute([$id]);
    flash('success', 'Đã xoá người liên hệ.');
    redirect(url('suppliers.view', ['id' => $supplierId, 'tab' => 'contacts']));
}

$supplierId = (int)post('supplier_id');
$contactId  = (int)post('contact_id');
$fullName   = post('full_name');
$email      = post('email');
$phone      = post('phone');
$isPrimary  = post('is_primary') ? 1 : 0;
$back       = url('suppliers.view', ['id' => $supplierId, 'tab' => 'contacts']);

if ($fullName === '') {
    flash('danger', 'Họ tên người liên hệ là bắt buộc.');
    redirect($back);
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('danger', 'Email người liên hệ không hợp lệ.');
    redirect($back);
}
if ($phone !== '' && !preg_match('/^[0-9+ ]{8,20}$/', $phone)) {
    flash('danger', 'Số điện thoại không hợp lệ.');
    redirect($back);
}

try {
    $pdo->beginTransaction();
    // Mỗi nhà cung cấp chỉ có 1 người liên hệ chính
    if ($isPrimary) {
        $pdo->prepare('UPDATE supplier_contacts SET is_primary = 0 WHERE supplier_id = ?')->execute([$supplierId]);
    }
    $data = [$fullName, post('position') ?: null, $email ?: null, $phone ?: null, $isPrimary];
    if ($contactId) {
        $data[] = $contactId;
        $data[] = $supplierId;
        $pdo->prepare('UPDATE supplier_contacts SET full_name=?, position=?, email=?, phone=?, is_primary=?
                       WHERE contact_id=? AND supplier_id=?')->execute($data);
    } else {
        array_unshift($data, $supplierId);
        $pdo->prepare('INSERT INTO supplier_contacts (supplier_id, full_name, position, email, phone, is_primary)
                       VALUES (?,?,?,?,?,?)')->execute($data);
    }
    $pdo->commit();
    flash('success', 'Đã lưu người liên hệ.');
} catch (PDOException $e) {
    $pdo->rollBack();
    flash('danger', db_error_message($e));
}
redirect($back);
