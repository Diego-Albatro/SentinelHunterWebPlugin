<?php
declare(strict_types=1);

function admin_pilot_request_statuses(): array
{
    return ['new', 'manual_review', 'contacted', 'accepted', 'rejected', 'completed'];
}

function admin_pilot_requests_list(string $search = '', string $status = '', int $limit = 100): array
{
    $sql = 'SELECT id, full_name, email, target_url, status, created_at
            FROM pilot_review_requests
            WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (email LIKE :search OR full_name LIKE :search OR target_url LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    if ($status !== '') {
        $sql .= ' AND status = :status';
        $params[':status'] = $status;
    }

    $sql .= ' ORDER BY created_at DESC LIMIT ' . admin_safe_limit($limit);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function admin_pilot_request_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT r.*, p.name AS plan_name, o.status AS order_status
         FROM pilot_review_requests r
         LEFT JOIN plans p ON p.id = r.plan_id
         LEFT JOIN orders o ON o.id = r.order_id
         WHERE r.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $request = $stmt->fetch();

    return is_array($request) ? $request : null;
}

function admin_update_pilot_request_status(int $id, string $status, int $adminId): array
{
    if (!in_array($status, admin_pilot_request_statuses(), true)) {
        return ['Pilot request status is invalid.'];
    }

    $stmt = db()->prepare('UPDATE pilot_review_requests SET status = :status, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':status' => $status, ':id' => $id]);

    audit_log('admin.pilot_request.status_updated', ['request_id' => $id, 'status' => $status], 'admin', null, $adminId);

    return [];
}
