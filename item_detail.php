<?php
$pageTitle = 'Item Detail';
require_once 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: search.php'); exit; }

$stmt = $pdo->prepare("SELECT i.*, u.name AS reporter FROM items i LEFT JOIN users u ON i.user_id=u.id WHERE i.id=?");
$stmt->execute([$id]); $item = $stmt->fetch();
if (!$item) { header('Location: search.php'); exit; }

// Mark as returned
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_returned'])) {
    if (isset($_SESSION['user_id']) && $item['user_id'] == $_SESSION['user_id']) {
        $pdo->prepare("UPDATE items SET status='closed', returned_at=NOW() WHERE id=?")->execute([$id]);
        header('Location: item_detail.php?id=' . $id . '&returned=1'); exit;
    }
}

// Share story
$storySubmitted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['share_story'])) {
    $story = trim($_POST['story'] ?? '');
    if ($story && isset($_SESSION['user_id'])) {
        $storiesExist = $pdo->query("SHOW TABLES LIKE 'stories'")->fetchColumn();
        if ($storiesExist) {
            $pdo->prepare("INSERT INTO stories (user_id, item_id, story) VALUES (?,?,?)")
                ->execute([$_SESSION['user_id'], $id, $story]);
        }
        $notifExist = $pdo->query("SHOW TABLES LIKE 'notifications'")->fetchColumn();
        if ($notifExist) {
            $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)")
                ->execute([$_SESSION['user_id'], 'You shared a story for "' . $item['title'] . '". Thank you!', 'item_detail.php?id=' . $id]);
        }
        $storySubmitted = true;
    }
}

$justReturned = isset($_GET['returned']);

// Fetch stories for this item
$storiesExist = $pdo->query("SHOW TABLES LIKE 'stories'")->fetchColumn();
$stories = [];
if ($storiesExist) {
    $ss = $pdo->prepare("SELECT s.*, u.name FROM stories s LEFT JOIN users u ON s.user_id=u.id WHERE s.item_id=? ORDER BY s.created_at DESC");
    $ss->execute([$id]); $stories = $ss->fetchAll();
}
?>

<?php if ($justReturned): ?>
<div class="celebration">
    <div style="font-size:2.5rem;"></div>
    <h2>Item Reunited!</h2>
    <p>This item has been marked as returned. Great job helping someone out!</p>
</div>

