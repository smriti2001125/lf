<?php
$pageTitle = 'Login';
require_once 'includes/header.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if (!$email || !$pass) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            header('Location: index.php'); exit;
        }
        $error = 'Incorrect email or password.';
    }
}
?>
<div style="max-width:440px;margin:2rem auto;">
<div class="form-card">
    <div style="text-align:center;margin-bottom:1.5rem;">
        <div style="font-size:1.4rem;font-weight:700;color:var(--ink);">🛍️ Copenhagen Central Mall</div>
        <div style="font-size:.82rem;color:var(--muted);margin-top:.25rem;">Lost &amp; Found System</div>
    </div>
    <h2>Sign in</h2>
    <p class="subtitle">Access the Copenhagen Central Mall Lost &amp; Found system.</p>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
    <form method="POST" id="loginForm">
        <div class="form-group">
            <label>Email address</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Your password" required>
        </div>
        <p style="text-align:right;margin-bottom:.85rem;">
            <a href="forgot_password.php" style="font-size:.8rem;color:var(--accent);font-weight:500;">Forgot password?</a>
        </p>
        <button type="submit" class="btn btn-primary btn-block">Sign in</button>
    </form>
    <p style="text-align:center;margin-top:1rem;font-size:.85rem;color:var(--muted);">
        No account? <a href="register.php" style="color:var(--accent);font-weight:600;">Register</a>
    </p>
</div>
</div>
<?php require_once 'includes/footer.php'; ?>
