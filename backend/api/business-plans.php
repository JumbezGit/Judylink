<?php

declare(strict_types=1);

require_once __DIR__ . '/../admin/includes/auth.php';

$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$isLocalDevelopmentOrigin = in_array($origin, ['http://localhost:8443', 'http://127.0.0.1:8443'], true)
    || (bool) preg_match('/^http:\/\/192\.168\.\d{1,3}\.\d{1,3}:8443$/', $origin);
if ($isLocalDevelopmentOrigin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

admin_ensure_company_registration_tables();
$rows = Database::pdo()->query(
    'SELECT plans.id, plans.name, plans.website_type, plans.developed_site_id, sites.name AS developed_site_name, sites.app_url AS developed_site_url, plans.business_type, plans.icon, plans.audience, plans.monthly_price, plans.setup_fee, plans.billing, plans.features
      FROM business_plans AS plans
      LEFT JOIN developed_sites AS sites ON sites.id = plans.developed_site_id
      WHERE plans.is_active = 1
      ORDER BY plans.sort_order, plans.id'
)->fetchAll();

$plans = array_map(static function (array $row): array {
    $features = json_decode((string) $row['features'], true);
    return [
        'id' => (string) $row['id'],
        'name' => (string) $row['name'],
        'websiteType' => (string) $row['website_type'],
        'developedSiteId' => (string) ($row['developed_site_id'] ?? ''),
        'developedSiteName' => (string) ($row['developed_site_name'] ?? ''),
        'developedSiteUrl' => (string) ($row['developed_site_url'] ?? ''),
        'businessType' => (string) $row['business_type'],
        'icon' => (string) $row['icon'],
        'audience' => (string) $row['audience'],
        'price' => (float) $row['monthly_price'],
        'setupFee' => (float) $row['setup_fee'],
        'billing' => (string) $row['billing'],
        'features' => is_array($features) ? array_values(array_filter($features, 'is_string')) : [],
    ];
}, $rows);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['ok' => true, 'plans' => $plans], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