<div class="form-card" style="max-width:100%;margin-bottom:1.5rem;border-left:4px solid var(--found);">
    <?php if ($storySubmitted): ?>
        <div class="alert alert-success">Thank you for sharing your story!</div>
    <?php else: ?>
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:.3rem;">Want to share your story?</h3>
        <p style="font-size:.84rem;color:var(--muted);margin-bottom:1rem;">Tell us how the item was returned — it inspires others to use the system!</p>
        <form method="POST">
            <div class="form-group">
                <textarea name="story" rows="3" placeholder="e.g. I found my wallet exactly where the finder said it was. So grateful!"><?php echo htmlspecialchars($_POST['story'] ?? ''); ?></textarea>
            </div>
            <div style="display:flex;gap:.75rem;align-items:center;">
                <button type="submit" name="share_story" class="btn btn-success">Share my story</button>
                <a href="index.php" class="btn btn-ghost">Skip</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<div style="max-width:820px;margin:0 auto;">
    <div style="margin-bottom:1rem;">
        <a href="javascript:history.back()" style="color:var(--muted);font-size:.85rem;text-decoration:none;">&#8592; Back</a>
    </div>

    <div class="form-card" style="max-width:100%;padding:0;overflow:hidden;">

        <!-- ITEM IMAGE -->
        <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
        <div style="width:100%;background:#f4f6f8;display:flex;align-items:center;justify-content:center;padding:1.25rem;">
            <img src="/lf/uploads/<?php echo htmlspecialchars($item['image']); ?>"
                 alt="Item photo"
                 style="max-width:100%;max-height:180px;object-fit:contain;display:block;border-radius:6px;">
        </div>
        <?php else: ?>
        <div style="width:100%;height:80px;background:#f4f6f8;display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:.83rem;">
            No photo provided
        </div>
        <?php endif; ?>

        <div style="padding:2rem;">
            <div style="display:flex;gap:.5rem;margin-bottom:.75rem;flex-wrap:wrap;">
                <span class="badge badge-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span>
                <span class="badge badge-<?php echo $item['status']; ?>"><?php echo $item['status']; ?></span>
            </div>

            <h1 style="font-size:1.4rem;font-weight:700;color:var(--ink);margin-bottom:1.25rem;letter-spacing:-.3px;">
                <?php echo htmlspecialchars($item['title']); ?>
            </h1>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
                <?php foreach ([
                    ['Category',    $item['category']    ?? 'N/A'],
                    ['Location',    $item['location']    ?? 'Unknown'],
                    ['Date',        date('d M Y', strtotime($item['date_occurred'] ?? $item['created_at']))],
                    ['Reported by', $item['reporter']    ?? 'Anonymous'],
                ] as [$l, $v]): ?>
                <div>
                    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:.2rem;"><?php echo $l; ?></div>
                    <div style="font-size:.9rem;color:var(--ink);"><?php echo htmlspecialchars($v); ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-bottom:1.5rem;">
                <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:.5rem;">Description</div>
                <p style="font-size:.9rem;line-height:1.7;color:var(--ink);">
                    <?php echo nl2br(htmlspecialchars($item['description'] ?? 'No description provided.')); ?>
                </p>
            </div>

            <?php if ($item['latitude'] && $item['longitude']): ?>
            <div style="margin-bottom:1.5rem;">
                <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:.6rem;">Location on Map</div>
                <div id="detailMap" style="height:240px;border-radius:var(--r);border:1px solid var(--border);"></div>
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
                <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                <script>
                document.addEventListener('DOMContentLoaded', function () {
                    var map = L.map('detailMap', { scrollWheelZoom: false })
                                .setView([<?php echo $item['latitude']; ?>, <?php echo $item['longitude']; ?>], 16);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
                    L.marker([<?php echo $item['latitude']; ?>, <?php echo $item['longitude']; ?>])
                     .addTo(map)
                     .bindPopup('<strong><?php echo addslashes(htmlspecialchars($item['title'])); ?></strong><br><?php echo addslashes(htmlspecialchars($item['location'] ?? '')); ?>')
                     .openPopup();
                });
                </script>
            </div>
            <?php endif; ?>

            <div style="display:flex;gap:.75rem;flex-wrap:wrap;padding-top:1.25rem;border-top:1px solid var(--border);">

                <?php if ($item['status'] === 'open' && $item['type'] === 'found'): ?>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="login.php" class="btn btn-primary">Login to claim</a>
                    <?php elseif ($item['user_id'] != $_SESSION['user_id']): ?>
                        <a href="claim.php?item_id=<?php echo $item['id']; ?>" class="btn btn-primary">This might be mine</a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($item['status'] === 'open' && $item['user_id'] == ($_SESSION['user_id'] ?? -1)): ?>
                    <form method="POST" style="margin:0;">
                        <button type="submit" name="mark_returned" class="btn btn-success">Mark as Returned</button>
                    </form>
                <?php endif; ?>

                <?php if ($item['status'] === 'closed' && !empty($item['returned_at'])): ?>
                <div style="display:flex;align-items:center;gap:.5rem;color:var(--found);font-size:.875rem;font-weight:600;">
                    &#10003; Returned on <?php echo date('d M Y', strtotime($item['returned_at'])); ?>
                </div>
                <?php endif; ?>

                <a href="search.php" class="btn btn-ghost">Back to search</a>
            </div>
        </div>
    </div>

    <!-- Stories -->
    <?php if (!empty($stories)): ?>
    <div style="margin-top:2rem;">
        <div class="section-header"><h2>Stories from this item</h2></div>
        <?php foreach ($stories as $st): ?>
        <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--r);padding:1.1rem 1.25rem;margin-bottom:1rem;box-shadow:var(--shadow-xs);">
            <div style="font-size:.82rem;color:var(--muted);margin-bottom:.5rem;">
                <strong><?php echo htmlspecialchars($st['name'] ?? 'Anonymous'); ?></strong>
                &middot; <?php echo date('d M Y', strtotime($st['created_at'])); ?>
            </div>
            <p style="font-size:.9rem;line-height:1.65;"><?php echo nl2br(htmlspecialchars($st['story'])); ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>