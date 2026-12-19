<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

require_admin_page('site-logs');
if (!admin_is_super_admin()) {
    header('Location: ' . admin_url('no-access'));
    exit;
}

admin_ensure_security_logs_table();
$pdo = Database::pdo();
$event = trim((string) ($_GET['event'] ?? ''));
$username = trim((string) ($_GET['username'] ?? ''));
$siteId = (int) ($_GET['site_id'] ?? 0);
$selectedSiteId = admin_selected_site_id();
$siteScoped = $selectedSiteId > 0;
if ($siteScoped) {
    $siteId = $selectedSiteId;
}
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$where = [];
$params = [];

if ($event !== '') {
    $where[] = 'logs.event_type = ?';
    $params[] = $event;
}
if ($username !== '') {
    $where[] = 'logs.username LIKE ?';
    $params[] = '%' . $username . '%';
}
if ($siteId > 0) {
    $where[] = 'logs.site_id = ?';
    $params[] = $siteId;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = 'logs.created_at >= ?';
    $params[] = $from . ' 00:00:00';
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = 'logs.created_at <= ?';
    $params[] = $to . ' 23:59:59';
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM security_logs AS logs' . $whereSql);
$countStmt->execute($params);
$totalLogs = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalLogs / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT logs.*, sites.site_name
        FROM security_logs AS logs
        LEFT JOIN company_sites AS sites ON sites.id = logs.site_id'
    . $whereSql
    . ' ORDER BY logs.created_at DESC, logs.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();
$sites = admin_available_sites();
if ($siteScoped) {
    $sites = array_values(array_filter($sites, static fn (array $site): bool => (int) $site['id'] === $selectedSiteId));
    $usernameStmt = $pdo->prepare("SELECT DISTINCT username FROM security_logs WHERE site_id = ? AND username IS NOT NULL AND username <> '' ORDER BY username ASC");
    $usernameStmt->execute([$selectedSiteId]);
    $usernames = $usernameStmt->fetchAll(PDO::FETCH_COLUMN);
} else {
    $usernames = $pdo->query("SELECT DISTINCT username FROM security_logs WHERE username IS NOT NULL AND username <> '' ORDER BY username ASC")->fetchAll(PDO::FETCH_COLUMN);
}
$eventTypes = ['login_success', 'login_failed', 'logout', 'page_view'];
$paginationQuery = $_GET;
unset($paginationQuery['page']);

function site_logs_h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function site_logs_label(string $event): string
{
    return ucwords(str_replace('_', ' ', $event));
}

admin_header('Site Logs', 'site-logs');
?>
<style>
  .site-logs-table { width: 100%; border-collapse: collapse; }
  .site-logs-table th, .site-logs-table td { border-bottom: 1px solid #e2e8f0; padding: .7rem .75rem; text-align: left; vertical-align: top; }
  .site-logs-table th { background: #f8fafc; color: #64748b; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; }
  .site-logs-table td { color: #334155; font-size: .8rem; }
  .site-logs-event { display: inline-flex; border-radius: 999px; padding: .2rem .5rem; background: #e0f2fe; color: #0369a1; font-size: .7rem; font-weight: 600; white-space: nowrap; }
  .site-logs-event.failed { background: #fee2e2; color: #b91c1c; }
  .site-logs-event.logout { background: #fef3c7; color: #92400e; }
  body.admin-dark .site-logs-table th,
  .admin-dark-ready body .site-logs-table th { border-color: #334155; background: #0f172a; color: #94a3b8; }
  body.admin-dark .site-logs-table td,
  .admin-dark-ready body .site-logs-table td { border-color: #334155; color: #cbd5e1; }
  body.admin-dark .site-logs-toolbar,
  .admin-dark-ready body .site-logs-toolbar { border-color: #334155; background: #1e293b; }
  body.admin-dark .site-logs-toolbar label,
  .admin-dark-ready body .site-logs-toolbar label { color: #e2e8f0; }
  @media (min-width: 768px) {
    .site-logs-toolbar { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .site-logs-toolbar .col-md-3 { grid-column: span 1; }
  }
  @media print {
    .sidebar, header, .site-logs-toolbar, .site-logs-print-button { display: none !important; }
    .admin-shell { display: block !important; }
    .content-panel, main { background: #fff !important; padding: 0 !important; }
    .site-logs-table th, .site-logs-table td { border-color: #cbd5e1 !important; color: #0f172a !important; }
    .site-logs-table th { background: #f1f5f9 !important; }
    .site-logs-event { border: 1px solid #94a3b8; background: #fff !important; color: #0f172a !important; }
  }
</style>
<section class="grid gap-5">
  <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    <div>
      <p class="text-sm font-medium text-sky-600"><i class="fa-solid fa-shield-halved mr-1"></i>Super-admin security</p>
      <h2 class="mt-1 text-xl font-medium">Site Logs</h2>
      <p class="mt-1 text-sm text-slate-500">Review administrator access and activity across all sites.</p>
    </div>
    <button class="primary site-logs-print-button" type="button" onclick="window.print()"><i class="fa-solid fa-file-pdf"></i>Print / Save PDF</button>
  </div>

  <form class="site-logs-toolbar grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 md:grid-cols-12 md:items-end" method="get">
    <label class="col-md-3 grid gap-1.5 text-sm font-medium text-slate-700">Event
      <select class="form-control" name="event"><option value="">All events</option><?php foreach ($eventTypes as $type): ?><option value="<?= site_logs_h($type) ?>" <?= $event === $type ? 'selected' : '' ?>><?= site_logs_h(site_logs_label($type)) ?></option><?php endforeach; ?></select>
    </label>
    <label class="col-md-3 grid gap-1.5 text-sm font-medium text-slate-700">Username
      <select class="form-control" name="username">
        <option value="">All usernames</option>
        <?php foreach ($usernames as $availableUsername): ?><option value="<?= site_logs_h($availableUsername) ?>" <?= $username === (string) $availableUsername ? 'selected' : '' ?>><?= site_logs_h($availableUsername) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="col-md-3 grid gap-1.5 text-sm font-medium text-slate-700">Site
      <?php if ($siteScoped): ?><input class="form-control" value="<?= site_logs_h($sites[0]['site_name'] ?? 'Current site') ?>" readonly><input type="hidden" name="site_id" value="<?= $selectedSiteId ?>"><?php else: ?><select class="form-control" name="site_id"><option value="0">All sites</option><?php foreach ($sites as $site): ?><option value="<?= (int) $site['id'] ?>" <?= $siteId === (int) $site['id'] ? 'selected' : '' ?>><?= site_logs_h($site['site_name']) ?></option><?php endforeach; ?></select><?php endif; ?>
    </label>
    <label class="col-md-3 grid gap-1.5 text-sm font-medium text-slate-700">From<input class="form-control" name="from" type="date" value="<?= site_logs_h($from) ?>"></label>
    <label class="col-md-3 grid gap-1.5 text-sm font-medium text-slate-700">To<input class="form-control" name="to" type="date" value="<?= site_logs_h($to) ?>"></label>
    <button class="col-md-3 secondary self-end" type="submit"><i class="fa-solid fa-filter"></i>Filter</button>
    <a class="col-md-3 secondary inline-flex items-center justify-center self-end no-underline" href="<?= site_logs_h(admin_url('site-logs')) ?>"><i class="fa-solid fa-rotate-left"></i>Reset</a>
  </form>

  <div class="admin-card overflow-x-auto p-0">
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 p-4"><h3 class="font-medium">Security activity</h3><span class="text-sm text-slate-500"><?= $totalLogs ?> records</span></div>
    <table class="site-logs-table">
      <thead><tr><th>Date & time</th><th>Event</th><th>Administrator</th><th>Site</th><th>Description</th><th>IP address</th></tr></thead>
      <tbody>
      <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-slate-500">No security logs match these filters.</td></tr><?php endif; ?>
      <?php foreach ($logs as $log): $eventClass = str_contains((string) $log['event_type'], 'failed') ? 'failed' : ((string) $log['event_type'] === 'logout' ? 'logout' : ''); ?>
        <tr>
          <td><?= site_logs_h(date('Y-m-d H:i:s', strtotime((string) $log['created_at']))) ?></td>
          <td><span class="site-logs-event <?= $eventClass ?>"><?= site_logs_h(site_logs_label((string) $log['event_type'])) ?></span></td>
          <td><?= site_logs_h($log['username'] ?: 'Unknown') ?></td>
          <td><?= site_logs_h($log['site_name'] ?: 'All sites') ?></td>
          <td><?= site_logs_h($log['description']) ?></td>
          <td><?= site_logs_h($log['ip_address'] ?: 'Unknown') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Security activity pages">
      <span class="text-sm text-slate-500">Page <?= $page ?> of <?= $totalPages ?></span>
      <div class="flex items-center gap-2">
        <?php if ($page > 1): ?>
          <?php $paginationQuery['page'] = $page - 1; ?>
          <a class="secondary inline-flex items-center no-underline" href="<?= site_logs_h(admin_url('site-logs') . '?' . http_build_query($paginationQuery)) ?>"><i class="fa-solid fa-chevron-left"></i>Previous</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
          <?php $paginationQuery['page'] = $page + 1; ?>
          <a class="secondary inline-flex items-center no-underline" href="<?= site_logs_h(admin_url('site-logs') . '?' . http_build_query($paginationQuery)) ?>">Next<i class="fa-solid fa-chevron-right"></i></a>
        <?php endif; ?>
      </div>
    </nav>
  <?php endif; ?>
</section>
<?php
admin_footer();
