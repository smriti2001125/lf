<?php
$pageTitle = 'Forgot Password';

// Load PHPMailer BEFORE session/header — use statements must be at file top level
$mailerAvailable = false;
$mailerPath = __DIR__ . '/PHPMailer/src/PHPMailer.php';

if (file_exists($mailerPath)) {
    require_once $mailerPath;
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    $mailerAvailable = true;
}

require_once 'includes/header.php';

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!$email) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token  = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));

            $pdo->prepare("UPDATE users SET reset_token=?, reset_token_exp=? WHERE id=?")
                ->execute([$token, $expiry, $user['id']]);

            $resetLink = 'http://localhost/lf/reset_password.php?token=' . $token;

            if ($mailerAvailable) {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'YOUR_GMAIL@gmail.com';  // ← change this
                    $mail->Password   = 'YOUR_APP_PASSWORD';      // ← change this
                    $mail->SMTPSecure = 'tls';
                    $mail->Port       = 587;

                    $mail->setFrom('YOUR_GMAIL@gmail.com', 'Lost & Found System');
                    $mail->addAddress($email, $user['name']);
                    $mail->isHTML(true);
                    $mail->Subject = 'Reset Your Password — Lost & Found';
                    $mail->Body    = '
                    <div style="font-family:sans-serif;background:#f4f6f8;padding:2rem;">
                    <div style="max-width:480px;margin:0 auto;background:#fff;border-radius:12px;padding:2rem;border:1px solid #dde3e9;">
                        <h2 style="color:#0f1923;margin-bottom:.5rem;">Reset Your Password</h2>
                        <p style="color:#6b7c8d;font-size:.9rem;margin-bottom:1.5rem;">
                            Hi <strong>' . htmlspecialchars($user['name']) . '</strong>,
                            click the button below to reset your password.
                        </p>
                        <a href="' . $resetLink . '"
                           style="display:block;text-align:center;background:#1d6ef5;color:#fff;
                                  padding:.85rem 1.5rem;border-radius:8px;text-decoration:none;
                                  font-weight:600;font-size:.9rem;margin-bottom:1.5rem;">
                            Reset My Password
                        </a>
                        <p style="color:#6b7c8d;font-size:.8rem;">
                            This link expires in <strong>30 minutes</strong>.
                        </p>
                        <p style="color:#6b7c8d;font-size:.8rem;">
                            If you did not request this, you can safely ignore this email.
                        </p>
                        <hr style="border:none;border-top:1px solid #dde3e9;margin:1.5rem 0;">
                        <p style="color:#aab4be;font-size:.75rem;text-align:center;">
                            Lost &amp; Found System — Niels Brock
                        </p>
                    </div></div>';
                    $mail->AltBody = 'Reset your password here: ' . $resetLink . ' (expires in 30 minutes)';
                    $mail->send();
                    $success = 'A reset link has been sent to <strong>' . htmlspecialchars($email) . '</strong>. Check your inbox — the link expires in 30 minutes.';

                } catch (\Exception $e) {
                    $error = 'Email could not be sent. SMTP Error: ' . $mail->ErrorInfo;
                }

            } else {
                // Development mode — PHPMailer not installed, show link on screen
                $success = '<strong>Development mode</strong> (PHPMailer not installed).<br>
                    Click this link to reset your password:<br><br>
                    <a href="' . $resetLink . '"
                       style="color:#1d6ef5;word-break:break-all;font-size:.85rem;">
                        ' . $resetLink . '
                    </a>';
            }

        } else {
            // Don't reveal if email exists or not
            $success = 'If that email is registered, a reset link has been sent.';
        }
    }
}
?>

<div style="max-width:440px;margin:2rem auto;">
<div class="form-card">
    <h2>Forgot Password</h2>
    <p class="subtitle">Enter your email and we will send you a reset link.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <p style="text-align:center;margin-top:1rem;font-size:.85rem;">
            <a href="login.php" style="color:var(--accent);font-weight:600;">Back to login</a>
        </p>
    <?php else: ?>
    <form method="POST">
        <div class="form-group">
            <label>Email address</label>
            <input type="email" name="email" placeholder="you@example.com"
                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
    </form>
    <p style="text-align:center;margin-top:1rem;font-size:.85rem;color:var(--muted);">
        <a href="login.php" style="color:var(--accent);">Back to login</a>
    </p>
    <?php endif; ?>
</div>
</div>

<?php require_once 'includes/footer.php'; ?>