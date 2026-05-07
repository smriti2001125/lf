<?php
$pageTitle = 'My Reports';
require_once 'includes/header.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del = $pdo->prepare("DELETE FROM items WHERE id = ? AND user_id = ?");
    $del->execute([(int)$_GET['delete'], $_SESSION['user_id']]);
    header('Location: my_reports.php?deleted=1'); exit;
}

// Fetch user's reported items
$items = $pdo->prepare("
    SELECT * FROM items
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$items->execute([$_SESSION['user_id']]);
$myItems = $items->fetchAll();
?>

<div class="page-header">
    <h1>My Reports</h1>
    <p>All items you have reported as lost or found.</p>
</div>

<?php if (isset($_GET['deleted'])): ?>
<div class="alert alert-success">Item deleted successfully.</div>
<?php endif; ?>

<?php if (empty($myItems)): ?>
<div class="empty-state">
    <div class="icon">&#128269;</div>
    <h3>No reports yet</h3>
    <p>You have not reported any lost or found items yet.</p>
    <div style="display:flex;gap:.75rem;justify-content:center;margin-top:1rem">
        <a href="report_lost.php" class="btn btn-primary">Report Lost Item</a>
        <a href="report_found.php" class="btn btn-secondary">Report Found Item</a>
    </div>
</div>

<?php else: ?>

<!-- STATS -->
<div style="display:flex;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap">
    <?php
    $totalLost  = count(array_filter($myItems, fn($i) => $i['type'] === 'lost'));
    $totalFound = count(array_filter($myItems, fn($i) => $i['type'] === 'found'));
    $totalOpen  = count(array_filter($myItems, fn($i) => $i['status'] === 'open'));
    ?>
    <div class="stat-card"><div class="num"><?php echo count($myItems); ?></div><div class="label">Total Reports</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalLost; ?></div><div class="label">Lost Items</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalFound; ?></div><div class="label">Found Items</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalOpen; ?></div><div class="label">Still Open</div></div>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Type</th>
                <th>Category</th>
                <th>Location</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($myItems as $item): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:.6rem">
                        <?php if ($item['image'] && file_exists(__DIR__ . '/uploads/' . $item['image'])): ?>
                        <img src="/lf/uploads/<?php echo htmlspecialchars($item['image']); ?>"
                             style="width:36px;height:36px;object-fit:cover;border-radius:4px;border:1px solid var(--border)">
                        <?php else: ?>
                        <div style="width:36px;height:36px;border-radius:4px;border:1px solid var(--border);background:var(--surface);display:flex;align-items:center;justify-content:center;font-size:.65rem;color:var(--muted);font-family:sans-serif">No img</div>
                        <?php endif; ?>
                        <strong style="font-size:.82rem;font-family:sans-serif"><?php echo htmlspecialchars($item['title']); ?></strong>
                    </div>
                </td>
                <td><span class="badge badge-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span></td>
                <td style="font-size:.78rem;font-family:sans-serif"><?php echo htmlspecialchars($item['category'] ?? '—'); ?></td>
                <td style="font-size:.78rem;font-family:sans-serif"><?php echo htmlspecialchars($item['location'] ?? '—'); ?></td>
                <td style="font-size:.78rem;font-family:sans-serif"><?php echo date('d M Y', strtotime($item['created_at'])); ?></td>
                <td><span class="badge badge-<?php echo $item['status']; ?>"><?php echo $item['status']; ?></span></td>
                <td>
                    <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                        <a href="item_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-ghost btn-sm">View</a>
                        <?php if ($item['status'] === 'open'): ?>
                        <a href="my_reports.php?delete=<?php echo $item['id']; ?>"
                           class="btn btn-ghost btn-sm"
                           style="color:var(--lost);border-color:var(--lost)"
                           data-href="my_reports.php?delete=<?php echo $item['id']; ?>">Delete</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>