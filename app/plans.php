<?php
declare(strict_types=1);

function active_plans(): array
{
    try {
        $stmt = db()->prepare(
            'SELECT id, code, name, description, price_min_usd, price_max_usd, billing_type, target_limit, device_limit, is_active, sort_order
             FROM plans
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    } catch (Throwable $exception) {
        error_log('Active plans unavailable: ' . $exception->getMessage());
        return [];
    }
}

function plan_by_code(string $code): ?array
{
    $stmt = db()->prepare(
        'SELECT id, code, name, description, price_min_usd, price_max_usd, billing_type, target_limit, device_limit, is_active, sort_order
         FROM plans
         WHERE code = :code
         LIMIT 1'
    );
    $stmt->execute([':code' => $code]);
    $plan = $stmt->fetch();

    return is_array($plan) ? $plan : null;
}

function format_plan_price(array $plan): string
{
    $min = $plan['price_min_usd'] ?? null;
    $max = $plan['price_max_usd'] ?? null;

    if ($min !== null && $max !== null && (float)$min !== (float)$max) {
        return '$' . number_format((float)$min, 0) . '-$' . number_format((float)$max, 0);
    }

    if ($min !== null) {
        return '$' . number_format((float)$min, 0);
    }

    return 'Custom';
}

function plan_feature_lines(array $plan): array
{
    $features = [];

    if (!empty($plan['target_limit'])) {
        $features[] = (int)$plan['target_limit'] . ' authorized target';
    }

    $features[] = 'Manual review workflow';
    $features[] = 'No checkout or payment automation';
    $features[] = 'Client-ready next steps';

    return $features;
}
