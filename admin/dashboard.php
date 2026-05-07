<?php
$pageTitle = 'Admin Dashboard';
require_once '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../login.php'); exit; }

$totalLost    = $pdo->query("SELECT COUNT(*) FROM items WHERE type='lost'")->fetchColumn();
$totalFound   = $pdo->query("SELECT COUNT(*) FROM items WHERE type='found'")->fetchColumn();
$totalMatched = $pdo->query("SELECT COUNT(*) FROM matches")->fetchColumn();
$totalUsers   = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();

$claimsExist   = $pdo->query("SHOW TABLES LIKE 'claims'")->fetchColumn();
$pendingClaims = 0;
$recentClaims  = [];
if ($claimsExist) {
    $pendingClaims = $pdo->query("SELECT COUNT(*) FROM claims WHERE status='pending'")->fetchColumn();
    $recentClaims  = $pdo->query("SELECT c.*, i.title AS item_title, u.name AS claimant_name FROM claims c JOIN items i ON c.item_id=i.id JOIN users u ON c.claimant_id=u.id ORDER BY c.created_at DESC LIMIT 6")->fetchAll();
}
$recentItems = $pdo->query("SELECT i.*, u.name AS reporter FROM items i LEFT JOIN users u ON i.user_id=u.id ORDER BY i.created_at DESC LIMIT 8")->fetchAll();
?>

<div class="page-header">
    <h1>Admin Dashboard</h1>
    <p>Overview of the Lost &amp; Found system</p>
</div>

<div class="stats-bar">
    <div class="stat-card"><div class="num"><?php echo $totalLost; ?></div><div class="label">Lost Items</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalFound; ?></div><div class="label">Found Items</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalMatched; ?></div><div class="label">Matches</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalUsers; ?></div><div class="label">Users</div></div>
    <div class="stat-card">
        <div class="num" style="color:<?php echo $pendingClaims > 0 ? 'var(--warn)' : 'var(--found)'; ?>">
            <?php echo $pendingClaims; ?>
        </div>
        <div class="label">Pending Claims</div>
    </div>
</div>

<?php if ($pendingClaims > 0): ?>
<div class="alert alert-warning">
    <strong><?php echo $pendingClaims; ?> claim<?php echo $pendingClaims > 1 ? 's' : ''; ?> awaiting review.</strong>
    <a href="verify_claims.php" style="margin-left:.75rem;color:inherit;font-weight:700;text-decoration:underline;">Review now &rarr;</a>
</div>
<?php endif; ?>

<?php if (!$claimsExist): ?>
<div class="alert alert-warning">
    <strong>Setup needed:</strong> Run <code>database_setup.sql</code> in phpMyAdmin to enable claim verification.
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;" class="admin-grid">
    <div>
        <div class="section-header">
            <h2>Recent Items</h2>
            <a href="manage_items.php" class="btn btn-ghost btn-sm">Manage all</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Title</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    <?php foreach ($recentItems as $r): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(mb_strimwidth($r['title'], 0, 28, '...')); ?></td>
                        <td><span class="badge badge-<?php echo $r['type']; ?>"><?php echo $r['type']; ?></span></td>
                        <td><span class="badge badge-<?php echo $r['status']; ?>"><?php echo $r['status']; ?></span></td>
                        <td style="color:var(--muted)"><?php echo date('d/m/Y', strtotime($r['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="section-header">
            <h2>Recent Claims</h2>
            <a href="verify_claims.php" class="btn btn-ghost btn-sm">Review all</a>
        </div>
        <?php if (empty($recentClaims)): ?>
        <div class="empty-state" style="padding:2rem 1rem;">
            <h3>No claims yet</h3>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item</th><th>Claimant</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($recentClaims as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(mb_strimwidth($c['item_title'], 0, 22, '...')); ?></td>
                        <td><?php echo htmlspecialchars($c['claimant_name']); ?></td>
                        <td><span class="badge badge-<?php echo $c['status']; ?>"><?php echo $c['status']; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div style="display:flex;gap:.75rem;margin-top:1.5rem;flex-wrap:wrap;">
    <a href="verify_claims.php" class="btn btn-primary">Review Claims</a>
    <a href="manage_items.php"  class="btn btn-ghost">Manage Items</a>
    <a href="manage_users.php"  class="btn btn-ghost">Manage Users</a>
</div>

<style>@media(max-width:768px){.admin-grid{grid-template-columns:1fr!important}}</style>

<?php require_once '../includes/footer.php'; ?>
