<?php
/* Shared top navigation. The including page must have called session_start().
   Primary links stay in the bar; the rest live under "More".
   Account actions (profile, edit info, logout) live in the ⚙️ settings menu,
   which assets/app.js injects. data-i18n keys are translated client-side. */
require_once __DIR__ . '/helpers.php';
$__auth = isset($_SESSION['user_id']);
$__role = $_SESSION['role'] ?? 'user';
$__admin = $__role === 'admin';
$__partner = $__role === 'partner';

$__unread = 0;
if ($__auth && isset($conn)) {
    $__nid = (int) $_SESSION['user_id'];
    if ($__nr = @$conn->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id=$__nid AND is_read=0")) {
        $__unread = (int) $__nr->fetch_assoc()['c'];
    }
}
$__bell = '<a class="nav-bell" href="notifications.php" aria-label="Notifications">🔔'
        . ($__unread > 0 ? '<span class="nav-badge">' . $__unread . '</span>' : '') . '</a>';

include __DIR__ . '/loader.php';
?>
<header data-auth="<?php echo $__auth ? '1' : '0'; ?>">
  <a class="brand" href="<?php echo $__auth ? 'dashboard.php' : 'index.php'; ?>" aria-label="PeriodTracker home">
    <span class="brand-mark">
      <svg viewBox="0 0 40 40" width="30" height="30" aria-hidden="true">
        <defs>
          <linearGradient id="brandGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color:var(--rose)"/>
            <stop offset="1" style="stop-color:var(--lilac)"/>
          </linearGradient>
        </defs>
        <rect x="2" y="2" width="36" height="36" rx="12" fill="url(#brandGrad)"/>
        <g fill="#fff" opacity="0.96" class="brand-petals">
          <circle cx="20" cy="12" r="4.1"/><circle cx="27.6" cy="17.5" r="4.1"/>
          <circle cx="24.7" cy="26.5" r="4.1"/><circle cx="15.3" cy="26.5" r="4.1"/>
          <circle cx="12.4" cy="17.5" r="4.1"/>
        </g>
        <circle cx="20" cy="20" r="3.6" fill="#fff"/>
        <circle cx="20" cy="20" r="1.9" fill="url(#brandGrad)"/>
      </svg>
    </span>
    <span class="brand-word"><span class="bw-main">Period<span class="grad">Tracker</span></span><span class="brand-tag">cycle &amp; wellbeing</span></span>
  </a>

  <nav>
    <?php if ($__partner): ?>
      <a href="partner.php" data-i18n="My View">My View</a>
      <?php echo $__bell; ?>
    <?php elseif ($__auth): ?>
      <a href="dashboard.php" data-i18n="Dashboard">Dashboard</a>
      <a href="insights.php" data-i18n="Insights">Insights</a>
      <a href="together.php" data-i18n="Together">Together</a>
      <a href="community.php" data-i18n="Community">Community</a>
      <details class="nav-more">
        <summary><span data-i18n="More">More</span> <span class="chev">▾</span></summary>
        <div class="nav-more-menu">
          <a href="cycles.php" data-i18n="Cycles">Cycles</a>
          <a href="symptoms.php" data-i18n="Symptoms">Symptoms</a>
          <a href="activity.php" data-i18n="Activity">Activity</a>
          <a href="reminders.php" data-i18n="Reminders">Reminders</a>
          <a href="rooms.php" data-i18n="Mood Rooms">Mood Rooms</a>
          <a href="ebooks.php" data-i18n="E-books">E-books</a>
          <a href="support.php" data-i18n="Support">Support</a>
          <a href="report.php" data-i18n="Report">Report</a>
          <a href="feedback.php" data-i18n="Feedback">Feedback</a>
          <?php if ($__admin): ?><a href="admin.php" data-i18n="Admin">Admin</a><?php endif; ?>
        </div>
      </details>
      <?php echo $__bell; ?>
    <?php else: ?>
      <a href="index.php" data-i18n="Home">Home</a>
      <a href="login.php" data-i18n="Login">Login</a>
      <a href="register.php" data-i18n="Register">Register</a>
    <?php endif; ?>
  </nav>
</header>
