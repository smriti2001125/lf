<?php
$pageTitle = 'Search Items';
require_once 'includes/header.php';

$keyword  = trim($_GET['keyword'] ?? '');
$type     = $_GET['type'] ?? '';
$category = $_GET['category'] ?? '';
$location = trim($_GET['location'] ?? '');

$sql = "SELECT i.*, u.name AS reporter FROM items i LEFT JOIN users u ON i.user_id=u.id WHERE 1=1";
$params = [];

if ($keyword)  { $sql .= " AND (i.title LIKE ? OR i.description LIKE ?)"; $params[] = "%$keyword%"; $params[] = "%$keyword%"; }
if ($type)     { $sql .= " AND i.type = ?"; $params[] = $type; }
if ($category) { $sql .= " AND i.category = ?"; $params[] = $category; }
if ($location) { $sql .= " AND i.location LIKE ?"; $params[] = "%$location%"; }
$sql .= " ORDER BY i.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$cats = ['Wallet/Purse','Phone','Keys','Bag/Backpack','ID/Documents','Jewellery','Electronics','Clothing','Books/Notes','Other'];
?>

<div class="page-header">
    <h1>Search Items</h1>
    <p>Browse all lost and found reports.</p>
</div>

<div class="form-card" style="max-width:100%;margin-bottom:1.75rem;">
    <form method="GET">
        <div class="form-row">
            <div class="form-group">
                <label>Keyword</label>
                <input type="text" name="keyword" placeholder="e.g. wallet, phone, keys..." value="<?php echo htmlspecialchars($keyword); ?>">
            </div>
            <div class="form-group">
                <label>Location</label>
                <input type="text" name="location" placeholder="e.g. Food Court, Sports Zone..." value="<?php echo htmlspecialchars($location); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Type</label>
                <select name="type">
                    <option value="">All types</option>
                    <option value="lost"  <?php if($type==='lost')  echo 'selected'; ?>>Lost</option>
                    <option value="found" <?php if($type==='found') echo 'selected'; ?>>Found</option>
                </select>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category">
                    <option value="">All categories</option>
                    <?php foreach ($cats as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php if($category===$cat) echo 'selected'; ?>><?php echo $cat; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div style="display:flex;gap:.75rem;">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="search.php" class="btn btn-ghost">Clear</a>
        </div>
    </form>
</div>

<div class="section-header">
    <h2><?php echo count($items); ?> result<?php echo count($items)!==1?'s':''; ?></h2>
    <a href="map.php" class="btn btn-ghost btn-sm">View on map</a>
</div>

<?php if (empty($items)): ?>
<div class="empty-state">
    <div class="icon">&#128270;</div>
    <h3>No items found</h3>
    <p>Try different search terms or clear the filters.</p>
</div>
<?php else: ?>
<div class="cards-grid">
    <?php foreach ($items as $item): ?>
    <div class="card">
        <div class="card-img">
            <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
                <img src="/lf/uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="">
            <?php else: ?>
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#6b7c8d;font-size:.8rem;">No photo</div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:.4rem;margin-bottom:.5rem;flex-wrap:wrap;">
                <span class="badge badge-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span>
                <span class="badge badge-<?php echo $item['status']; ?>"><?php echo $item['status']; ?></span>
                <?php if ($item['latitude']): ?>
                    <span style="font-size:.65rem;color:var(--found);font-weight:600;">Pinned</span>
                <?php endif; ?>
            </div>
            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
            <div class="card-meta" style="margin:.3rem 0 .5rem;">
                <span><?php echo htmlspecialchars($item['category']??'N/A'); ?></span>
                <span>&middot;</span>
                <span><?php echo htmlspecialchars($item['location']??'Unknown'); ?></span>
            </div>
            <p><?php echo htmlspecialchars(mb_strimwidth($item['description']??'',0,88,'...')); ?></p>
            <div style="display:flex;gap:.5rem;margin-top:.5rem;flex-wrap:wrap;">
                <a href="item_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-ghost btn-sm">View details</a>
                <?php if (
                    isset($_SESSION['user_id']) &&
                    $item['status'] === 'open' &&
                    $item['type'] === 'found' &&
                    $item['user_id'] != $_SESSION['user_id']
                ): ?>
                    <a href="claim.php?item_id=<?php echo $item['id']; ?>" class="btn btn-outline btn-sm">Claim</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>