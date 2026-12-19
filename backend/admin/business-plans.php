<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_admin_page('business-plans');
if (!admin_is_super_admin()) { header('Location: ' . admin_url('no-access')); exit; }
admin_ensure_company_registration_tables();
$pdo = Database::pdo();

function business_plans_h(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function business_plan_features(mixed $value): array { return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value) ?: []))); }
function business_plan_site_options(): array { return admin_developed_site_options(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    if (!hash_equals(admin_token(), (string) ($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? ''))) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'Admin token required']); exit; }
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'add') {
        $name = trim((string) ($_POST['name'] ?? 'New business plan')) ?: 'New business plan';
        $websiteType = trim((string) ($_POST['website_type'] ?? $name)) ?: $name;
        $developedSiteId = trim((string) ($_POST['developed_site_id'] ?? ''));
        $siteOptions = business_plan_site_options();
        if (!array_key_exists($developedSiteId, $siteOptions)) { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Choose a valid developed site']); exit; }
        $assigned = $pdo->prepare('SELECT name FROM business_plans WHERE developed_site_id = ? LIMIT 1');
        $assigned->execute([$developedSiteId]);
        if ($assigned->fetchColumn()) { http_response_code(409); echo json_encode(['ok' => false, 'error' => 'This developed site is already assigned to another plan']); exit; }
        $businessType = $siteOptions[$developedSiteId]['business_type'];
        $icon = trim((string) ($_POST['icon'] ?? 'fa-briefcase')) ?: 'fa-briefcase';
        $audience = trim((string) ($_POST['audience'] ?? 'Describe this business system')) ?: 'Describe this business system';
        $monthlyPrice = max(0, (float) ($_POST['monthly_price'] ?? 0));
        $setupFee = max(0, (float) ($_POST['setup_fee'] ?? 0));
        $billing = trim((string) ($_POST['billing'] ?? 'per month')) ?: 'per month';
        $features = business_plan_features($_POST['features'] ?? '');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $baseId = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) ?: 'business-plan';
        $id = $baseId; $suffix = 2;
        $exists = $pdo->prepare('SELECT 1 FROM business_plans WHERE id = ?');
        while (true) { $exists->execute([$id]); if (!$exists->fetchColumn()) break; $id = $baseId . '-' . $suffix++; }
        $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM business_plans')->fetchColumn();
        $stmt = $pdo->prepare('INSERT INTO business_plans (id, name, website_type, developed_site_id, business_type, icon, audience, monthly_price, setup_fee, billing, features, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$id, $name, $websiteType, $developedSiteId, $businessType, $icon, $audience, $monthlyPrice, $setupFee, $billing, json_encode($features, JSON_UNESCAPED_UNICODE), $isActive, $sort]);
        echo json_encode(['ok' => true]); exit;
    }
    if ($action === 'delete') {
        $id = trim((string) ($_POST['id'] ?? ''));
        if ($id === '') { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Plan ID required']); exit; }
        $stmt = $pdo->prepare('DELETE FROM business_plans WHERE id = ?'); $stmt->execute([$id]);
        echo json_encode(['ok' => true]); exit;
    }
    if ($action === 'update') {
        $id = trim((string) ($_POST['id'] ?? ''));
        if ($id === '') { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Plan ID required']); exit; }
        $name = trim((string) ($_POST['name'] ?? '')) ?: 'Business plan';
        $websiteType = trim((string) ($_POST['website_type'] ?? $name)) ?: $name;
        $developedSiteId = trim((string) ($_POST['developed_site_id'] ?? ''));
        $siteOptions = business_plan_site_options();
        if (!array_key_exists($developedSiteId, $siteOptions)) { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Choose a valid developed site']); exit; }
        $assigned = $pdo->prepare('SELECT name FROM business_plans WHERE developed_site_id = ? AND id <> ? LIMIT 1');
        $assigned->execute([$developedSiteId, $id]);
        if ($assigned->fetchColumn()) { http_response_code(409); echo json_encode(['ok' => false, 'error' => 'This developed site is already assigned to another plan']); exit; }
        $businessType = $siteOptions[$developedSiteId]['business_type'];
        $icon = trim((string) ($_POST['icon'] ?? 'fa-briefcase')) ?: 'fa-briefcase';
        $audience = trim((string) ($_POST['audience'] ?? ''));
        $monthlyPrice = max(0, (float) ($_POST['monthly_price'] ?? 0));
        $setupFee = max(0, (float) ($_POST['setup_fee'] ?? 0));
        $billing = trim((string) ($_POST['billing'] ?? 'per month')) ?: 'per month';
        $features = business_plan_features($_POST['features'] ?? '');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $stmt = $pdo->prepare('UPDATE business_plans SET name = ?, website_type = ?, developed_site_id = ?, business_type = ?, icon = ?, audience = ?, monthly_price = ?, setup_fee = ?, billing = ?, features = ?, is_active = ? WHERE id = ?');
        $stmt->execute([$name, $websiteType, $developedSiteId, $businessType, $icon, $audience, $monthlyPrice, $setupFee, $billing, json_encode($features, JSON_UNESCAPED_UNICODE), $isActive, $id]);
        echo json_encode(['ok' => true]); exit;
    }
    if ($action === 'toggle') {
        $id = trim((string) ($_POST['id'] ?? ''));
        if ($id === '') { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Plan ID required']); exit; }
        $stmt = $pdo->prepare('UPDATE business_plans SET is_active = ? WHERE id = ?');
        $stmt->execute([!empty($_POST['is_active']) ? 1 : 0, $id]);
        echo json_encode(['ok' => true]); exit;
    }
    $plans = $_POST['plans'] ?? [];
    $stmt = $pdo->prepare('UPDATE business_plans SET name = ?, website_type = ?, icon = ?, audience = ?, monthly_price = ?, setup_fee = ?, billing = ?, features = ?, is_active = ?, sort_order = ? WHERE id = ?');
    foreach (is_array($plans) ? $plans : [] as $id => $plan) {
        if (!is_array($plan)) continue;
        $stmt->execute([trim((string) ($plan['name'] ?? '')), trim((string) ($plan['website_type'] ?? '')), trim((string) ($plan['icon'] ?? 'fa-briefcase')) ?: 'fa-briefcase', trim((string) ($plan['audience'] ?? '')), max(0, (float) ($plan['monthly_price'] ?? 0)), max(0, (float) ($plan['setup_fee'] ?? 0)), trim((string) ($plan['billing'] ?? 'per month')) ?: 'per month', json_encode(business_plan_features($plan['features'] ?? ''), JSON_UNESCAPED_UNICODE), !empty($plan['is_active']) ? 1 : 0, (int) ($plan['sort_order'] ?? 0), (string) $id]);
    }
    echo json_encode(['ok' => true]); exit;
}

$rows = $pdo->query('SELECT * FROM business_plans ORDER BY sort_order, id')->fetchAll();
$siteOptions = business_plan_site_options();
$templateOptions = $siteOptions;
$activePlanCount = count(array_filter($rows, static fn (array $plan): bool => (int) $plan['is_active'] === 1));
$monthlyPrices = array_map(static fn (array $plan): float => (float) $plan['monthly_price'], $rows);
$lowestMonthlyPrice = $monthlyPrices ? min($monthlyPrices) : 0;
$highestMonthlyPrice = $monthlyPrices ? max($monthlyPrices) : 0;
admin_header('Business Plans', 'business-plans');
?>
<style>
  .business-plan-card { border: 1px solid #e2e8f0; background: #fff; }
  .business-plan-card .delete-plan { border-color: #fecaca; }
  body.admin-dark .business-plan-card,
  .admin-dark-ready body .business-plan-card { border-color: #334155; background: #1e293b; }
  body.admin-dark .business-plan-card .delete-plan,
  .admin-dark-ready body .business-plan-card .delete-plan { border-color: #7f1d1d; color: #fecaca; background: #450a0a; }
  body.admin-dark .business-plan-card .delete-plan:hover,
  .admin-dark-ready body .business-plan-card .delete-plan:hover { background: #7f1d1d; color: #fee2e2; }
  .plan-toggle-wrap { display: grid; grid-template-columns: 3.35rem minmax(0, 1fr); align-items: center; gap: .5rem; font-size: .875rem; font-weight: 500; color: #475569; }
  .plan-switch { position: relative; display: inline-flex; height: 1.35rem; width: 3.35rem; align-items: center; border: 1px solid #cbd5e1; border-radius: 999px; background: #f1f5f9; color: #64748b; cursor: pointer; font-size: .6rem; font-weight: 700; transition: background-color .18s ease, border-color .18s ease, color .18s ease; }
  .plan-switch::before { content: ""; position: absolute; left: .16rem; top: .16rem; height: .95rem; width: .95rem; border-radius: 999px; background: #fff; box-shadow: 0 2px 8px rgba(15, 23, 42, .18); transition: transform .18s ease; }
  .plan-switch .switch-on { opacity: 0; padding-left: .35rem; color: #fff; }
  .plan-switch .switch-off { margin-left: auto; padding-right: .35rem; opacity: 1; }
  .plan-toggle-wrap input:checked + .plan-switch { border-color: #16a34a; background: #16a34a; color: #fff; }
  .plan-toggle-wrap input:checked + .plan-switch::before { transform: translateX(1.95rem); }
  .plan-toggle-wrap input:checked + .plan-switch .switch-on { opacity: 1; }
  .plan-toggle-wrap input:checked + .plan-switch .switch-off { opacity: 0; }
  body.admin-dark .plan-toggle-wrap,
  .admin-dark-ready body .plan-toggle-wrap { color: #cbd5e1; }
  body.admin-dark .plan-switch,
  .admin-dark-ready body .plan-switch { border-color: #475569; background: #334155; color: #cbd5e1; }
  body.admin-dark .plan-toggle-wrap input:checked + .plan-switch,
  .admin-dark-ready body .plan-toggle-wrap input:checked + .plan-switch { border-color: #22c55e; background: #16a34a; color: #fff; }
  .business-plan-modal { align-items: center; justify-content: center; padding: 1rem; background: rgba(15, 23, 42, .72); }
  .business-plan-dialog { display: flex; width: min(760px, 100%); max-height: calc(100vh - 2rem); flex-direction: column; overflow: hidden; border: 1px solid #cbd5e1; border-radius: 12px; background: #fff; box-shadow: 0 24px 70px rgba(15, 23, 42, .28); }
  .business-plan-modal-header { display: flex; flex-shrink: 0; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; }
  .business-plan-modal-body { min-height: 0; overflow-y: auto; padding: 1.25rem; }
  .business-plan-modal-footer { display: flex; flex-shrink: 0; justify-content: flex-end; gap: .6rem; padding: 1rem 1.25rem; border-top: 1px solid #e2e8f0; background: #fff; }
  .business-plan-icon-row { grid-column: 1 / -1; }
  body.admin-dark .business-plan-dialog,
  .admin-dark-ready body .business-plan-dialog { border-color: #334155; background: #1e293b; color: #e2e8f0; box-shadow: none; }
  body.admin-dark .business-plan-modal-header,
  .admin-dark-ready body .business-plan-modal-header,
  body.admin-dark .business-plan-modal-footer,
  .admin-dark-ready body .business-plan-modal-footer { border-color: #334155; background: #1e293b; }
  @media (max-width: 700px) {
    .business-plan-modal { align-items: center; padding: .5rem; }
    .business-plan-dialog { height: auto; max-height: calc(100vh - 1rem); max-height: calc(100dvh - 1rem); border-radius: 8px; }
    .business-plan-modal-header { padding: .7rem .8rem; }
    .business-plan-modal-body { padding: .8rem; }
    .business-plan-modal-footer { padding: .7rem .8rem; }
    .business-plan-modal-footer button { flex: 1; }
  }
</style>
<section class="grid gap-5">
  <div class="flex flex-wrap items-start justify-between gap-4">
    <div><p class="text-sm font-medium text-sky-600"><i class="fa-solid fa-tags mr-1"></i>Super-admin control</p><h2 class="mt-1 text-xl font-medium">Business Plans</h2><p class="mt-1 text-sm text-slate-500">Manage the cards shown on the public Choose Business page.</p></div>
    <button id="addBusinessPlan" class="primary" type="button">Add plan</button>
  </div>
  <div class="dashboard-stats-grid">
    <article class="admin-card dashboard-stat-card"><div class="min-w-0"><span class="text-sm font-medium text-slate-500">Total plans</span><div class="mt-1 text-xl font-medium tracking-tight text-slate-900"><?= count($rows) ?></div><p class="mt-1 text-sm text-slate-500">Configured business plans</p></div><span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-sky-50 text-sky-600"><i class="fa-solid fa-layer-group"></i></span></article>
    <article class="admin-card dashboard-stat-card"><div class="min-w-0"><span class="text-sm font-medium text-slate-500">Active plans</span><div class="mt-1 text-xl font-medium tracking-tight text-slate-900"><?= $activePlanCount ?></div><p class="mt-1 text-sm text-slate-500">Visible on the public page</p></div><span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600"><i class="fa-solid fa-circle-check"></i></span></article>
    <article class="admin-card dashboard-stat-card"><div class="min-w-0"><span class="text-sm font-medium text-slate-500">Lowest monthly price</span><div class="mt-1 text-xl font-medium tracking-tight text-slate-900">TZS <?= number_format($lowestMonthlyPrice) ?></div><p class="mt-1 text-sm text-slate-500">Starting subscription price</p></div><span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-amber-50 text-amber-600"><i class="fa-solid fa-arrow-trend-down"></i></span></article>
    <article class="admin-card dashboard-stat-card"><div class="min-w-0"><span class="text-sm font-medium text-slate-500">Highest monthly price</span><div class="mt-1 text-xl font-medium tracking-tight text-slate-900">TZS <?= number_format($highestMonthlyPrice) ?></div><p class="mt-1 text-sm text-slate-500">Highest subscription price</p></div><span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-violet-50 text-violet-600"><i class="fa-solid fa-arrow-trend-up"></i></span></article>
  </div>
  <div id="businessPlansForm" class="grid gap-4">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ($rows as $plan): $features = json_decode((string) $plan['features'], true); $id = (string) $plan['id']; $featureList = is_array($features) ? array_values(array_filter($features, 'is_string')) : []; ?>
      <article class="admin-card business-plan-card flex h-full flex-col gap-4" data-plan-card="<?= business_plans_h($id) ?>">
        <div class="flex items-center gap-3"><div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-500/10 text-sky-500"><i class="plan-card-icon fa-solid <?= business_plans_h($plan['icon']) ?> text-lg"></i></div><h3 class="plan-card-name min-w-0 text-lg font-semibold"><?= business_plans_h($plan['name']) ?></h3></div>
        <div><p class="plan-card-audience text-sm text-slate-500"><?= business_plans_h($plan['audience']) ?></p><p class="mt-2 text-xs font-medium text-sky-600">Developed site: <?= business_plans_h($siteOptions[(string) ($plan['developed_site_id'] ?? $plan['business_type'] ?? '')]['label'] ?? 'Not assigned') ?></p></div>
        <div><p class="text-2xl font-bold text-slate-900 dark:text-white">TZS <span class="plan-card-price"><?= number_format((float) $plan['monthly_price']) ?></span> <span class="text-sm font-normal text-slate-500">/ <span class="plan-card-billing"><?= business_plans_h($plan['billing']) ?></span></span></p><p class="mt-1 text-xs font-semibold text-amber-600">TZS <span class="plan-card-setup"><?= number_format((float) $plan['setup_fee']) ?></span> registration fee</p></div>
        <div class="plan-card-features grid gap-2 text-sm text-slate-600 dark:text-slate-300"><?php foreach ($featureList as $feature): ?><div><i class="fa-solid fa-check mr-2 text-sky-500"></i><?= business_plans_h($feature) ?></div><?php endforeach; ?></div>
        <div class="mt-auto flex items-center justify-between border-t border-slate-200 pt-3 text-sm"><label class="plan-toggle-wrap"><input class="plan-active-toggle peer sr-only" type="checkbox" data-plan-id="<?= business_plans_h($id) ?>" name="plans[<?= business_plans_h($id) ?>][is_active]" value="1" <?= (int) $plan['is_active'] === 1 ? 'checked' : '' ?>><span class="plan-switch"><span class="switch-on">ON</span><span class="switch-off">OFF</span></span><span>Show plan</span></label><span class="text-xs text-slate-400"><?= business_plans_h($id) ?></span></div>
        <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-3"><button class="secondary edit-plan" type="button" data-plan-id="<?= business_plans_h($id) ?>">Edit</button><button class="inline-flex items-center rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 delete-plan" type="button" data-plan-id="<?= business_plans_h($id) ?>">Delete</button></div>
        <div class="plan-editor hidden border-t border-slate-200 pt-4"><div class="grid gap-3 md:grid-cols-2"><label class="grid gap-1.5 text-sm font-medium">Name<input class="form-control" name="plans[<?= business_plans_h($id) ?>][name]" value="<?= business_plans_h($plan['name']) ?>" required></label><label class="grid gap-1.5 text-sm font-medium">Website type<input class="form-control" name="plans[<?= business_plans_h($id) ?>][website_type]" value="<?= business_plans_h($plan['website_type']) ?>" required></label><label class="grid gap-1.5 text-sm font-medium">Icon class<input class="form-control" name="plans[<?= business_plans_h($id) ?>][icon]" value="<?= business_plans_h($plan['icon']) ?>" placeholder="fa-briefcase"></label><label class="grid gap-1.5 text-sm font-medium">Monthly price<input class="form-control" name="plans[<?= business_plans_h($id) ?>][monthly_price]" type="number" min="0" step="1" value="<?= business_plans_h($plan['monthly_price']) ?>" required></label><label class="grid gap-1.5 text-sm font-medium">Registration fee<input class="form-control" name="plans[<?= business_plans_h($id) ?>][setup_fee]" type="number" min="0" step="1" value="<?= business_plans_h($plan['setup_fee']) ?>" required></label><label class="grid gap-1.5 text-sm font-medium">Billing label<input class="form-control" name="plans[<?= business_plans_h($id) ?>][billing]" value="<?= business_plans_h($plan['billing']) ?>"></label></div><label class="mt-3 grid gap-1.5 text-sm font-medium">Audience description<textarea class="form-control min-h-20" name="plans[<?= business_plans_h($id) ?>][audience]" required><?= business_plans_h($plan['audience']) ?></textarea></label><label class="mt-3 grid gap-1.5 text-sm font-medium">Features <span class="text-xs font-normal text-slate-500">One feature per line</span><textarea class="form-control min-h-28" name="plans[<?= business_plans_h($id) ?>][features]" required><?= business_plans_h(implode("\n", $featureList)) ?></textarea></label><input type="hidden" name="plans[<?= business_plans_h($id) ?>][business_type]" value="<?= business_plans_h($plan['business_type'] ?? 'general-business') ?>"><input type="hidden" name="plans[<?= business_plans_h($id) ?>][sort_order]" value="<?= (int) $plan['sort_order'] ?>"></div>
      </article>
    <?php endforeach; ?>
    </div>
  </div>
</section>
<div id="editBusinessPlanModal" class="modal-backdrop business-plan-modal fixed inset-0 z-50">
  <div class="business-plan-dialog">
    <div class="business-plan-modal-header"><div><h3 id="businessPlanModalTitle" class="text-lg font-semibold">Edit business plan</h3><p id="editPlanId" class="text-xs text-slate-500"></p></div><button id="closeEditBusinessPlan" class="icon-button" type="button" aria-label="Close edit dialog"><i class="fa-solid fa-xmark"></i></button></div>
    <div class="business-plan-modal-body">
    <div class="grid gap-3 md:grid-cols-3"><label class="grid gap-1.5 text-sm font-medium">Name<input id="editPlanName" class="form-control" required></label><label class="grid gap-1.5 text-sm font-medium">Website type<input id="editPlanWebsiteType" class="form-control" required></label><label class="grid gap-1.5 text-sm font-medium">Developed site<select id="editPlanBusinessType" class="form-control" required><?php foreach ($templateOptions as $templateKey => $template): ?><option value="<?= business_plans_h($templateKey) ?>"><?= business_plans_h($template['label']) ?></option><?php endforeach; ?></select></label><div class="business-plan-icon-row grid gap-1.5 text-sm font-medium"><span>Icon <span class="text-xs font-normal text-slate-500">Font Awesome online library</span></span><div class="flex items-center gap-2"><i id="editPlanIconPreview" class="fa-solid fa-briefcase w-5 text-center text-sky-500"></i><input id="editPlanIconSearch" class="form-control" placeholder="Search icons, e.g. hotel or car"></div><div id="editPlanIconOptions" class="flex h-12 items-center gap-2 overflow-x-auto rounded-lg border border-slate-200 bg-slate-50 px-2"><?php foreach (['fa-map-location-dot', 'fa-building', 'fa-print', 'fa-car-side', 'fa-briefcase', 'fa-hotel', 'fa-utensils', 'fa-camera', 'fa-cart-shopping', 'fa-plane', 'fa-ship', 'fa-graduation-cap', 'fa-wrench', 'fa-store', 'fa-users'] as $icon): ?><button class="icon-button plan-icon-option shrink-0" type="button" data-icon="<?= business_plans_h($icon) ?>" title="<?= business_plans_h($icon) ?>"><i class="fa-solid <?= business_plans_h($icon) ?>"></i></button><?php endforeach; ?></div><input id="editPlanIcon" class="form-control" placeholder="fa-briefcase"></div><label class="grid gap-1.5 text-sm font-medium">Monthly price<input id="editPlanMonthlyPrice" class="form-control" type="number" min="0" step="1" required></label><label class="grid gap-1.5 text-sm font-medium">Registration fee<input id="editPlanSetupFee" class="form-control" type="number" min="0" step="1" required></label><label class="grid gap-1.5 text-sm font-medium">Billing label<input id="editPlanBilling" class="form-control"></label></div>
    <label class="mt-3 grid gap-1.5 text-sm font-medium">Audience description<textarea id="editPlanAudience" class="form-control min-h-20" required></textarea></label><label class="mt-3 grid gap-1.5 text-sm font-medium">Features <span class="text-xs font-normal text-slate-500">One feature per line</span><textarea id="editPlanFeatures" class="form-control min-h-28" required></textarea></label><label class="mt-3 inline-flex items-center gap-2 text-sm font-medium"><input id="editPlanActive" type="checkbox"> Show plan publicly</label>
    </div>
    <div class="business-plan-modal-footer"><button id="cancelEditBusinessPlan" class="secondary" type="button">Cancel</button><button id="saveEditBusinessPlan" class="primary" type="button">Save changes</button></div>
  </div>
</div>
<?php admin_footer(<<<'JS'
const modal = document.querySelector('#editBusinessPlanModal');
let editingId = '';
const field = (id) => document.querySelector(id);
const cardInput = (id, key) => document.querySelector(`[data-plan-card="${id}"] [name="plans[${id}][${key}]"]`);
const closeEdit = () => { modal?.classList.remove('active'); editingId = ''; };
const syncDevelopedSiteOptions = () => {
  const owners = new Map();
  document.querySelectorAll('[name$="[business_type]"]').forEach((input) => { if (input.value) owners.set(input.value, input.name.match(/^plans\[([^\]]+)\]/)?.[1] || ''); });
  document.querySelectorAll('#editPlanBusinessType option').forEach((option) => { const owner = owners.get(option.value); const unavailable = owner && owner !== editingId; option.hidden = Boolean(unavailable); option.disabled = Boolean(unavailable); });
};
const setIconPicker = (icon) => { field('#editPlanIcon').value = icon; field('#editPlanIconPreview').className = `fa-solid ${icon} w-5 text-center text-sky-500`; document.querySelectorAll('.plan-icon-option').forEach((option) => option.classList.toggle('ring-2', option.dataset.icon === icon)); };
const bindIconOptions = () => document.querySelectorAll('.plan-icon-option').forEach((option) => option.addEventListener('click', () => setIconPicker(option.dataset.icon || 'fa-briefcase')));
bindIconOptions();
field('#editPlanIconSearch')?.addEventListener('input', (event) => { const query = event.target.value.toLowerCase().trim(); document.querySelectorAll('.plan-icon-option').forEach((option) => { option.hidden = query !== '' && !option.dataset.icon.includes(query); }); });
fetch('https://raw.githubusercontent.com/FortAwesome/Font-Awesome/6.x/metadata/icons.json')
  .then((response) => response.ok ? response.json() : Promise.reject(new Error('Icon catalogue unavailable')))
  .then((catalogue) => {
    const icons = Object.entries(catalogue).filter(([name, metadata]) => /^[-a-z0-9]+$/.test(name) && (metadata.free || metadata.styles || []).includes('solid')).map(([name]) => `fa-${name}`);
    if (!icons.length) return;
    field('#editPlanIconOptions').innerHTML = icons.map((icon) => `<button class="icon-button plan-icon-option shrink-0" type="button" data-icon="${icon}" title="${icon}"><i class="fa-solid ${icon}"></i></button>`).join('');
    bindIconOptions();
    setIconPicker(field('#editPlanIcon').value || 'fa-briefcase');
  })
  .catch(() => undefined);
const openAdd = () => { editingId = ''; syncDevelopedSiteOptions(); field('#businessPlanModalTitle').textContent = 'Add business plan'; field('#editPlanId').textContent = 'New plan'; field('#editPlanName').value = ''; field('#editPlanWebsiteType').value = ''; field('#editPlanBusinessType').value = [...field('#editPlanBusinessType').options].find((option) => !option.hidden)?.value || ''; setIconPicker('fa-briefcase'); field('#editPlanMonthlyPrice').value = '0'; field('#editPlanSetupFee').value = '0'; field('#editPlanBilling').value = 'per month'; field('#editPlanAudience').value = ''; field('#editPlanFeatures').value = ''; field('#editPlanActive').checked = true; modal?.classList.add('active'); };
document.querySelectorAll('.edit-plan').forEach((button) => button.addEventListener('click', () => {
  editingId = button.dataset.planId || '';
  syncDevelopedSiteOptions();
  field('#businessPlanModalTitle').textContent = 'Edit business plan';
  field('#editPlanId').textContent = editingId;
  field('#editPlanName').value = cardInput(editingId, 'name')?.value || '';
  field('#editPlanWebsiteType').value = cardInput(editingId, 'website_type')?.value || '';
  field('#editPlanBusinessType').value = cardInput(editingId, 'business_type')?.value || 'general-business';
  setIconPicker(cardInput(editingId, 'icon')?.value || 'fa-briefcase');
  field('#editPlanMonthlyPrice').value = cardInput(editingId, 'monthly_price')?.value || '0';
  field('#editPlanSetupFee').value = cardInput(editingId, 'setup_fee')?.value || '0';
  field('#editPlanBilling').value = cardInput(editingId, 'billing')?.value || 'per month';
  field('#editPlanAudience').value = cardInput(editingId, 'audience')?.value || '';
  field('#editPlanFeatures').value = cardInput(editingId, 'features')?.value || '';
  field('#editPlanActive').checked = cardInput(editingId, 'is_active')?.checked || false;
  modal?.classList.add('active');
}));
document.querySelector('#closeEditBusinessPlan')?.addEventListener('click', closeEdit);
document.querySelector('#cancelEditBusinessPlan')?.addEventListener('click', closeEdit);
document.querySelector('#saveEditBusinessPlan')?.addEventListener('click', () => {
  if (!editingId) {
    const data = new FormData();
    data.set('action', 'add');
    data.set('name', field('#editPlanName').value.trim());
    data.set('website_type', field('#editPlanWebsiteType').value.trim());
     data.set('developed_site_id', field('#editPlanBusinessType').value);
    data.set('icon', field('#editPlanIcon').value.trim());
    data.set('monthly_price', field('#editPlanMonthlyPrice').value);
    data.set('setup_fee', field('#editPlanSetupFee').value);
    data.set('billing', field('#editPlanBilling').value.trim());
    data.set('audience', field('#editPlanAudience').value.trim());
    data.set('features', field('#editPlanFeatures').value);
    if (field('#editPlanActive').checked) data.set('is_active', '1');
    request(adminPage('business-plans/'), { method: 'POST', headers: adminHeaders(), body: data }).then(() => { success('Business plan added'); window.location.reload(); }).catch((error) => failure(error.message || 'Could not add business plan'));
    return;
  }
  const data = new FormData();
  data.set('action', 'update');
  data.set('id', editingId);
  data.set('name', field('#editPlanName').value.trim());
  data.set('website_type', field('#editPlanWebsiteType').value.trim());
  data.set('developed_site_id', field('#editPlanBusinessType').value);
  data.set('icon', field('#editPlanIcon').value.trim());
  data.set('monthly_price', field('#editPlanMonthlyPrice').value);
  data.set('setup_fee', field('#editPlanSetupFee').value);
  data.set('billing', field('#editPlanBilling').value.trim());
  data.set('audience', field('#editPlanAudience').value.trim());
  data.set('features', field('#editPlanFeatures').value);
  if (field('#editPlanActive').checked) data.set('is_active', '1');
  request(adminPage('business-plans/'), { method: 'POST', headers: adminHeaders(), body: data })
    .then(() => { success('Business plan updated'); window.location.reload(); })
    .catch((error) => failure(error.message || 'Could not update business plan'));
});
document.querySelectorAll('.delete-plan').forEach((button) => button.addEventListener('click', async () => { if (!confirm('Delete this business plan?')) return; const data = new FormData(); data.set('action', 'delete'); data.set('id', button.dataset.planId || ''); try { await request(adminPage('business-plans/'), { method: 'POST', headers: adminHeaders(), body: data }); success('Business plan deleted'); window.location.reload(); } catch (error) { failure(error.message || 'Could not delete business plan'); } }));
document.querySelectorAll('.plan-active-toggle').forEach((toggle) => toggle.addEventListener('change', async () => {
  const previous = !toggle.checked;
  toggle.disabled = true;
  const data = new FormData();
  data.set('action', 'toggle');
  data.set('id', toggle.dataset.planId || '');
  if (toggle.checked) data.set('is_active', '1');
  try { await request(adminPage('business-plans/'), { method: 'POST', headers: adminHeaders(), body: data }); success(`Plan ${toggle.checked ? 'enabled' : 'disabled'}`); }
  catch (error) { toggle.checked = previous; failure(error.message || 'Could not update plan status'); }
  finally { toggle.disabled = false; }
}));
document.querySelector('#addBusinessPlan')?.addEventListener('click', openAdd);
JS
);
