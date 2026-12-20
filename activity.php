<?php
require_once 'bootstrap.php';
requireAuth();

$activity = $conn->query("SELECT a.*, u.username FROM product_activity a LEFT JOIN users u ON u.id = a.actor_user_id ORDER BY a.created_at DESC, a.id DESC LIMIT 100");
$deleted = $conn->query("SELECT id, product_name, product_price, quantity, deleted_at FROM products WHERE deleted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) ORDER BY deleted_at DESC LIMIT 100");
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
$deletedCount = $deleted->num_rows;
$activityCount = $activity->num_rows;
$actionIcons = ['created' => 'fa-circle-plus', 'updated' => 'fa-pen-to-square', 'deleted' => 'fa-trash-can', 'restored' => 'fa-rotate-left'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Review product changes and restore recently deleted products.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="assets/lovalog-favicon.svg">
    <title>Product Activity | LovaLog</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .activity-main { flex: 1; padding: 38px 0 56px; }
        .activity-hero { display:flex; justify-content:space-between; align-items:flex-end; gap:24px; margin: 0 auto 28px; }
        .activity-kicker { display:inline-flex; align-items:center; gap:8px; color:var(--green-deep); background:rgba(22,163,74,.09); border:1px solid rgba(22,163,74,.18); border-radius:999px; padding:6px 12px; font-size:.74rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
        .activity-hero h1 { margin:14px 0 6px; font-family:var(--font-display); font-size:clamp(1.8rem,4vw,2.5rem); font-weight:800; letter-spacing:-.04em; }
        .activity-hero p { margin:0; color:var(--text-muted); max-width:620px; }
        .activity-back { flex:0 0 auto; }
        .activity-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; margin-bottom:24px; }
        .summary-card { display:flex; align-items:center; gap:14px; padding:18px 20px; background:#fff; border:1px solid var(--border); border-radius:var(--radius-lg); box-shadow:var(--shadow-sm); }
        .summary-icon { display:grid; place-items:center; width:44px; height:44px; flex:0 0 44px; color:var(--green-deep); background:rgba(22,163,74,.1); border-radius:14px; font-size:1.05rem; }
        .summary-card.deleted .summary-icon { color:#b45309; background:#fff4df; }
        .summary-number { display:block; color:var(--text-primary); font-size:1.35rem; line-height:1.15; font-weight:800; }
        .summary-label { display:block; margin-top:3px; color:var(--text-muted); font-size:.8rem; }
        .activity-alert { border:0; border-radius:var(--radius); box-shadow:var(--shadow-sm); }
        .activity-panel { margin-top:24px; overflow:hidden; background:#fff; border:1px solid var(--border); border-radius:var(--radius-lg); box-shadow:var(--shadow-sm); }
        .panel-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:20px 22px; border-bottom:1px solid var(--border); }
        .panel-title { display:flex; align-items:center; gap:11px; margin:0; font-size:1.05rem; font-weight:750; }
        .panel-title-icon { color:var(--green); }
        .panel-note { color:var(--text-muted); font-size:.78rem; }
        .activity-table { margin:0; min-width:720px; }
        .activity-table thead th { padding:12px 18px; color:#737b73; background:#f8faf7; border-bottom:1px solid var(--border); font-size:.68rem; font-weight:700; letter-spacing:.075em; text-transform:uppercase; white-space:nowrap; }
        .activity-table tbody td { padding:14px 18px; border-color:#eef1ed; vertical-align:middle; }
        .activity-table tbody tr:last-child td { border-bottom:0; }
        .product-cell { display:flex; align-items:center; gap:11px; min-width:170px; font-weight:650; }
        .product-mark { display:grid; place-items:center; width:34px; height:34px; flex:0 0 34px; color:#54715a; background:#f0f5f0; border-radius:11px; }
        .action-badge { display:inline-flex; align-items:center; gap:7px; padding:6px 9px; border-radius:999px; font-size:.72rem; font-weight:700; }
        .action-created { color:#166534; background:#eaf7ee; }
        .action-updated { color:#1d4ed8; background:#edf3ff; }
        .action-deleted { color:#b42318; background:#fff0ee; }
        .action-restored { color:#7c4a03; background:#fff5dc; }
        .time-cell { color:#69736b; font-size:.8rem; white-space:nowrap; }
        .change-value { display:inline-block; min-width:60px; text-align:right; font-variant-numeric:tabular-nums; }
        .change-arrow { margin:0 7px; color:#9aa39b; }
        .actor-cell { color:#3f4b41; font-size:.83rem; }
        .restore-button { display:inline-flex; align-items:center; gap:7px; border-radius:9px; padding:7px 11px; font-size:.78rem; font-weight:700; white-space:nowrap; }
        .deleted-time { color:var(--text-muted); font-size:.8rem; white-space:nowrap; }
        .empty-row { padding:42px 18px !important; text-align:center; color:var(--text-muted); }
        .empty-row i { display:block; margin:0 auto 10px; color:#a6b1a6; font-size:1.5rem; }
        @media (max-width: 767.98px) {
            .activity-main { padding:26px 0 42px; }
            .activity-hero { align-items:flex-start; flex-direction:column; gap:16px; }
            .activity-back { width:100%; justify-content:center; }
            .activity-summary { gap:10px; }
            .summary-card { padding:14px; gap:10px; }
            .summary-icon { width:38px; height:38px; flex-basis:38px; border-radius:12px; }
            .summary-number { font-size:1.15rem; }
            .panel-heading { align-items:flex-start; flex-direction:column; padding:17px; }
            .activity-table thead th, .activity-table tbody td { padding-left:13px; padding-right:13px; }
        }
        @media (max-width: 420px) {
            .activity-summary { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <main class="activity-main container px-3 px-lg-4">
        <header class="activity-hero">
            <div>
                <span class="activity-kicker"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Store history</span>
                <h1>Product activity</h1>
                <p>See what changed in your catalog and bring back products removed by mistake.</p>
            </div>
            <a class="btn btn-outline-success activity-back" href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to products</a>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success activity-alert" role="status"><i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>Product restored to the catalog.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger activity-alert" role="alert"><i class="fa-solid fa-circle-exclamation me-2" aria-hidden="true"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="activity-summary" aria-label="Activity summary">
            <article class="summary-card deleted">
                <span class="summary-icon"><i class="fa-solid fa-trash-can-arrow-up" aria-hidden="true"></i></span>
                <div><span class="summary-number"><?= $deletedCount ?></span><span class="summary-label">Products available to restore</span></div>
            </article>
            <article class="summary-card">
                <span class="summary-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                <div><span class="summary-number"><?= $activityCount ?></span><span class="summary-label">Recent events shown (up to 100)</span></div>
            </article>
        </div>

        <section class="activity-panel" aria-labelledby="deleted-heading">
            <div class="panel-heading">
                <h2 class="panel-title" id="deleted-heading"><i class="panel-title-icon fa-solid fa-trash-can-arrow-up" aria-hidden="true"></i> Recently deleted</h2>
                <span class="panel-note">Restore products within 30 days of deletion.</span>
            </div>
            <div class="table-responsive">
                <table class="table activity-table">
                    <thead><tr><th>Product</th><th>Price</th><th>Stock on hand</th><th>Deleted</th><th><span class="visually-hidden">Action</span></th></tr></thead>
                    <tbody>
                    <?php if ($deletedCount === 0): ?>
                        <tr><td colspan="5" class="empty-row"><i class="fa-regular fa-circle-check" aria-hidden="true"></i>Nothing to restore right now.</td></tr>
                    <?php else: while ($row = $deleted->fetch_assoc()): ?>
                        <tr>
                            <td><div class="product-cell"><span class="product-mark"><i class="fa-solid fa-box" aria-hidden="true"></i></span><?= htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8') ?></div></td>
                            <td class="text-nowrap">&#8369;<?= number_format((float)$row['product_price'], 2) ?></td>
                            <td><?= (int)$row['quantity'] ?></td>
                            <td class="deleted-time" title="<?= htmlspecialchars($row['deleted_at'], ENT_QUOTES, 'UTF-8') ?>"><?= date('M j, Y · g:i A', strtotime($row['deleted_at'])) ?></td>
                            <td><form method="POST" action="restore.php"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-outline-success restore-button" type="submit"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Restore</button></form></td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="activity-panel" aria-labelledby="history-heading">
            <div class="panel-heading">
                <h2 class="panel-title" id="history-heading"><i class="panel-title-icon fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Recent changes</h2>
                <span class="panel-note">Price and stock movements are recorded with each product action.</span>
            </div>
            <div class="table-responsive">
                <table class="table activity-table">
                    <thead><tr><th>Time</th><th>Action</th><th>Product</th><th>Price</th><th>Stock on hand</th><th>By</th></tr></thead>
                    <tbody>
                    <?php if ($activityCount === 0): ?>
                        <tr><td colspan="6" class="empty-row"><i class="fa-regular fa-folder-open" aria-hidden="true"></i>No product changes have been recorded yet.</td></tr>
                    <?php else: while ($row = $activity->fetch_assoc()): $action = $row['action']; ?>
                        <tr>
                            <td class="time-cell" title="<?= htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= date('M j, Y · g:i A', strtotime($row['created_at'])) ?></td>
                            <td><span class="action-badge action-<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid <?= $actionIcons[$action] ?? 'fa-circle' ?>" aria-hidden="true"></i><?= htmlspecialchars(ucfirst($action), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><div class="product-cell"><span class="product-mark"><i class="fa-solid fa-box" aria-hidden="true"></i></span><?= htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8') ?></div></td>
                            <td class="text-nowrap"><span class="change-value"><?= $row['old_price'] === null ? '&mdash;' : '&#8369;' . number_format((float)$row['old_price'], 2) ?></span><span class="change-arrow" aria-hidden="true">&rarr;</span><span class="change-value"><?= $row['new_price'] === null ? '&mdash;' : '&#8369;' . number_format((float)$row['new_price'], 2) ?></span></td>
                            <td class="text-nowrap"><span class="change-value"><?= $row['old_quantity'] === null ? '&mdash;' : (int)$row['old_quantity'] ?></span><span class="change-arrow" aria-hidden="true">&rarr;</span><span class="change-value"><?= $row['new_quantity'] === null ? '&mdash;' : (int)$row['new_quantity'] ?></span></td>
                            <td class="actor-cell"><i class="fa-regular fa-user me-1" aria-hidden="true"></i><?= htmlspecialchars($row['username'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>
