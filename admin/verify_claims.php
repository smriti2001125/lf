<?php
$pageTitle = 'Verify Claims';
require_once '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../login.php'); exit; }

$claimsExist = $pdo->query("SHOW TABLES LIKE 'claims'")->fetchColumn();
if (!$claimsExist): ?>
<div class="page-header"><h1>Verify Claims</h1></div>
<div class="alert alert-warning"><strong>Claims table does not exist.</strong> Run <code>database_setup.sql</code> in phpMyAdmin first.</div>
<?php require_once '../includes/footer.php'; exit; endif;

$rejectError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_id'], $_POST['action'])) {
    $claimId = (int)$_POST['claim_id'];
    $action  = $_POST['action'];

    if (in_array($action, ['approved', 'rejected'])) {
        $note = trim($_POST['admin_note'] ?? '');

        if ($action === 'rejected' && strlen($note) < 10) {
            $rejectError = 'Please write a rejection reason (minimum 10 characters) so the user knows what to correct.';
        } else {
            $pdo->prepare("UPDATE claims SET status=?, admin_note=?, reviewed_at=NOW() WHERE id=?")
                ->execute([$action, $note, $claimId]);

            $info = $pdo->prepare("SELECT c.claimant_id, i.title, i.id AS item_id FROM claims c JOIN items i ON c.item_id=i.id WHERE c.id=?");
            $info->execute([$claimId]); $info = $info->fetch();
            $notifExist = $pdo->query("SHOW TABLES LIKE 'notifications'")->fetchColumn();

            if ($action === 'approved' && $info) {
                $pdo->prepare("UPDATE items SET status='closed' WHERE id=?")->execute([$info['item_id']]);
                $pdo->prepare("UPDATE claims SET status='rejected', admin_note='Another claim was approved.' WHERE item_id=? AND id!=? AND status='pending'")
                    ->execute([$info['item_id'], $claimId]);
                if ($notifExist) {
                    $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)")
                        ->execute([$info['claimant_id'],
                            'Your claim for "' . $info['title'] . '" was approved! Visit Customer Service to collect your item.',
                            'my_claims.php']);
                    $others = $pdo->prepare("SELECT DISTINCT claimant_id FROM claims WHERE item_id=? AND id!=? AND status='rejected'");
                    $others->execute([$info['item_id'], $claimId]);
                    foreach ($others->fetchAll() as $o) {
                        $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)")
                            ->execute([$o['claimant_id'],
                                'Your claim for "' . $info['title'] . '" was not approved. See your claims for details.',
                                'my_claims.php']);
                    }
                }
            } elseif ($action === 'rejected' && $info && $notifExist) {
                $msg = 'Your claim for "' . $info['title'] . '" was rejected.' . ($note ? ' Reason: ' . $note : ' See your claims for details.');
                $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)")
                    ->execute([$info['claimant_id'], $msg, 'my_claims.php']);
            }
            header('Location: verify_claims.php?msg=' . $action . '&status=' . ($_GET['status'] ?? 'pending')); exit;
        }
    }
}

$filterStatus = $_GET['status'] ?? 'pending';
$msg = $_GET['msg'] ?? '';

