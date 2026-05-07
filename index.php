<?php
$pageTitle = 'Home';
require_once 'includes/header.php';

$totalLost    = $pdo->query("SELECT COUNT(*) FROM items WHERE type='lost'")->fetchColumn();
$totalFound   = $pdo->query("SELECT COUNT(*) FROM items WHERE type='found'")->fetchColumn();
$totalMatched = $pdo->query("SELECT COUNT(*) FROM items WHERE status='matched'")->fetchColumn();
$recent       = $pdo->query("SELECT i.*, u.name AS reporter FROM items i LEFT JOIN users u ON i.user_id=u.id ORDER BY i.created_at DESC LIMIT 6")->fetchAll();
$claimsExist  = $pdo->query("SHOW TABLES LIKE 'claims'")->fetchColumn();
?>

<div class="hero">
    <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">
        <span style="font-size:.82rem;font-weight:600;opacity:.65;letter-spacing:.6px;text-transform:uppercase;">Copenhagen Central Mall</span>
    </div>
    <h1>Lost something?<br>Found something?</h1>
    <p>Report lost or found items anywhere in the mall. Our smart matching system will connect you with the right person through our customer service team.</p>
    <div class="hero-btns">
        <a href="report_lost.php" class="btn btn-primary">Report Lost Item</a>
        <a href="report_found.php" class="btn btn-secondary">Report Found Item</a>
        <a href="map.php" class="btn btn-secondary">View Map</a>
    </div>

    <!-- Search bar -->
    <div style="margin-top:1.75rem;">
        <form action="search.php" method="GET">
            <div style="display:flex;gap:.5rem;max-width:540px;">
                <input type="text" name="keyword" placeholder="Search for a lost or found item..."
                    style="flex:1;padding:.7rem 1.1rem;border-radius:8px;border:none;font-family:'DM Sans',sans-serif;font-size:.9rem;color:#0f1923;outline:none;box-shadow:0 2px 12px rgba(0,0,0,.18);">
                <button type="submit"
                    style="padding:.7rem 1.3rem;background:#c8922a;color:#fff;border:none;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.875rem;font-weight:600;cursor:pointer;white-space:nowrap;transition:background .15s;"
                    onmouseover="this.style.background='#b07820'"
                    onmouseout="this.style.background='#c8922a'">Search</button>
            </div>
        </form>
    </div>

    <!-- Quick category pills -->
    <div style="margin-top:1rem;">
        <p style="font-size:.72rem;opacity:.5;margin-bottom:.55rem;font-weight:600;letter-spacing:.6px;text-transform:uppercase;">Quick Search</p>
        <div style="display:flex;gap:.45rem;flex-wrap:wrap;">
            <?php foreach ([
                'Keys','Wallet','Phone','Bag',
                'ID Card','Laptop','Watch','Glasses',
                'Jewellery','Clothing'
            ] as $label): ?>
            <a href="search.php?keyword=<?php echo urlencode($label); ?>"
               style="display:inline-flex;align-items:center;gap:.35rem;background:rgba(255,255,255,.11);color:#fff;border:1px solid rgba(255,255,255,.2);padding:.3rem .88rem;border-radius:20px;font-size:.8rem;font-weight:500;text-decoration:none;transition:background .15s,border-color .15s;"
               onmouseover="this.style.background='rgba(255,255,255,.22)';this.style.borderColor='rgba(255,255,255,.42)'"
               onmouseout="this.style.background='rgba(255,255,255,.11)';this.style.borderColor='rgba(255,255,255,.2)'">
                <span><?php echo $label; ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Customer service info banner -->
<div style="background:var(--white);border:1px solid var(--border);border-radius:var(--r);padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;box-shadow:var(--shadow-xs);">
    <div>
        <div style="font-size:.85rem;font-weight:600;color:var(--ink);">Physical items are kept at Customer Service</div>
        <div style="font-size:.78rem;color:var(--muted);margin-top:.1rem;">
            Found items should be handed to the <strong>Customer Service Desk — Ground Floor, Main Entrance</strong>.
            Once your claim is approved, visit the desk with a valid ID to collect your item.
        </div>
    </div>
</div>

<div class="stats-bar">
    <div class="stat-card"><div class="num"><?php echo $totalLost; ?></div><div class="label">Lost Items</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalFound; ?></div><div class="label">Found Items</div></div>
    <div class="stat-card"><div class="num"><?php echo $totalMatched; ?></div><div class="label">Matched</div></div>
</div>

