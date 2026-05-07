<?php
$pageTitle = 'Register';
require_once 'includes/header.php';
$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!$name || !$email || !$pass || !$confirm)
        $error = 'All fields are required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $error = 'Enter a valid email address.';
    elseif (strlen($pass) < 6)
        $error = 'Password must be at least 6 characters.';
    elseif ($pass !== $confirm)
        $error = 'Passwords do not match.';
    else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch())
            $error = 'This email is already registered.';
        else {
            $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?,?,?)")
                ->execute([$name, $email, password_hash($pass, PASSWORD_BCRYPT)]);
            $success = 'Account created. <a href="login.php" style="color:inherit;font-weight:700;">Login here</a>';
        }
    }
}
?>
<div style="max-width:460px;margin:2rem auto;">
<div class="form-card">
    <div style="text-align:center;margin-bottom:1.5rem;">
        <div style="font-size:1.4rem;font-weight:700;color:var(--ink);">🛍️ Copenhagen Central Mall</div>
        <div style="font-size:.82rem;color:var(--muted);margin-top:.25rem;">Lost &amp; Found System</div>
    </div>
    <h2>Create an account</h2>
    <p class="subtitle">Register to report or claim lost and found items at Copenhagen Central Mall.</p>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Full name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="Your full name" required>
        </div>
        <div class="form-group">
            <label>Email address</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="At least 6 characters" required>
        </div>
        <div class="form-group">
            <label>Confirm password</label>
            <input type="password" name="confirm_password" placeholder="Repeat password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Create account</button>
    </form>
    <p style="text-align:center;margin-top:1.1rem;font-size:.85rem;color:var(--muted);">
        Already have an account? <a href="login.php" style="color:var(--accent);font-weight:600;">Login</a>
    </p>
</div>
</div>
<?php require_once 'includes/footer.php'; ?>
