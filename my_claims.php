<?php
$pageTitle = 'My Claims';
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); exit;
}

// Mark notification as read if coming from one
if (isset($_GET['notif_id'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")
        ->execute([(int)$_GET['notif_id'], $_SESSION['user_id']]);
}

$claims = $pdo->prepare("
    SELECT c.*, i.title AS item_title, i.type AS item_type,
           i.category, i.location, i.status AS item_status,
           i.id AS item_id
    FROM claims c
    JOIN items i ON c.item_id = i.id
    WHERE c.claimant_id = ?
    ORDER BY c.created_at DESC
");
$claims->execute([$_SESSION['user_id']]);
$allClaims = $claims->fetchAll();
?>

<div class="page-header">
    <h1>My Claims</h1>
    <p>Track the status of all your submitted claims.</p>
</div>

<?php if (empty($allClaims)): ?>
<div class="empty-state">
    <div class="icon">📋</div>
    <h3>No claims submitted yet</h3>
    <p>Find an item on the <a href="search.php" style="color:var(--accent);">search page</a> and click "This might be mine" to submit a claim.</p>
</div>
<?php else: ?>

<?php foreach ($allClaims as $claim): ?>
<div class="claim-card" style="margin-bottom:1.5rem;">
    <div class="claim-card-header">
        <div>
            <h3><?php echo htmlspecialchars($claim['item_title']); ?></h3>
            <div class="card-meta" style="margin-top:.3rem;font-family:sans-serif;">
                <span class="badge badge-<?php echo $claim['item_type']; ?>"><?php echo $claim['item_type']; ?></span>
                <span><?php echo htmlspecialchars($claim['category'] ?? ''); ?></span>
                <span>&middot;</span>
                <span><?php echo htmlspecialchars($claim['location'] ?? ''); ?></span>
                <span>&middot;</span>
                <span>Submitted <?php echo date('d M Y', strtotime($claim['created_at'])); ?></span>
            </div>
        </div>
        <span class="badge badge-<?php echo $claim['status']; ?>" style="font-size:.75rem;padding:.25rem .75rem;">
            <?php echo strtoupper($claim['status']); ?>
        </span>
    </div>

    <div class="claim-card-body">

        <?php if ($claim['status'] === 'approved'): ?>
        <!-- APPROVED -->
        <div style="background:#f0faf4;border:1px solid #a9d9bb;border-left:4px solid var(--found);border-radius:var(--r-sm);padding:1.1rem 1.25rem;margin-bottom:1.1rem;">
            <div style="font-size:1rem;font-weight:700;color:var(--found);font-family:'Georgia',serif;margin-bottom:.4rem;">
                ✓ Your claim has been approved
            </div>
            <p style="font-size:.875rem;color:#1a5c38;line-height:1.6;font-family:sans-serif;">
                Your ownership has been verified. Please follow the steps below to collect your item.
            </p>
        </div>

        <?php if ($claim['admin_note']): ?>
        <div style="margin-bottom:1rem;">
            <div class="section-label">Note from Customer Service</div>
            <div style="font-size:.875rem;color:var(--ink);line-height:1.65;font-family:sans-serif;background:var(--surface);padding:.85rem 1rem;border-radius:var(--r-sm);border:1px solid var(--border);">
                <?php echo nl2br(htmlspecialchars($claim['admin_note'])); ?>
            </div>
        </div>
        <?php endif; ?>

        <div style="margin-bottom:1rem;">
            <div class="section-label">How to collect your item</div>
            <div style="display:flex;flex-direction:column;gap:.65rem;font-family:sans-serif;">
                <div style="display:flex;gap:.75rem;align-items:flex-start;">
                    <div style="background:var(--accent);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;margin-top:.1rem;">1</div>
                    <div style="font-size:.875rem;color:var(--ink);line-height:1.55;">
                        <strong>Visit the Customer Service Desk</strong><br>
                        <span style="color:var(--muted);">Ground Floor, Main Entrance — Copenhagen Central Mall</span>
                    </div>
                </div>
                <div style="display:flex;gap:.75rem;align-items:flex-start;">
                    <div style="background:var(--accent);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;margin-top:.1rem;">2</div>
                    <div style="font-size:.875rem;color:var(--ink);line-height:1.55;">
                        <strong>Bring a valid photo ID</strong><br>
                        <span style="color:var(--muted);">Passport, driving licence, or any government-issued ID</span>
                    </div>
                </div>
                <div style="display:flex;gap:.75rem;align-items:flex-start;">
                    <div style="background:var(--accent);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;margin-top:.1rem;">3</div>
                    <div style="font-size:.875rem;color:var(--ink);line-height:1.55;">
                        <strong>Tell the staff your name and the item</strong><br>
                        <span style="color:var(--muted);">They will verify your claim in the system and hand over your item</span>
                    </div>
                </div>
                <div style="display:flex;gap:.75rem;align-items:flex-start;">
                    <div style="background:var(--accent);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;margin-top:.1rem;">4</div>
                    <div style="font-size:.875rem;color:var(--ink);line-height:1.55;">
                        <strong>Opening hours</strong><br>
                        <span style="color:var(--muted);">Monday – Saturday: 10:00 – 20:00 &nbsp;|&nbsp; Sunday: 11:00 – 18:00</span>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
            <a href="item_detail.php?id=<?php echo $claim['item_id']; ?>" class="btn btn-primary btn-sm">View Item</a>
            <a href="search.php" class="btn btn-ghost btn-sm">Back to Search</a>
        </div>

        <?php elseif ($claim['status'] === 'rejected'): ?>
        <!-- REJECTED -->
        <div style="background:#fdf2f2;border:1px solid #f5c6c6;border-left:4px solid var(--lost);border-radius:var(--r-sm);padding:1.1rem 1.25rem;margin-bottom:1.1rem;">
            <div style="font-size:1rem;font-weight:700;color:var(--lost);font-family:'Georgia',serif;margin-bottom:.4rem;">
                ✗ Your claim was not approved
            </div>
            <p style="font-size:.875rem;color:#922b21;line-height:1.6;font-family:sans-serif;">
                Unfortunately your claim did not match the item details closely enough. You can try again with more accurate information.
            </p>
        </div>

        <?php if ($claim['admin_note']): ?>
        <div style="margin-bottom:1rem;">
            <div class="section-label">Reason from Customer Service</div>
            <div style="font-size:.875rem;color:var(--ink);line-height:1.65;font-family:sans-serif;background:var(--surface);padding:.85rem 1rem;border-radius:var(--r-sm);border:1px solid var(--border);">
                <?php echo nl2br(htmlspecialchars($claim['admin_note'])); ?>
            </div>
        </div>
        <?php endif; ?>

        <div style="margin-bottom:1rem;">
            <div class="section-label">What you can do next</div>
            <div style="display:flex;flex-direction:column;gap:.65rem;font-family:sans-serif;">
                <div style="display:flex;gap:.75rem;align-items:flex-start;">
                    <div style="background:var(--lost);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;margin-top:.1rem;">1</div>
                    <div style="font-size:.875rem;color:var(--ink);line-height:1.55;">
                        <strong>Review your answers</strong><br>
                        <span style="color:var(--muted);">Make sure your description of the colour, brand, marks, and location was as specific as possible</span>
                    </div>
                </div>
                <div style="display:flex;gap:.75rem;align-items:flex-start;">
                    <div style="background:var(--lost);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;margin-top:.1rem;">2</div>
                    <div style="font-size:.875rem;color:var(--ink);line-height:1.55;">
                        <strong>Submit a new claim</strong><br>
                        <span style="color:var(--muted);">You can submit another claim on the same item with more accurate information</span>
                    </div>
                </div>
                <div style="display:flex;gap:.75rem;align-items:flex-start;">
                    <div style="background:var(--lost);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;margin-top:.1rem;">3</div>
                    <div style="font-size:.875rem;color:var(--ink);line-height:1.55;">
                        <strong>Visit Customer Service in person</strong><br>
                        <span style="color:var(--muted);">Bring your ID and any proof of ownership — Ground Floor, Main Entrance</span>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
            <?php if ($claim['item_status'] === 'open'): ?>
            <a href="claim.php?item_id=<?php echo $claim['item_id']; ?>" class="btn btn-primary btn-sm">Try Again</a>
            <?php endif; ?>
            <a href="item_detail.php?id=<?php echo $claim['item_id']; ?>" class="btn btn-ghost btn-sm">View Item</a>
        </div>

        <?php else: ?>
        <!-- PENDING -->
        <div style="background:#fefae8;border:1px solid #f0d890;border-left:4px solid var(--warn);border-radius:var(--r-sm);padding:1.1rem 1.25rem;margin-bottom:1rem;">
            <div style="font-size:1rem;font-weight:700;color:var(--warn);font-family:'Georgia',serif;margin-bottom:.4rem;">
                ⏳ Your claim is being reviewed
            </div>
            <p style="font-size:.875rem;color:#7a5500;line-height:1.6;font-family:sans-serif;">
                The Customer Service team will review your answers and get back to you. You will receive a notification once a decision has been made.
            </p>
        </div>
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
            <a href="item_detail.php?id=<?php echo $claim['item_id']; ?>" class="btn btn-ghost btn-sm">View Item</a>
        </div>
        <?php endif; ?>

    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>