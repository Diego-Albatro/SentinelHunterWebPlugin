<?php
declare(strict_types=1);

function admin_order_statuses(): array
{
    return ['pending', 'manual_review', 'paid', 'cancelled', 'refunded'];
}

function admin_orders_list(string $search = '', string $status = '', int $limit = 100): array
{
    $sql = 'SELECT o.id, o.customer_email, o.customer_name, o.amount_usd, o.currency, o.status, o.created_at, p.name AS plan_name
            FROM orders o
            LEFT JOIN plans p ON p.id = o.plan_id
            WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (o.customer_email LIKE :search OR o.customer_name LIKE :search OR o.payment_reference LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    if ($status !== '') {
        $sql .= ' AND o.status = :status';
        $params[':status'] = $status;
    }

    $sql .= ' ORDER BY o.created_at DESC LIMIT ' . admin_safe_limit($limit);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function admin_order_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT o.*, p.name AS plan_name, p.code AS plan_code, u.email AS user_email, u.full_name AS user_full_name
         FROM orders o
         LEFT JOIN plans p ON p.id = o.plan_id
         LEFT JOIN users u ON u.id = o.user_id
         WHERE o.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $order = $stmt->fetch();

    return is_array($order) ? $order : null;
}

function admin_update_order_status_notes(int $id, string $status, string $notes, int $adminId): array
{
    $errors = [];
    if (!in_array($status, admin_order_statuses(), true)) {
        $errors[] = 'Order status is invalid.';
    }

    $errors = array_merge($errors, validate_string_length($notes, 'Notes', 0, 4000));

    if ($errors !== []) {
        return $errors;
    }

    $stmt = db()->prepare('UPDATE orders SET status = :status, notes = :notes, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([
        ':status' => $status,
        ':notes' => trim($notes) !== '' ? trim($notes) : null,
        ':id' => $id,
    ]);

    audit_log('admin.order.updated', ['order_id' => $id, 'status' => $status], 'admin', null, $adminId);

    return [];
}
