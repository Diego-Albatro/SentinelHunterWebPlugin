INSERT INTO plans (
    code,
    name,
    description,
    price_min_usd,
    price_max_usd,
    billing_type,
    target_limit,
    device_limit,
    is_active,
    sort_order
) VALUES
(
    'pilot_review',
    'SentinelHunter Pilot Security Review',
    'Focused security review for one authorized target with discovery coverage, false-positive gating, and client-ready reporting.',
    99.00,
    299.00,
    'one_time',
    1,
    1,
    1,
    10
),
(
    'starter',
    'Starter',
    'Placeholder plan for future starter customer licensing.',
    NULL,
    NULL,
    'manual',
    NULL,
    1,
    0,
    20
),
(
    'professional',
    'Professional',
    'Placeholder plan for future professional customer licensing.',
    NULL,
    NULL,
    'manual',
    NULL,
    1,
    0,
    30
),
(
    'enterprise',
    'Enterprise',
    'Placeholder plan for future enterprise customer licensing.',
    NULL,
    NULL,
    'manual',
    NULL,
    1,
    0,
    40
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    price_min_usd = VALUES(price_min_usd),
    price_max_usd = VALUES(price_max_usd),
    billing_type = VALUES(billing_type),
    target_limit = VALUES(target_limit),
    device_limit = VALUES(device_limit),
    is_active = VALUES(is_active),
    sort_order = VALUES(sort_order),
    updated_at = CURRENT_TIMESTAMP;
