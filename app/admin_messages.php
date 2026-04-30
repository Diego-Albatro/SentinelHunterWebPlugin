<?php
declare(strict_types=1);

function admin_messages_list(string $search = '', int $limit = 100): array
{
    $sql = 'SELECT id, name, email, company, subject, created_at
            FROM contact_messages
            WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (name LIKE :search OR email LIKE :search OR company LIKE :search OR subject LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= ' ORDER BY created_at DESC LIMIT ' . admin_safe_limit($limit);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function admin_message_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id, name, email, company, subject, message, ip_address_hash, user_agent_hash, created_at
         FROM contact_messages
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $message = $stmt->fetch();

    return is_array($message) ? $message : null;
}
