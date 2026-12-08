<?php
include 'DBconnect.php';
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die("<div style='padding:2rem;font-family:sans-serif;color:#b02a3a;'>Access denied — admins only. <a href='index.php'>Home</a></div>");
}
$uid = (int) $_SESSION['user_id'];
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve'])) {
    $fid = (int) $_POST['id'];
    $conn->query("UPDATE feedback SET status='resolved' WHERE id=$fid");
    $msg = "Marked as resolved.";
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reopen'])) {
    $fid = (int) $_POST['id'];
    $conn->query("UPDATE feedback SET status='open' WHERE id=$fid");
    $msg = "Reopened.";
}

// review stats
$avg = 0; $reviewCount = 0;
if ($r = $conn->query("SELECT AVG(rating) a, COUNT(*) c FROM feedback WHERE type='review'")) {
    $row = $r->fetch_assoc(); $avg = round((float)$row['a'], 1); $reviewCount = (int)$row['c'];
}
// open problems
$openCount = 0;
if ($r = $conn->query("SELECT COUNT(*) c FROM feedback WHERE type='problem' AND status='open'")) $openCount = (int)$r->fetch_assoc()['c'];

// complaint categories (open only), most frequent first
$cats = [];
if ($r = $conn->query("SELECT category, COUNT(*) c FROM feedback WHERE type='problem' AND status='open' GROUP BY category ORDER BY c DESC"))
    while ($x = $r->fetch_assoc()) $cats[] = $x;
$topCat = $cats[0] ?? null;
$maxC = $topCat ? (int)$topCat['c'] : 1;

// all problems
$problems = [];
if ($r = $conn->query("SELECT f.*, u.user_name FROM feedback f LEFT JOIN users u ON f.user_id=u.user_id WHERE f.type='problem' ORDER BY f.status='resolved', f.created_at DESC"))
    while ($x = $r->fetch_assoc()) $problems[] = $x;

// recent reviews
$reviews = [];
if ($r = $conn->query("SELECT f.rating, f.message, u.user_name FROM feedback f LEFT JOIN users u ON f.user_id=u.user_id WHERE f.type='review' ORDER BY f.created_at DESC LIMIT 8"))
    while ($x = $r->fetch_assoc()) $reviews[] = $x;
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <h2>Admin dashboard</h2>
  <?php if ($msg): ?><div class="success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <?php if ($topCat): ?>
    <div class="alert-top">
      🔥 <strong>Most frequent complaint:</strong> <span class="pill"><?php echo htmlspecialchars($topCat['category']); ?></span>
      — <strong><?php echo (int)$topCat['c']; ?></strong> open report<?php echo (int)$topCat['c'] === 1 ? '' : 's'; ?>. Prioritise this.
    </div>
  <?php endif; ?>

  <div class="insights">
    <div class="insight-card"><div class="ic-label">Avg rating</div><div class="ic-value grad"><?php echo $avg ?: '—'; ?></div><div class="ic-sub"><?php echo $reviewCount; ?> reviews</div></div>
    <div class="insight-card"><div class="ic-label">Open problems</div><div class="ic-value"><?php echo $openCount; ?></div><div class="ic-sub">need attention</div></div>
    <div class="insight-card"><div class="ic-label">Complaint types</div><div class="ic-value"><?php echo count($cats); ?></div><div class="ic-sub">categories</div></div>
  </div>

  <?php if (count($cats)): ?>
  <div class="insight-card" style="margin-bottom:1.4rem;">
    <h3>Complaints by category</h3>
    <?php foreach ($cats as $i => $c): $w = round((int)$c['c'] / $maxC * 100); ?>
      <div class="cat-row<?php echo $i === 0 ? ' top' : ''; ?>">
        <span class="cat-name"><?php echo htmlspecialchars($c['category']); ?></span>
        <span class="cat-bar"><span style="width:<?php echo $w; ?>%"></span></span>
        <span class="cat-count"><?php echo (int)$c['c']; ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <h3>Problem reports</h3>
  <div class="table-filter"><input type="text" placeholder="Filter reports…" data-filter="#reports-table"></div>
  <table id="reports-table">
    <tr><th>Status</th><th>Category</th><th>Message</th><th>From</th><th>Action</th></tr>
    <?php foreach ($problems as $p): ?>
      <tr>
        <td><span class="status-<?php echo $p['status']; ?>"><?php echo $p['status'] === 'open' ? '● Open' : '✔ Resolved'; ?></span></td>
        <td><?php echo htmlspecialchars($p['category']); ?></td>
        <td><?php echo htmlspecialchars($p['message']); ?></td>
        <td><?php echo htmlspecialchars($p['user_name'] ?? '—'); ?></td>
        <td>
          <form method="post" class="inline">
            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
            <?php if ($p['status'] === 'open'): ?>
              <button name="resolve" class="edit-btn">Resolve</button>
            <?php else: ?>
              <button name="reopen" class="edit-btn cancel">Reopen</button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>

  <h3>Recent reviews</h3>
  <div class="reviews-grid">
    <?php foreach ($reviews as $rv): ?>
      <div class="review-card">
        <div class="rs-stars"><?php for ($i=1;$i<=5;$i++) echo '<span class="rs-star'.($i<=(int)$rv['rating']?' on':'').'">★</span>'; ?></div>
        <p class="review-text"><?php echo htmlspecialchars($rv['message']); ?></p>
        <div class="muted" style="font-size:.8rem;">— <?php echo htmlspecialchars($rv['user_name'] ?? 'Member'); ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>
