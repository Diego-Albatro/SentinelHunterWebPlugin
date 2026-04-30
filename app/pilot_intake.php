<?php
declare(strict_types=1);

function pilot_intake_validate(array $input): array
{
    $data = [
        'full_name' => trim((string)($input['full_name'] ?? '')),
        'company_name' => trim((string)($input['company_name'] ?? '')),
        'email' => strtolower(trim((string)($input['email'] ?? ''))),
        'target_url' => trim((string)($input['target_url'] ?? '')),
        'scope_notes' => trim((string)($input['scope_notes'] ?? '')),
        'auth_bola_notes' => trim((string)($input['auth_bola_notes'] ?? '')),
        'business_logic_notes' => trim((string)($input['business_logic_notes'] ?? '')),
        'preferred_contact_method' => trim((string)($input['preferred_contact_method'] ?? '')),
        'authorization_confirmed' => isset($input['authorization_confirmed']) ? 1 : 0,
        'scope_consent_confirmed' => isset($input['scope_consent_confirmed']) ? 1 : 0,
    ];

    $errors = [];
    $errors = array_merge($errors, validate_required($data['full_name'], 'Customer name'));
    $errors = array_merge($errors, validate_string_length($data['full_name'], 'Customer name', 2, 160));
    $errors = array_merge($errors, validate_string_length($data['company_name'], 'Company name', 0, 160));
    $errors = array_merge($errors, validate_email_address($data['email'], 'Email'));
    $errors = array_merge($errors, validate_required($data['target_url'], 'Target URL or domain'));
    $errors = array_merge($errors, validate_string_length($data['target_url'], 'Target URL or domain', 3, 255));
    $errors = array_merge($errors, validate_string_length($data['scope_notes'], 'Scope notes', 0, 4000));
    $errors = array_merge($errors, validate_string_length($data['auth_bola_notes'], 'Auth/BOLA readiness notes', 0, 4000));
    $errors = array_merge($errors, validate_string_length($data['business_logic_notes'], 'Business logic evidence notes', 0, 4000));
    $errors = array_merge($errors, validate_string_length($data['preferred_contact_method'], 'Preferred contact method', 0, 80));

    $normalizedTarget = pilot_normalize_target($data['target_url']);
    if ($normalizedTarget === null) {
        $errors[] = 'Target URL or domain must be a valid http(s) URL or domain.';
    } else {
        $data['target_url'] = $normalizedTarget;
    }

    if ($data['authorization_confirmed'] !== 1) {
        $errors[] = 'Authorization confirmation is required.';
    }

    if ($data['scope_consent_confirmed'] !== 1) {
        $errors[] = 'Pilot scope consent is required.';
    }

    return [$errors, $data];
}

function pilot_normalize_target(string $target): ?string
{
    $target = trim($target);
    if ($target === '') {
        return null;
    }

    $candidate = preg_match('/^https?:\/\//i', $target) === 1 ? $target : 'https://' . $target;
    $parts = parse_url($candidate);

    if (!is_array($parts) || empty($parts['host'])) {
        return null;
    }

    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)$parts['host']);

    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    if (
        filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false &&
        filter_var($host, FILTER_VALIDATE_IP) === false
    ) {
        return null;
    }

    return $candidate;
}

function create_pilot_review_request(array $data, ?int $userId = null): array
{
    $pdo = db();
    $pilotPlan = plan_by_code('pilot_review');
    $planId = is_array($pilotPlan) ? (int)$pilotPlan['id'] : null;
    $orderId = null;

    $pdo->beginTransaction();

    try {
        if ($planId !== null) {
            $orderStmt = $pdo->prepare(
                'INSERT INTO orders (user_id, plan_id, customer_email, customer_name, amount_usd, currency, status, notes, created_at, updated_at)
                 VALUES (:user_id, :plan_id, :customer_email, :customer_name, :amount_usd, :currency, :status, :notes, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $orderStmt->execute([
                ':user_id' => $userId,
                ':plan_id' => $planId,
                ':customer_email' => $data['email'],
                ':customer_name' => $data['full_name'],
                ':amount_usd' => null,
                ':currency' => 'USD',
                ':status' => 'manual_review',
                ':notes' => 'Pilot review intake request. No payment collected.',
            ]);
            $orderId = (int)$pdo->lastInsertId();
        }

        $requestStmt = $pdo->prepare(
            'INSERT INTO pilot_review_requests (
                user_id, plan_id, order_id, full_name, company_name, email, target_url,
                scope_notes, auth_bola_notes, business_logic_notes, preferred_contact_method,
                authorization_confirmed, scope_consent_confirmed, status, created_at, updated_at
            ) VALUES (
                :user_id, :plan_id, :order_id, :full_name, :company_name, :email, :target_url,
                :scope_notes, :auth_bola_notes, :business_logic_notes, :preferred_contact_method,
                :authorization_confirmed, :scope_consent_confirmed, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP()
            )'
        );
        $requestStmt->execute([
            ':user_id' => $userId,
            ':plan_id' => $planId,
            ':order_id' => $orderId,
            ':full_name' => $data['full_name'],
            ':company_name' => $data['company_name'] !== '' ? $data['company_name'] : null,
            ':email' => $data['email'],
            ':target_url' => $data['target_url'],
            ':scope_notes' => $data['scope_notes'] !== '' ? $data['scope_notes'] : null,
            ':auth_bola_notes' => $data['auth_bola_notes'] !== '' ? $data['auth_bola_notes'] : null,
            ':business_logic_notes' => $data['business_logic_notes'] !== '' ? $data['business_logic_notes'] : null,
            ':preferred_contact_method' => $data['preferred_contact_method'] !== '' ? $data['preferred_contact_method'] : null,
            ':authorization_confirmed' => $data['authorization_confirmed'],
            ':scope_consent_confirmed' => $data['scope_consent_confirmed'],
            ':status' => 'manual_review',
        ]);
        $requestId = (int)$pdo->lastInsertId();

        $pdo->commit();

        audit_log('pilot_intake.created', [
            'email_hash' => hash_value($data['email']),
            'target_hash' => hash_value($data['target_url']),
            'request_id' => $requestId,
            'order_id' => $orderId,
        ], $userId !== null ? 'user' : 'public', null, $userId);

        return ['request_id' => $requestId, 'order_id' => $orderId];
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
