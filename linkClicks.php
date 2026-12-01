<?php
define('ADMIN_HASH',   '63b38ded3ce608f47342f48fe9ac1639');
define('COOKIE_TOKEN', hash('sha256', ADMIN_HASH . 'uru_admin_salt'));
if (!isset($_COOKIE['uru_admin']) || $_COOKIE['uru_admin'] !== COOKIE_TOKEN) {
    header('Location: admin.php'); exit;
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

include('dbConnect/dbConnect.inc.php');

// ── Fetch all rows that have link clicks ──────────────────────────────────────
$sql = "
    SELECT
        v.ID, v.VIEW_DATE_TIME, v.IP_ADDRESS, v.IP_LOCATION, v.IP_ORG,
        v.LINKS_CLICKED, v.VIEW_CODE,
        CONCAT(p.FIRST_NAME, ' ', p.LAST_NAME) AS PLAYER_NAME,
        p.URL_SLUG AS PAGE_URL,
        CONCAT(vw.FIRST_NAME, ' ', vw.LAST_NAME) AS VIEWER_NAME
    FROM PP_VIEW_LOG v
    LEFT JOIN PP_PLAYERS p  ON p.ID  = v.PLAYER_ID
    LEFT JOIN PP_ALLOWED_VIEWERS vw ON vw.ID = v.VIEWER_ID
    WHERE v.LINKS_CLICKED IS NOT NULL AND v.LINKS_CLICKED <> ''
    ORDER BY v.VIEW_DATE_TIME DESC
";
$res  = mysqli_query($cn, $sql);
$rows = [];
while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;

// ── Aggregate: link → count ───────────────────────────────────────────────────
$linkCounts = [];
foreach ($rows as $r) {
    foreach (explode(',', $r['LINKS_CLICKED']) as $lnk) {
        $lnk = trim($lnk);
        if ($lnk === '') continue;
        $linkCounts[$lnk] = ($linkCounts[$lnk] ?? 0) + 1;
    }
}
arsort($linkCounts);

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Link Clicks — URU Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
body { background:#f4f6f9; }
.top-bar { background:#1a2535; color:#fff; padding:12px 24px; display:flex; align-items:center; gap:16px; }
.top-bar a { color:#E9A900; text-decoration:none; font-size:13px; }
.card { border:none; border-radius:8px; box-shadow:0 1px 4px rgba(0,0,0,.08); }
.badge-link { background:#e8f4fd; color:#1a56a0; font-weight:600; font-size:12px; border-radius:4px; padding:2px 7px; }
.link-pill { display:inline-block; background:#1a2535; color:#fff; border-radius:20px; padding:3px 12px; font-size:12px; margin:2px; }
</style>
</head>
<body>

<div class="top-bar">
  <strong style="font-size:16px;">&#128279; Link Clicks</strong>
  <a href="admin.php"><i class="fa fa-home"></i> Admin</a>
  <a href="playerProfileViewList.php"><i class="fa fa-eye"></i> Profile Views</a>
</div>

<div class="container-fluid py-4">

  <!-- Summary cards -->
  <div class="row g-3 mb-4">
    <div class="col-sm-4">
      <div class="card p-3 text-center">
        <div class="fs-2 fw-bold text-primary"><?= count($rows) ?></div>
        <div class="text-muted small">Views with a link click</div>
      </div>
    </div>
    <div class="col-sm-4">
      <div class="card p-3 text-center">
        <div class="fs-2 fw-bold text-success"><?= array_sum($linkCounts) ?></div>
        <div class="text-muted small">Total link clicks</div>
      </div>
    </div>
    <div class="col-sm-4">
      <div class="card p-3 text-center">
        <div class="fs-2 fw-bold text-warning"><?= count($linkCounts) ?></div>
        <div class="text-muted small">Unique links clicked</div>
      </div>
    </div>
  </div>

  <!-- Top links -->
  <?php if ($linkCounts): ?>
  <div class="card mb-4 p-4">
    <h5 class="mb-3">Most-clicked links</h5>
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-dark"><tr><th>#</th><th>Link</th><th class="text-center">Clicks</th></tr></thead>
        <tbody>
        <?php $rank=1; foreach ($linkCounts as $lnk => $cnt): ?>
        <tr>
          <td class="text-muted"><?= $rank++ ?></td>
          <td><span class="badge-link"><?= h($lnk) ?></span></td>
          <td class="text-center fw-bold"><?= $cnt ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Per-visit detail -->
  <div class="card p-4">
    <h5 class="mb-3">Every view with a link click</h5>
    <?php if (empty($rows)): ?>
      <p class="text-muted">No link clicks recorded yet.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th>Date / Time</th>
            <th>Player</th>
            <th>Viewer</th>
            <th>IP</th>
            <th>Location / Org</th>
            <th>Links Clicked</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td class="text-nowrap text-muted small"><?php $dt=new DateTime($r['VIEW_DATE_TIME'],new DateTimeZone('America/Chicago')); echo $dt->format('M j, Y g:ia'); ?></td>
          <td>
            <?php if ($r['PAGE_URL']): ?>
            <a href="https://uru.soccer/<?= h($r['PAGE_URL']) ?>" target="_blank" class="text-decoration-none fw-semibold"><?= h($r['PLAYER_NAME'] ?? '') ?></a>
            <?php else: ?>
            <?= h($r['PLAYER_NAME']) ?>
            <?php endif; ?>
          </td>
          <td class="small"><?= $r['VIEWER_NAME'] ? h($r['VIEWER_NAME']) : '<span class="text-muted">—</span>' ?></td>
          <td class="small">
            <a href="ipDetail.php?ip=<?= h($r['IP_ADDRESS']) ?>" class="text-decoration-none"><?= h($r['IP_ADDRESS']) ?></a>
          </td>
          <td class="small text-muted"><?= h($r['IP_LOCATION']) ?><?= $r['IP_ORG'] ? '<br><span style="font-size:11px">'.h($r['IP_ORG']).'</span>' : '' ?></td>
          <td>
            <?php foreach (explode(',', $r['LINKS_CLICKED']) as $lnk): $lnk = trim($lnk); if ($lnk === '') continue; ?>
            <span class="link-pill"><?= h($lnk) ?></span>
            <?php endforeach; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>
