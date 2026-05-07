<?php
$pageTitle = 'Manage Items';
require_once '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../login.php'); exit; }

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $claimsExist = $pdo->query("SHOW TABLES LIKE 'claims'")->fetchColumn();
    if ($claimsExist) $pdo->prepare("DELETE FROM claims WHERE item_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM matches WHERE lost_id=? OR found_id=?")->execute([$id,$id]);
    $pdo->prepare("DELETE FROM items WHERE id=?")->execute([$id]);
    header('Location: manage_items.php?msg=deleted'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $pdo->prepare("UPDATE items SET status=? WHERE id=?")->execute([$_POST['status'], (int)$_POST['item_id']]);
    header('Location: manage_items.php?msg=updated'); exit;
}

$items = $pdo->query("SELECT i.*, u.name AS reporter FROM items i LEFT JOIN users u ON i.user_id=u.id ORDER BY i.created_at DESC")->fetchAll();
?>

<div class="page-header">
    <h1>Manage Items</h1>
    <p>View, update, or delete all reports.</p>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success"><?php echo $_GET['msg']==='deleted' ? 'Item deleted.' : 'Status updated.'; ?></div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>#</th><th>Title</th><th>Type</th><th>Category</th><th>Location</th><th>Reporter</th><th>Map</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td style="color:var(--muted)"><?php echo $item['id']; ?></td>
                <td>
                    <a href="../item_detail.php?id=<?php echo $item['id']; ?>" style="color:var(--accent);font-weight:600;text-decoration:none;">
                        <?php echo htmlspecialchars(mb_strimwidth($item['title'], 0, 28, '...')); ?>
                    </a>
                </td>
                <td><span class="badge badge-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span></td>
                <td><?php echo htmlspecialchars($item['category'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars(mb_strimwidth($item['location'] ?? '', 0, 18, '...')); ?></td>
                <td><?php echo htmlspecialchars($item['reporter'] ?? '—'); ?></td>
                <td><?php echo $item['latitude'] ? '<span style="color:var(--found);font-size:.78rem;font-weight:600;">Pinned</span>' : '<span style="color:var(--muted);font-size:.78rem;">No</span>'; ?></td>
                <td>
                    <form method="POST" style="display:inline-flex;gap:.35rem;align-items:center;">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <select name="status" style="padding:.25rem .45rem;font-size:.78rem;border:1px solid var(--border);border-radius:var(--r-sm);background:var(--white);font-family:inherit;">
                            <option value="open"    <?php if($item['status']==='open')    echo 'selected'; ?>>Open</option>
                            <option value="matched" <?php if($item['status']==='matched') echo 'selected'; ?>>Matched</option>
                            <option value="closed"  <?php if($item['status']==='closed')  echo 'selected'; ?>>Closed</option>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-success btn-sm">Save</button>
                    </form>
                </td>
                <td>
                    <a href="manage_items.php?delete=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm"
                        onclick="return false;" data-href="manage_items.php?delete=<?php echo $item['id']; ?>">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
document.querySelectorAll('a[data-href]').forEach(function(el) {
    el.addEventListener('click', function(e) {
        e.preventDefault();
        var href = this.getAttribute('data-href');
        showConfirm({ type:'danger', title:'Delete item?', message:'This permanently deletes the item and all its claims.', okLabel:'Yes, delete' },
            function() { window.location.href = href; });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
