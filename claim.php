<?php
$pageTitle = 'Claim Item';
require_once 'includes/header.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$itemId = (int)($_GET['item_id'] ?? 0);
if (!$itemId) { header('Location: search.php'); exit; }

$item = $pdo->prepare("SELECT i.*, u.name AS reporter FROM items i LEFT JOIN users u ON i.user_id=u.id WHERE i.id=?");
$item->execute([$itemId]); $item = $item->fetch();

if (!$item) {
    echo '<div class="main-content"><div class="alert alert-error">Item not found.</div></div>';
    require_once 'includes/footer.php'; exit;
}

// ── BLOCK CLAIMING LOST ITEMS ──────────────────────────────
if ($item['type'] === 'lost') {
    echo '<div class="main-content" style="max-width:660px;margin:0 auto;">
        <div class="alert alert-warning">
            <strong>This item cannot be claimed.</strong><br>
            Only found items can be claimed. Lost items are used by the matching algorithm to find potential matches.<br><br>
            If you believe this is your item, please <a href="search.php">search for a matching found item</a> and claim that instead.
        </div>
    </div>';
    require_once 'includes/footer.php'; exit;
}

// ── BLOCK CLAIMING OWN ITEMS ───────────────────────────────
if ($item['user_id'] == $_SESSION['user_id']) {
    echo '<div class="main-content"><div class="alert alert-warning">You cannot claim an item you reported yourself.</div></div>';
    require_once 'includes/footer.php'; exit;
}

// Block if pending
$existing = $pdo->prepare("SELECT id FROM claims WHERE item_id=? AND claimant_id=? AND status='pending'");
$existing->execute([$itemId, $_SESSION['user_id']]);
if ($existing->fetch()) {
    echo '<div class="main-content"><div class="alert alert-info">You already have a pending claim on this item. Please wait for admin review.</div></div>';
    require_once 'includes/footer.php'; exit;
}

// Max 3 attempts
$attempts = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE item_id=? AND claimant_id=?");
$attempts->execute([$itemId, $_SESSION['user_id']]);
$attemptCount = (int)$attempts->fetchColumn();

if ($attemptCount >= 3) {
    echo '<div class="main-content">
        <div class="alert alert-error">
            <strong>Maximum 3 claim attempts reached.</strong><br>
            Please visit the Customer Service Desk in person with your ID and any proof of ownership.<br><br>
            <strong>Ground Floor, Main Entrance — Copenhagen Central Mall</strong><br>
            Mon–Sat: 10:00–20:00 &nbsp;|&nbsp; Sun: 11:00–18:00
        </div>
    </div>';
    require_once 'includes/footer.php'; exit;
}

// Show last rejection reason
$lastRejection = $pdo->prepare("SELECT admin_note FROM claims WHERE item_id=? AND claimant_id=? AND status='rejected' ORDER BY created_at DESC LIMIT 1");
$lastRejection->execute([$itemId, $_SESSION['user_id']]);
$lastRejected = $lastRejection->fetch();

