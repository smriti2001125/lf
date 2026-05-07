<?php
session_start();
require_once __DIR__ . '/db.php';

$unreadCount   = 0;
$notifications = [];

if (isset($_SESSION['user_id'])) {
    try {
        $notifTable = $pdo->query("SHOW TABLES LIKE 'notifications'")->fetchColumn();
        if ($notifTable) {
            $nq = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $nq->execute([$_SESSION['user_id']]);
            $unreadCount = (int)$nq->fetchColumn();

            $ns = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
            $ns->execute([$_SESSION['user_id']]);
            $notifications = $ns->fetchAll();
        }
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | CCM Lost &amp; Found' : 'Copenhagen Central Mall — Lost &amp; Found'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/lf/css/style.css">
</head>
<body>
<nav class="navbar">
    <a href="/lf/index.php" class="nav-logo">CCM <span>Lost&amp;Found</span></a>
    <ul class="nav-links" id="navLinks">
        <li><a href="/lf/index.php">Home</a></li>
        <li><a href="/lf/search.php">Search</a></li>
        <li><a href="/lf/map.php">Map</a></li>
        <li><a href="/lf/report_lost.php">Report Lost</a></li>
        <li><a href="/lf/report_found.php">Report Found</a></li>
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a href="/lf/admin/dashboard.php">Admin</a></li>
            <?php endif; ?>

            <?php if ($_SESSION['role'] !== 'admin'): ?>
                <li><a href="/lf/my_claims.php">My Claims</a></li>
                <li><a href="/lf/my_reports.php">My Reports</a></li>
            <?php endif; ?>

            <li>
                <div class="notif-wrap" id="notifWrap">
                    <button class="notif-bell" id="notifBtn" title="Notifications">
                        🔔
                        <?php if ($unreadCount > 0): ?>
                        <span class="notif-badge"><?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-header">
                            <span>Notifications</span>
                            <?php if (!empty($notifications)): ?>
                            <a href="/lf/mark_notifications_read.php">Mark all read</a>
                            <?php endif; ?>
                        </div>
                        <?php if (empty($notifications)): ?>
                            <div class="notif-empty">No notifications yet</div>
                        <?php else: ?>
                            <?php foreach ($notifications as $n): ?>
                            <a href="javascript:void(0)"
                               class="notif-item <?php echo !$n['is_read'] ? 'unread' : ''; ?>"
                               onclick="goToNotif(<?php echo $n['id']; ?>, '<?php echo $n['link'] ? '/lf/' . htmlspecialchars($n['link']) : '/lf/index.php'; ?>')">
                                <span class="notif-dot <?php echo $n['is_read'] ? 'read' : ''; ?>"></span>
                                <div>
                                    <div style="color:#1a1a2e;font-weight:<?php echo !$n['is_read'] ? '600' : '400'; ?>;">
                                        <?php echo htmlspecialchars($n['message']); ?>
                                    </div>
                                    <div class="notif-time"><?php echo date('d M Y, H:i', strtotime($n['created_at'])); ?></div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </li>

            <li><a href="/lf/logout.php" class="btn-nav">Logout</a></li>

        <?php else: ?>
            <li><a href="/lf/login.php">Login</a></li>
            <li><a href="/lf/register.php" class="btn-nav">Register</a></li>
        <?php endif; ?>
    </ul>
    <button class="hamburger" onclick="document.getElementById('navLinks').classList.toggle('open')">&#9776;</button>
</nav>
<main class="main-content">

<script>
// Bell open/close
var notifBtn      = document.getElementById('notifBtn');
var notifDropdown = document.getElementById('notifDropdown');
var notifWrap     = document.getElementById('notifWrap');

if (notifBtn) {
    notifBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        notifDropdown.classList.toggle('open');
    });
}

document.addEventListener('click', function(e) {
    if (notifWrap && !notifWrap.contains(e.target)) {
        if (notifDropdown) notifDropdown.classList.remove('open');
    }
});

// Click notification → mark as read → redirect
function goToNotif(notifId, link) {
    var img = new Image();
    img.src = '/lf/mark_notification_read.php?id=' + notifId;
    window.location.href = link;
}
</script>