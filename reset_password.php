<?php
$pageTitle = 'Reset Password';
require_once 'includes/header.php';

$token      = trim($_GET['token'] ?? '');
$error      = $success = '';
$validToken = false;
$user       = null;

if (!$token) { header('Location: forgot_password.php'); exit; }

$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE reset_token=? AND reset_token_exp > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if ($user) {
    $validToken = true;
} else {
    $error = 'This reset link is invalid or has expired. Please request a new one.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$pass || !$confirm)
        $error = 'All fields are required.';
    elseif (strlen($pass) < 6)
        $error = 'Password must be at least 6 characters.';
    elseif ($pass !== $confirm)
        $error = 'Passwords do not match.';
    else {
        $pdo->prepare("UPDATE users SET password=?, reset_token=NULL, reset_token_exp=NULL WHERE id=?")
            ->execute([password_hash($pass, PASSWORD_BCRYPT), $user['id']]);
        $success    = true;
        $validToken = false;
    }
}
?>

<div style="max-width:440px;margin:2rem auto;">
<div class="form-card">

    <?php if ($success): ?>
        <div style="text-align:center;padding:1rem 0;">
            <div style="font-size:2.5rem;margin-bottom:.75rem;">✅</div>
            <h2 style="margin-bottom:.4rem;">Password Updated!</h2>
            <p style="color:var(--muted);font-size:.88rem;margin-bottom:1.5rem;">Your password has been reset. You can now log in with your new password.</p>
            <a href="login.php" class="btn btn-primary btn-block">Go to Login</a>
        </div>

    <?php elseif (!$validToken): ?>
        <h2>Invalid Link</h2>
        <div class="alert alert-error" style="margin-top:1rem;"><?php echo $error; ?></div>
        <a href="forgot_password.php" class="btn btn-primary btn-block" style="margin-top:1rem;">Request New Link</a>

    <?php else: ?>
        <h2>Reset Password</h2>
        <p class="subtitle">Choose a new password for <strong><?php echo htmlspecialchars($user['email']); ?></strong></p>
        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>New password</label>
                <input type="password" name="password" placeholder="At least 6 characters" required>
            </div>
            <div class="form-group">
                <label>Confirm password</label>
                <input type="password" name="confirm_password" placeholder="Repeat password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
        </form>
    <?php endif; ?>

</div>
</div>

<?php require_once 'includes/footer.php'; ?>
