<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
if (admin_is_super_admin() && (string) ($_GET['switch'] ?? '') === '1') {
    unset($_SESSION['hyena_admin_selected_site_id']);
}
require_admin_page('available-sites');

if (!admin_is_super_admin()) {
    header('Location: ' . admin_first_allowed_url());
    exit;
}

$sites = admin_available_sites();
$selectionError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siteId = (int) ($_POST['site_id'] ?? 0);
    $site = admin_set_selected_site($siteId);

    if ($site) {
        header('Location: ' . admin_first_allowed_url());
        exit;
    }

    $selectionError = 'Choose a valid site to continue.';
}

admin_header('Available Sites', 'available-sites');
?>
<section>
      <div class="mb-5">
        <h2 class="text-lg font-bold">Available sites</h2>
        <p class="mt-1 text-sm text-slate-500">Select the website you want to work with. You can switch sites later from the admin header.</p>
      </div>

      <?php if ($selectionError): ?>
        <p class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($selectionError, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <?php if ($sites): ?>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          <?php foreach ($sites as $site): ?>
            <?php
              $status = str_replace('_', ' ', (string) $site['status']);
              $setupStatus = str_replace('_', ' ', (string) $site['setup_status']);
              $domain = (string) ($site['primary_domain'] ?: $site['site_slug']);
              $websiteType = trim((string) ($site['website_type'] ?? '')) ?: 'Not specified';
              $brandLogo = trim((string) ($site['brand_logo'] ?? ''));
            ?>
            <form method="post" class="site-card flex min-h-56 flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
              <input type="hidden" name="site_id" value="<?= (int) $site['id'] ?>">
              <div class="mb-5 flex items-start justify-between gap-3">
                <?php if ($brandLogo !== ''): ?>
                  <span class="site-icon site-logo grid h-11 w-11 place-items-center overflow-hidden rounded-full border border-slate-200 bg-white p-1"><img class="max-h-full max-w-full object-contain" src="<?= htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $site['site_name'], ENT_QUOTES, 'UTF-8') ?> logo"></span>
                <?php else: ?>
                  <span class="site-icon grid h-11 w-11 place-items-center rounded-xl bg-sky-100 text-sky-600"><i class="fa-solid fa-display"></i></span>
                <?php endif; ?>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold capitalize text-emerald-700"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <h3 class="text-lg font-bold"><?= htmlspecialchars((string) $site['site_name'], ENT_QUOTES, 'UTF-8') ?></h3>
              <p class="mt-1 break-all text-sm text-slate-500"><?= htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') ?></p>
              <p class="mt-3 text-sm font-semibold text-slate-700"><?= htmlspecialchars($websiteType, ENT_QUOTES, 'UTF-8') ?></p>
              <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-500">
                <span class="site-meta rounded-md bg-slate-100 px-2 py-1"><?= htmlspecialchars((string) $site['site_ref'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="site-meta rounded-md bg-slate-100 px-2 py-1 capitalize">Setup: <?= htmlspecialchars($setupStatus, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="mt-auto pt-6">
                <button class="inline-flex w-full items-center justify-center rounded-lg bg-sky-500 px-4 py-3 text-sm font-bold text-white hover:bg-sky-600" type="submit">Choose</button>
              </div>
            </form>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center">
          <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-slate-100 text-slate-400"><i class="fa-solid fa-globe"></i></span>
          <h3 class="mt-4 font-bold">No sites are available</h3>
          <p class="mt-1 text-sm text-slate-500">Approve a company registration to create the first site.</p>
          <a class="mt-5 inline-flex rounded-xl bg-sky-500 px-4 py-3 text-sm font-bold text-white" href="<?= htmlspecialchars(admin_url('companies'), ENT_QUOTES, 'UTF-8') ?>">Open company registrations</a>
        </div>
      <?php endif; ?>
  </section>
  <script>
    function showAdminUpdateNotice() {
      const noticeKey = 'judylinkAdminUpdateNotice:tour-wizard-v2';
      try {
        if (localStorage.getItem(noticeKey) === 'seen') return;
        localStorage.setItem(noticeKey, 'seen');
      } catch {
        return;
      }
      Swal.fire({
        title: 'Admin updates',
        html: '<div class="text-left text-sm text-slate-600"><p class="mb-3">The tour management workflow has been updated.</p><ul class="grid gap-2"><li><i class="fa-solid fa-check mr-2 text-emerald-500"></i>Add tours now uses clear guided steps.</li><li><i class="fa-solid fa-check mr-2 text-emerald-500"></i>Private and group pricing support guest ranges.</li><li><i class="fa-solid fa-check mr-2 text-emerald-500"></i>Private and group child prices can be set separately.</li><li><i class="fa-solid fa-check mr-2 text-emerald-500"></i>You receive confirmation after the tour is saved.</li></ul></div>',
        icon: 'info',
        confirmButtonText: 'Got it',
        confirmButtonColor: '#2FABE1',
        width: 'min(30rem, calc(100vw - 2rem))',
      });
    }

    showAdminUpdateNotice();
  </script>
<?php admin_footer(); ?>
