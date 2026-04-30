<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$user = current_user();
if ($user !== null) {
    audit_log('customer.logout', ['email_hash' => hash_value($user['email'])], 'user', null, $user['id']);
    logout_user();
}

redirect_to('/login.php?logged_out=1');
