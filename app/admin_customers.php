<?php
declare(strict_types=1);

function admin_customers_list(string $search = '', string $status = '', int $limit = 100): array
{
    $sql = 'SELECT id, email, full_name, company_name, status, email_verified_at, last_login_at, created_at
            FROM users
            WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (email LIKE :search OR full_name LIKE :search OR company_name LIKE :search)';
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

function admin_customer_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id, email, full_name, company_name, status, email_verified_at, last_login_at, created_at, updated_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $customer = $stmt->fetch();

    return is_array($customer) ? $customer : null;
}

function admin_customer_orders(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT o.id, o.customer_email, o.customer_name, o.amount_usd, o.currency, o.status, o.created_at, p.name AS plan_name
         FROM orders o
         LEFT JOIN plans p ON p.id = o.plan_id
         WHERE o.user_id = :user_id
         ORDER BY o.created_at DESC
         LIMIT 20'
    );
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll();
}

function admin_customer_pilot_requests(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT id, target_url, status, created_at
         FROM pilot_review_requests
         WHERE user_id = :user_id
         ORDER BY created_at DESC
         LIMIT 20'
    );
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll();
}
