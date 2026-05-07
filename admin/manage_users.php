<?php
$pageTitle = 'Manage Users';
require_once '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../login.php'); exit; }

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id !== $_SESSION['user_id']) {
        $claimsExist = $pdo->query("SHOW TABLES LIKE 'claims'")->fetchColumn();
        if ($claimsExist) $pdo->prepare("DELETE FROM claims WHERE claimant_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM matches WHERE lost_id IN (SELECT id FROM items WHERE user_id=?) OR found_id IN (SELECT id FROM items WHERE user_id=?)")->execute([$id,$id]);
        $pdo->prepare("DELETE FROM items WHERE user_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    }
    header('Location: manage_users.php?msg=deleted'); exit;
}

$users = $pdo->query("
    SELECT u.*, COUNT(DISTINCT i.id) AS item_count,
           COALESCE((SELECT COUNT(*) FROM claims WHERE claimant_id=u.id), 0) AS claim_count
    FROM users u
    LEFT JOIN items i ON u.id=i.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<div class="page-header">
    <h1>Manage Users</h1>
    <p>All registered users and their activity.</p>
</div>

<?php if (isset($_GET['msg'])): ?><div class="alert alert-success">User deleted.</div><?php endif; ?>

<div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Items</th><th>Claims</th><th>Registered</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td style="color:var(--muted)"><?php echo $u['id']; ?></td>
                <td><?php echo htmlspecialchars($u['name']); ?></td>
                <td style="color:var(--muted);font-size:.82rem;"><?php echo htmlspecialchars($u['email']); ?></td>
                <td><span class="badge badge-<?php echo $u['role']==='admin'?'matched':'open'; ?>"><?php echo $u['role']; ?></span></td>
                <td><?php echo $u['item_count']; ?></td>
                <td><?php echo $u['claim_count']; ?></td>
                <td style="color:var(--muted);font-size:.82rem;"><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                <td>
                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                    <a href="manage_users.php?delete=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm"
                        onclick="return false;" data-href="manage_users.php?delete=<?php echo $u['id']; ?>">Delete</a>
                    <?php else: ?>
                    <span style="font-size:.78rem;color:var(--muted);">You</span>
                    <?php endif; ?>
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
        showConfirm({ type:'danger', title:'Delete user?', message:'This permanently deletes the user and all their items and claims.', okLabel:'Yes, delete' },
            function() { window.location.href = href; });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