// Category detection for smart questions
$cat        = strtolower($item['category'] ?? '');
$isElec     = in_array($cat, ['phone','electronics']);
$isWallet   = ($cat === 'wallet/purse');
$isKeys     = ($cat === 'keys');
$isBag      = ($cat === 'bag/backpack');
$isWatch    = ($cat === 'jewellery');
$isClothing = ($cat === 'clothing');
$isId       = ($cat === 'id/documents');

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ans_color    = trim($_POST['ans_color']    ?? '');
    $ans_brand    = trim($_POST['ans_brand']    ?? '');
    $ans_marks    = trim($_POST['ans_marks']    ?? '');
    $ans_location = trim($_POST['ans_location'] ?? '');
    $ans_contents = trim($_POST['ans_contents'] ?? '');
    $ans_serial   = trim($_POST['ans_serial']   ?? '');
    $ans_purchase = trim($_POST['ans_purchase'] ?? '');
    $ans_extra    = trim($_POST['ans_extra']    ?? '');
    $statement    = trim($_POST['statement']    ?? '');

    $answered = array_filter([$ans_color, $ans_brand, $ans_marks, $ans_location, $ans_contents]);
    if (count($answered) < 2)
        $error = 'Please answer at least 2 verification questions.';
    elseif (!$statement)
        $error = 'Please provide an ownership statement.';
    elseif (strlen($statement) < 20)
        $error = 'Your ownership statement is too short — please provide more detail (minimum 20 characters).';
    else {
        $proofFile = null;
        if (!empty($_FILES['proof_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp','pdf'])) {
                $proofFile = uniqid('proof_') . '.' . $ext;
                $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'claim_proofs' . DIRECTORY_SEPARATOR;
                if (!move_uploaded_file($_FILES['proof_image']['tmp_name'], $uploadDir . $proofFile))
                    $error = 'Failed to upload proof file.';
            } else { $error = 'Proof must be an image or PDF.'; }
        }
        if (!$error) {
            $pdo->prepare("INSERT INTO claims
                (item_id,claimant_id,ans_color,ans_brand,ans_marks,ans_location,
                 ans_contents,ans_serial,ans_purchase,ans_extra,
                 statement,proof_file)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([
                    $itemId, $_SESSION['user_id'],
                    $ans_color, $ans_brand, $ans_marks, $ans_location,
                    $ans_contents, $ans_serial, $ans_purchase, $ans_extra,
                    $statement, $proofFile
                ]);
            $success = 'Your claim has been submitted. The admin will review your answers and notify you shortly.';
        }
    }
}
?>
<div style="max-width:660px;margin:0 auto;">
<div class="page-header">
    <h1>Claim an Item</h1>
    <p>Answer all questions from memory only. Your answers are compared privately against the finder's details by the admin.</p>
</div>

<div class="form-card" style="max-width:100%;margin-bottom:1.25rem;">
    <div class="section-label">Item you are claiming</div>
    <div style="display:flex;gap:.4rem;margin-bottom:.5rem;flex-wrap:wrap;">
        <span class="badge badge-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span>
        <span class="badge badge-<?php echo $item['status']; ?>"><?php echo $item['status']; ?></span>
    </div>
    <strong style="font-size:.95rem;"><?php echo htmlspecialchars($item['title']); ?></strong>
    <div class="card-meta" style="margin-top:.4rem;">
        <span><?php echo htmlspecialchars($item['category']??''); ?></span>
        <span>&middot;</span>
        <span><?php echo htmlspecialchars($item['location']??''); ?></span>
        <span>&middot;</span>
        <span><?php echo date('d M Y', strtotime($item['date_occurred']??$item['created_at'])); ?></span>
    </div>
    <?php if ($attemptCount > 0): ?>
    <div style="margin-top:.65rem;font-size:.8rem;color:var(--warn);font-family:sans-serif;">
        Attempt <?php echo $attemptCount + 1; ?> of 3 — <?php echo 3 - $attemptCount; ?> attempt(s) remaining.
    </div>
    <?php endif; ?>
</div>

<?php if ($lastRejected): ?>
<div class="alert alert-warning">
    <strong>Your previous claim was rejected.</strong>
    <?php if ($lastRejected['admin_note']): ?>
    <br>Reason: <?php echo htmlspecialchars($lastRejected['admin_note']); ?>
    <?php endif; ?>
    <br><span style="font-size:.82rem;">Please provide more accurate and detailed answers this time.</span>
</div>
<?php endif; ?>

<?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

