<?php
declare(strict_types=1);

function customer_recent_orders(int $userId, int $limit = 5): array
{
    $stmt = db()->prepare(
        'SELECT o.*, p.name AS plan_name, p.code AS plan_code
         FROM orders o
         LEFT JOIN plans p ON p.id = o.plan_id
         WHERE o.user_id = :user_id
         ORDER BY o.created_at DESC
         LIMIT ' . max(1, min(10, $limit))
    );
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll();
}

function customer_recent_pilot_requests(int $userId, int $limit = 5): array
{
    $stmt = db()->prepare(
        'SELECT r.*, p.name AS plan_name
         FROM pilot_review_requests r
         LEFT JOIN plans p ON p.id = r.plan_id
         WHERE r.user_id = :user_id
         ORDER BY r.created_at DESC
         LIMIT ' . max(1, min(10, $limit))
    );
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll();
}

function customer_dashboard_summary(int $userId): array
{
    return [
        'orders' => customer_recent_orders($userId),
        'pilot_requests' => customer_recent_pilot_requests($userId),
    ];
}