$claims = $pdo->prepare("
    SELECT c.*,
           i.title AS item_title, i.type AS item_type, i.category,
           i.hidden_color, i.hidden_brand, i.hidden_marks, i.hidden_location,
           i.hidden_contents, i.hidden_serial, i.hidden_purchase,
           u.name AS claimant_name, u.email AS claimant_email
    FROM claims c
    JOIN items i ON c.item_id=i.id
    JOIN users u ON c.claimant_id=u.id
    WHERE c.status=?
    ORDER BY c.created_at DESC
");
$claims->execute([$filterStatus]);
$claims = $claims->fetchAll();

$counts = [];
foreach (['pending','approved','rejected'] as $s) {
    $q = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE status=?");
    $q->execute([$s]); $counts[$s] = (int)$q->fetchColumn();
}

function calcConf($fields) {
    $score = 0; $max = 0;
    foreach ($fields as [$h, $a]) {
        if (!trim((string)$h) || !trim((string)$a)) continue;
        $max += 25;
        similar_text(strtolower(trim($h)), strtolower(trim($a)), $p);
        if ($p >= 80)     $score += 25;
        elseif ($p >= 60) $score += 18;
        elseif ($p >= 35) $score += 10;
    }
    return $max > 0 ? (int)(($score / $max) * 100) : 0;
}

function mTag($h, $a) {
    if (!trim((string)$h) || !trim((string)$a))
        return '<span style="color:var(--muted);font-size:.7rem;">—</span>';
    similar_text(strtolower(trim($h)), strtolower(trim($a)), $p);
    if ($p >= 60) return '<span style="color:var(--found);font-size:.7rem;font-weight:700;">✓ Match</span>';
    if ($p >= 35) return '<span style="color:var(--warn);font-size:.7rem;font-weight:700;">~ Partial</span>';
    return '<span style="color:var(--lost);font-size:.7rem;font-weight:700;">✗ No match</span>';
}
?>

<div class="page-header">
    <h1>Verify Claims</h1>
    <p>Compare claimant answers against the reporter's private hidden details.</p>
</div>

<?php if ($msg==='approved'): ?><div class="alert alert-success">Claim approved. Item closed. User notified with collection instructions.</div><?php endif; ?>
<?php if ($msg==='rejected'): ?><div class="alert alert-error">Claim rejected. User notified with reason and next steps.</div><?php endif; ?>
<?php if ($rejectError): ?><div class="alert alert-error"><?php echo $rejectError; ?></div><?php endif; ?>

<div class="tabs">
    <?php foreach (['pending','approved','rejected'] as $s): ?>
    <a href="verify_claims.php?status=<?php echo $s; ?>" class="tab <?php echo $filterStatus===$s?'active':''; ?>">
        <?php echo ucfirst($s); ?> (<?php echo $counts[$s]; ?>)
    </a>
    <?php endforeach; ?>
</div>

<?php if (empty($claims)): ?>
<div class="empty-state"><div class="icon">📋</div><h3>No <?php echo $filterStatus; ?> claims</h3><p>Nothing to review here.</p></div>
<?php endif; ?>

<?php foreach ($claims as $claim):
    $conf = calcConf([
        [$claim['hidden_color'],           $claim['ans_color']],
        [$claim['hidden_brand'],           $claim['ans_brand']],
        [$claim['hidden_marks'],           $claim['ans_marks']],
        [$claim['hidden_location'],        $claim['ans_location']],
        [$claim['hidden_contents'] ?? '',  $claim['ans_contents'] ?? ''],
        [$claim['hidden_serial']   ?? '',  $claim['ans_serial']   ?? ''],
        [$claim['hidden_purchase'] ?? '',  $claim['ans_purchase'] ?? ''],
    ]);
    $cc = $conf >= 70 ? 'conf-high' : ($conf >= 40 ? 'conf-mid' : 'conf-low');

    $tcq = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE claimant_id=?");
    $tcq->execute([$claim['claimant_id']]); $userTotal = (int)$tcq->fetchColumn();

    $aq = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE item_id=? AND claimant_id=?");
    $aq->execute([$claim['item_id'], $claim['claimant_id']]); $attemptNum = (int)$aq->fetchColumn();
?>
<div class="claim-card">
    <div class="claim-card-header">
        <div>
            <h3><?php echo htmlspecialchars($claim['item_title']); ?></h3>
            <div class="card-meta" style="margin-top:.25rem;font-family:sans-serif;">
                <span class="badge badge-<?php echo $claim['item_type']; ?>"><?php echo $claim['item_type']; ?></span>
                <span>Claimed by <strong><?php echo htmlspecialchars($claim['claimant_name']); ?></strong>
                (<?php echo htmlspecialchars($claim['claimant_email']); ?>)</span>
                <span>&middot; <?php echo date('d M Y, H:i', strtotime($claim['created_at'])); ?></span>
                <?php if ($attemptNum > 1): ?>
                <span style="color:var(--warn);font-weight:700;font-size:.75rem;">Attempt #<?php echo $attemptNum; ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div style="text-align:right;">
            <span class="badge badge-<?php echo $claim['status']; ?>"><?php echo $claim['status']; ?></span>
            <?php if ($filterStatus==='pending'): ?>
            <div style="margin-top:.4rem;font-size:.74rem;color:var(--muted);font-family:sans-serif;">
                Confidence: <strong style="color:<?php echo $conf>=70?'var(--found)':($conf>=40?'var(--warn)':'var(--lost)'); ?>"><?php echo $conf; ?>%</strong>
            </div>
            <div class="confidence-bar" style="width:110px;margin-left:auto;margin-top:.3rem;">
                <div class="confidence-fill <?php echo $cc; ?>" data-width="<?php echo $conf; ?>"></div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="claim-card-body">

        <?php if ($conf < 30 && $filterStatus === 'pending'): ?>
        <div class="alert alert-error" style="font-size:.82rem;margin-bottom:1rem;">
            ⚠️ <strong>Very low confidence (<?php echo $conf; ?>%).</strong> Consider rejecting unless strong proof has been uploaded.
        </div>
        <?php endif; ?>

        <?php if ($userTotal > 3): ?>
        <div class="alert alert-warning" style="font-size:.82rem;margin-bottom:1rem;">
            🚩 <strong>Flagged:</strong> This user has submitted <?php echo $userTotal; ?> total claims across all items — review carefully.
        </div>
        <?php endif; ?>

        <div class="compare-grid">
            <div class="compare-col">
                <h4>Reporter's hidden details</h4>
                <?php foreach ([
                    ['Exact colour',    $claim['hidden_color']],
                    ['Brand / model',   $claim['hidden_brand']],
                    ['Unique marks',    $claim['hidden_marks']],
                    ['Exact location',  $claim['hidden_location']],
                    ['Contents',        $claim['hidden_contents'] ?? ''],
                    ['Serial / IMEI',   $claim['hidden_serial']   ?? ''],
                    ['Where purchased', $claim['hidden_purchase'] ?? ''],
                ] as [$l,$v]): ?>
                <div class="compare-row">
                    <div class="clabel"><?php echo $l; ?></div>
                    <div class="cvalue"><?php echo $v ? htmlspecialchars($v) : '<em style="color:var(--muted)">Not provided</em>'; ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="compare-col">
                <h4>Claimant's answers</h4>
                <?php foreach ([
                    ['Exact colour',    $claim['hidden_color'],           $claim['ans_color']],
                    ['Brand / model',   $claim['hidden_brand'],           $claim['ans_brand']],
                    ['Unique marks',    $claim['hidden_marks'],           $claim['ans_marks']],
                    ['Exact location',  $claim['hidden_location'],        $claim['ans_location']],
                    ['Contents',        $claim['hidden_contents'] ?? '',  $claim['ans_contents'] ?? ''],
                    ['Serial / IMEI',   $claim['hidden_serial']   ?? '',  $claim['ans_serial']   ?? ''],
                    ['Where purchased', $claim['hidden_purchase'] ?? '',  $claim['ans_purchase'] ?? ''],
                ] as [$l,$h,$a]): ?>
                <div class="compare-row">
                    <div class="clabel"><?php echo $l; ?> &nbsp;<?php echo mTag($h,$a); ?></div>
                    <div class="cvalue"><?php echo $a ? htmlspecialchars($a) : '<em style="color:var(--muted)">Not answered</em>'; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($claim['ans_extra'])): ?>
        <div style="margin-bottom:1rem;">
            <div class="clabel" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:.35rem;">Additional Answer</div>
            <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--r-sm);padding:.72rem 1rem;font-size:.875rem;line-height:1.6;font-family:sans-serif;">
                <?php echo htmlspecialchars($claim['ans_extra']); ?>
            </div>
        </div>
        <?php endif; ?>

        <div style="margin-bottom:1rem;">
            <div class="clabel" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:.35rem;">Ownership Statement</div>
            <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--r-sm);padding:.72rem 1rem;font-size:.875rem;line-height:1.6;font-family:sans-serif;">
                <?php echo nl2br(htmlspecialchars($claim['statement'] ?? 'None provided')); ?>
            </div>
        </div>

        <?php if ($claim['proof_file']): ?>
        <div style="margin-bottom:1rem;">
            <div class="clabel" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:.35rem;">Proof Uploaded</div>
            <?php if (strtolower(pathinfo($claim['proof_file'],PATHINFO_EXTENSION))==='pdf'): ?>
                <a href="/lf/claim_proofs/<?php echo htmlspecialchars($claim['proof_file']); ?>" target="_blank" class="btn btn-ghost btn-sm">View PDF</a>
            <?php else: ?>
                <img src="/lf/claim_proofs/<?php echo htmlspecialchars($claim['proof_file']); ?>" alt="Proof" class="proof-img">
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="alert alert-warning" style="font-size:.82rem;margin-bottom:1rem;">No proof uploaded. Rely on answer accuracy to make your decision.</div>
        <?php endif; ?>

        <?php if ($claim['admin_note'] && $filterStatus !== 'pending'): ?>
        <div style="margin-bottom:1rem;">
            <div class="clabel" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:.35rem;">Admin Note</div>
            <div style="font-size:.875rem;line-height:1.6;font-family:sans-serif;"><?php echo nl2br(htmlspecialchars($claim['admin_note'])); ?></div>
        </div>
        <?php endif; ?>

        <?php if ($filterStatus === 'pending'): ?>
        <div class="alert alert-info" style="font-size:.82rem;margin-bottom:1rem;">
            <strong>After approving:</strong> Item closed, user notified to visit Customer Service with ID.<br>
            <strong>After rejecting:</strong> User sees your note and can try again (max 3 attempts total).
        </div>
        <form method="POST">
            <input type="hidden" name="claim_id" value="<?php echo $claim['id']; ?>">
            <div class="form-group" style="margin-bottom:.75rem;">
                <label style="font-size:.8rem;font-weight:600;font-family:sans-serif;">
                    Admin note <span class="hint">(required for rejection — shown to claimant so they know what to fix)</span>
                </label>
                <textarea name="admin_note" rows="2"
                    placeholder="e.g. The contents description did not match. Please list each card individually and mention any receipts or photos inside."></textarea>
            </div>
            <div class="action-row">
                <button type="submit" name="action" value="approved" class="btn btn-success">Approve</button>
                <button type="submit" name="action" value="rejected" class="btn btn-danger">Reject</button>
            </div>
        </form>
        <?php endif; ?>

    </div>
</div>
<?php endforeach; ?>

<?php require_once '../includes/footer.php'; ?>