<?php if (!$success): ?>
<div class="form-card" style="max-width:100%;">
<form method="POST" enctype="multipart/form-data">

    <div class="section-label">Verification Questions</div>
    <div class="alert alert-info" style="margin-bottom:1.1rem;font-size:.82rem;">
        Answer from memory only — do <strong>not</strong> guess. Answer at least 2 questions.
        The more accurate your answers, the higher your confidence score.
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>What colour is the item? <span class="hint">(be specific — inside too)</span></label>
            <input type="text" name="ans_color"
                   placeholder="e.g. Matte black outside, red lining inside"
                   value="<?php echo htmlspecialchars($_POST['ans_color']??''); ?>">
        </div>
        <div class="form-group">
            <label>What is the brand or model? <span class="hint">(include model number)</span></label>
            <input type="text" name="ans_brand"
                   placeholder="e.g. Fossil Grant ME3110"
                   value="<?php echo htmlspecialchars($_POST['ans_brand']??''); ?>">
        </div>
    </div>

    <div class="form-group">
        <label>Describe any unique marks, scratches, or features</label>
        <textarea name="ans_marks" rows="2"
                  placeholder="e.g. Deep scratch on back right corner, initials J.K. engraved on clasp, red keychain attached"><?php echo htmlspecialchars($_POST['ans_marks']??''); ?></textarea>
    </div>

    <div class="form-group">
        <label>Where exactly did you lose it?</label>
        <input type="text" name="ans_location"
               placeholder="e.g. Left it on the table near the window, table 12, food court level 1"
               value="<?php echo htmlspecialchars($_POST['ans_location']??''); ?>">
    </div>

    <hr class="form-divider">
    <div class="section-label">Stronger Verification</div>

    <div class="form-group">
        <label>
            <?php if ($isWallet): ?>
                List every card in the wallet right now
                <span class="hint">(bank card, loyalty cards, ID — name them all)</span>
            <?php elseif ($isBag): ?>
                Name 3 or more specific things inside the bag right now
                <span class="hint">(laptop, charger, notebook, water bottle etc.)</span>
            <?php elseif ($isKeys): ?>
                Describe every keychain or tag attached to the keyring
                <span class="hint">(colour, shape, any text on tags)</span>
            <?php elseif ($isElec): ?>
                What is on the lock screen or wallpaper?
                <span class="hint">(describe the image, colours, or any text)</span>
            <?php elseif ($isClothing): ?>
                What is in the pockets right now?
                <span class="hint">(even if empty — say empty)</span>
            <?php elseif ($isWatch): ?>
                Describe the watch face and strap in detail
                <span class="hint">(colour, numbers or Roman numerals, strap material)</span>
            <?php elseif ($isId): ?>
                What is the ID number or last 4 digits?
                <span class="hint">(driving licence, student card — last 4 only)</span>
            <?php else: ?>
                What is inside or attached to the item right now?
                <span class="hint">(most important — be as specific as possible)</span>
            <?php endif; ?>
        </label>
        <textarea name="ans_contents" rows="3"
                  placeholder="<?php
                    if ($isWallet)       echo 'e.g. Visa card, Rejsekort, library card, gym card, receipt from Netto, small photo of my dog';
                    elseif ($isBag)      echo 'e.g. MacBook charger, water bottle, black notebook with my name on it, gym clothes inside';
                    elseif ($isKeys)     echo 'e.g. Red heart keychain, small Pandora charm, paper tag with address written on it';
                    elseif ($isElec)     echo 'e.g. Lock screen is a photo of my family at the beach, wallpaper is dark green';
                    elseif ($isClothing) echo 'e.g. Left pocket has a receipt and lip balm, right pocket is empty';
                    elseif ($isWatch)    echo 'e.g. White face with Roman numerals, silver mesh strap, Tissot written at top';
                    elseif ($isId)       echo 'e.g. Last 4 digits: 4821, student ID from Niels Brock';
                    else                 echo 'e.g. Describe what is inside or attached in as much detail as you can remember';
                  ?>"><?php echo htmlspecialchars($_POST['ans_contents']??''); ?></textarea>
    </div>

    <?php if ($isElec): ?>
    <div class="form-group">
        <label>Serial number / IMEI
            <span class="hint">(check Settings > About, email receipts, or original box)</span>
        </label>
        <input type="text" name="ans_serial"
               placeholder="e.g. IMEI: 358432109876543 or SN: C02XQ1YMJG5J"
               value="<?php echo htmlspecialchars($_POST['ans_serial']??''); ?>">
    </div>
    <?php else: ?>
    <input type="hidden" name="ans_serial" value="">
    <?php endif; ?>

    <?php if ($isElec || $isWatch || $isBag || $isWallet): ?>
    <div class="form-group">
        <label>Where and when did you buy it?
            <span class="hint">(shop name, city, approximate date)</span>
        </label>
        <input type="text" name="ans_purchase"
               placeholder="e.g. Bought at Elgiganten Copenhagen, December 2024"
               value="<?php echo htmlspecialchars($_POST['ans_purchase']??''); ?>">
    </div>
    <?php else: ?>
    <input type="hidden" name="ans_purchase" value="">
    <?php endif; ?>

    <?php if ($isWatch): ?>
    <div class="form-group">
        <label>Is there any engraving on the back of the watch?
            <span class="hint">(text, initials, date — or say none)</span>
        </label>
        <input type="text" name="ans_extra"
               placeholder="e.g. Engraved: To Maria, Love Mum — Christmas 2022, or: No engraving"
               value="<?php echo htmlspecialchars($_POST['ans_extra']??''); ?>">
    </div>
    <?php elseif ($isClothing): ?>
    <div class="form-group">
        <label>What does the label inside the collar or seam say?
            <span class="hint">(size, brand, any handwritten name)</span>
        </label>
        <input type="text" name="ans_extra"
               placeholder="e.g. Size M, North Face, name tag sewn in says B. Hansen"
               value="<?php echo htmlspecialchars($_POST['ans_extra']??''); ?>">
    </div>
    <?php elseif ($isKeys): ?>
    <div class="form-group">
        <label>How many keys are on the ring and what are they for?
            <span class="hint">(count exactly and describe each one)</span>
        </label>
        <input type="text" name="ans_extra"
               placeholder="e.g. 3 keys — 1 VW car key fob, 2 house keys (one gold, one silver)"
               value="<?php echo htmlspecialchars($_POST['ans_extra']??''); ?>">
    </div>
    <?php elseif ($isElec): ?>
    <div class="form-group">
        <label>What was the last app you used before losing it?</label>
        <input type="text" name="ans_extra"
               placeholder="e.g. I was using Google Maps and then Spotify just before I lost it"
               value="<?php echo htmlspecialchars($_POST['ans_extra']??''); ?>">
    </div>
    <?php else: ?>
    <div class="form-group">
        <label>What time and what were you doing when you lost it?</label>
        <input type="text" name="ans_extra"
               placeholder="e.g. Around 2pm, I was having lunch at the food court with a colleague"
               value="<?php echo htmlspecialchars($_POST['ans_extra']??''); ?>">
    </div>
    <?php endif; ?>

    <hr class="form-divider">
    <div class="section-label">Ownership Statement &amp; Proof</div>

    <div class="form-group">
        <label>Ownership statement <span style="color:var(--lost)">*</span></label>
        <textarea name="statement" rows="3"
                  placeholder="Explain in your own words why this item belongs to you. Include where you bought it, how long you have had it, and anything that makes it uniquely yours..."
                  required><?php echo htmlspecialchars($_POST['statement']??''); ?></textarea>
    </div>

    <div class="form-group">
        <label>Upload proof of ownership <span class="hint">(strongly recommended)</span></label>
        <p style="font-size:.78rem;color:var(--muted);margin-bottom:.5rem;font-family:sans-serif;">
            Upload any of these: a previous photo with the item, purchase receipt,
            bank statement, warranty card, or order confirmation.
            If you have no proof, your written answers will be reviewed carefully.
        </p>
        <input type="file" name="proof_image" id="proof_image" accept="image/*,.pdf">
        <img id="proof_image-preview" src="" alt="Preview">
    </div>

    <button type="submit" class="btn btn-primary btn-block">Submit Claim</button>
</form>
</div>
<?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>