<?php if (isset($_SESSION['user_id']) && $claimsExist): ?>
<?php
// Only fetch FOUND items that can be claimed
$claimable = $pdo->prepare("
    SELECT i.*, u.name AS reporter FROM items i
    LEFT JOIN users u ON i.user_id=u.id
    WHERE i.status='open'
    AND i.type='found'
    AND i.user_id!=?
    AND i.id NOT IN (SELECT item_id FROM claims WHERE claimant_id=? AND status='pending')
    ORDER BY i.created_at DESC LIMIT 4
");
$claimable->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$claimableItems = $claimable->fetchAll();

$myClaims = $pdo->prepare("
    SELECT c.*, i.title AS item_title, i.type AS item_type, i.category, i.location
    FROM claims c JOIN items i ON c.item_id=i.id
    WHERE c.claimant_id=? ORDER BY c.created_at DESC LIMIT 5
");
$myClaims->execute([$_SESSION['user_id']]);
$myClaimsList = $myClaims->fetchAll();
?>

<?php if (!empty($claimableItems)): ?>
<div class="section-header">
    <h2>Found Items You Can Claim</h2>
    <a href="search.php?type=found" class="btn btn-ghost btn-sm">View all found</a>
</div>
<div class="cards-grid">
    <?php foreach ($claimableItems as $item): ?>
    <div class="card">
        <div class="card-img">
            <?php if ($item['image'] && file_exists(__DIR__ . '/uploads/' . $item['image'])): ?>
                <img src="/lf/uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="">
            <?php else: ?>
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#6b7c8d;font-size:.8rem;">No photo</div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:.4rem;margin-bottom:.5rem;">
                <span class="badge badge-found">found</span>
                <span class="badge badge-<?php echo $item['status']; ?>"><?php echo $item['status']; ?></span>
            </div>
            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
            <div class="card-meta" style="margin:.3rem 0 .5rem;">
                <span><?php echo htmlspecialchars($item['category'] ?? ''); ?></span>
                <span>&middot;</span>
                <span><?php echo htmlspecialchars($item['location'] ?? 'Unknown'); ?></span>
            </div>
            <p><?php echo htmlspecialchars(mb_strimwidth($item['description'] ?? '', 0, 80, '...')); ?></p>
            <div style="display:flex;gap:.5rem;margin-top:.5rem;">
                <a href="item_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-ghost btn-sm">Details</a>
                <a href="claim.php?item_id=<?php echo $item['id']; ?>" class="btn btn-outline btn-sm">Claim</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($myClaimsList)): ?>
<div class="section-header" style="margin-top:1.5rem;">
    <h2>My Claims</h2>
    <a href="my_claims.php" class="btn btn-ghost btn-sm">View all</a>
</div>
<div class="table-wrap" style="margin-bottom:2rem;">
    <table>
        <thead>
            <tr><th>Item</th><th>Type</th><th>Location</th><th>Submitted</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php foreach ($myClaimsList as $c): ?>
            <tr>
                <td><?php echo htmlspecialchars(mb_strimwidth($c['item_title'], 0, 30, '...')); ?></td>
                <td><span class="badge badge-<?php echo $c['item_type']; ?>"><?php echo $c['item_type']; ?></span></td>
                <td><?php echo htmlspecialchars($c['location'] ?? '—'); ?></td>
                <td><?php echo date('d M Y', strtotime($c['created_at'])); ?></td>
                <td>
                    <span class="badge badge-<?php echo $c['status']; ?>"><?php echo $c['status']; ?></span>
                    <?php if ($c['status'] === 'approved'): ?>
                        <span style="font-size:.74rem;color:var(--found);margin-left:.3rem;">Approved! Visit Customer Service with your ID.</span>
                    <?php elseif ($c['status'] === 'rejected'): ?>
                        <span style="font-size:.74rem;color:var(--lost);margin-left:.3rem;">Rejected</span>
                    <?php else: ?>
                        <span style="font-size:.74rem;color:var(--muted);margin-left:.3rem;">Awaiting review</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php endif; ?>

<div class="section-header">
    <h2>Recent Reports</h2>
    <a href="search.php" class="btn btn-ghost btn-sm">View all</a>
</div>

<?php if (empty($recent)): ?>
<div class="empty-state">
    <div class="icon">&#128269;</div>
    <h3>No items reported yet</h3>/
    <p>Be the first to submit a report.</p>
</div>
<?php else: ?>
<div class="cards-grid">
    <?php foreach ($recent as $item): ?>
    <div class="card">
        <div class="card-img">
            <?php if ($item['image'] && file_exists(__DIR__ . '/uploads/' . $item['image'])): ?>
                <img src="/lf/uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="">
            <?php else: ?>
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#6b7c8d;font-size:.8rem;">No photo</div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:.4rem;margin-bottom:.5rem;">
                <span class="badge badge-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span>
                <span class="badge badge-<?php echo $item['status']; ?>"><?php echo $item['status']; ?></span>
            </div>
            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
            <div class="card-meta" style="margin:.3rem 0 .5rem;">
                <span><?php echo htmlspecialchars($item['category'] ?? 'N/A'); ?></span>
                <span>&middot;</span>
                <span><?php echo htmlspecialchars($item['location'] ?? 'Unknown'); ?></span>
            </div>
            <p><?php echo htmlspecialchars(mb_strimwidth($item['description'] ?? '', 0, 88, '...')); ?></p>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.5rem;flex-wrap:wrap;gap:.4rem;">
                <div class="card-meta">
                    <span><?php echo htmlspecialchars($item['reporter'] ?? 'Anonymous'); ?></span>
                    <span>&middot;</span>
                    <span><?php echo date('d M Y', strtotime($item['created_at'])); ?></span>
                </div>
                <a href="item_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-ghost btn-sm">View</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>