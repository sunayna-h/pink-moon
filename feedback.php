<?php
include 'DBconnect.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = (int) $_SESSION['user_id'];
$msg = "";

$problemCats = ['Bug', 'Login', 'Performance', 'UI/Design', 'Data', 'Notifications', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_review'])) {
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 0)));
        $message = trim($_POST['message'] ?? '');
        if ($message !== '' && $rating >= 1) {
            $stmt = $conn->prepare("INSERT INTO feedback (user_id, type, rating, message) VALUES (?, 'review', ?, ?)");
            $stmt->bind_param("iis", $uid, $rating, $message);
            $stmt->execute(); $stmt->close();
            $msg = "Thank you for your review! 💜";
        } else { $msg = "Please add a star rating and a few words."; }
    }
    if (isset($_POST['submit_problem'])) {
        $cat = in_array($_POST['category'] ?? '', $problemCats) ? $_POST['category'] : 'Other';
        $message = trim($_POST['message'] ?? '');
        if ($message !== '') {
            $stmt = $conn->prepare("INSERT INTO feedback (user_id, type, category, message) VALUES (?, 'problem', ?, ?)");
            $stmt->bind_param("iss", $uid, $cat, $message);
            $stmt->execute(); $stmt->close();
            $msg = "Thanks for reporting — our team will look into it. 🛠️";
        } else { $msg = "Please describe the problem."; }
    }
}

// stats + recent reviews
$avg = 0; $count = 0;
if ($r = $conn->query("SELECT AVG(rating) a, COUNT(*) c FROM feedback WHERE type='review'")) {
    $row = $r->fetch_assoc(); $avg = round((float)$row['a'], 1); $count = (int)$row['c'];
}
$reviews = [];
if ($r = $conn->query("SELECT f.rating, f.message, f.created_at, u.user_name FROM feedback f LEFT JOIN users u ON f.user_id=u.user_id WHERE f.type='review' ORDER BY f.created_at DESC LIMIT 12"))
    while ($x = $r->fetch_assoc()) $reviews[] = $x;

function stars_html($n) {
    $n = (int)$n; $out = '';
    for ($i = 1; $i <= 5; $i++) $out .= '<span class="rs-star' . ($i <= $n ? ' on' : '') . '">★</span>';
    return $out;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Feedback</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <h2>Feedback &amp; Reviews</h2>
  <?php if ($msg): ?><div class="success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <div class="review-summary">
    <div class="rs-big"><?php echo $avg ?: '—'; ?><span>/5</span></div>
    <div>
      <div class="rs-stars"><?php echo stars_html(round($avg)); ?></div>
      <div class="muted"><?php echo $count; ?> review<?php echo $count === 1 ? '' : 's'; ?> from our community</div>
    </div>
  </div>

  <div class="insights-two">
    <!-- Leave a review -->
    <div class="insight-card">
      <h3>Leave a review</h3>
      <form method="post">
        <label>Your rating</label>
        <div class="star-rating">
          <input type="radio" id="s5" name="rating" value="5"><label for="s5">★</label>
          <input type="radio" id="s4" name="rating" value="4"><label for="s4">★</label>
          <input type="radio" id="s3" name="rating" value="3"><label for="s3">★</label>
          <input type="radio" id="s2" name="rating" value="2"><label for="s2">★</label>
          <input type="radio" id="s1" name="rating" value="1"><label for="s1">★</label>
        </div>
        <label>What do you love (or want improved)?</label>
        <textarea name="message" rows="3" placeholder="Share your experience…" required></textarea>
        <button type="submit" name="submit_review">Post review</button>
      </form>
    </div>

    <!-- Report a problem -->
    <div class="insight-card">
      <h3>Report a problem</h3>
      <form method="post">
        <label>What kind of issue?</label>
        <select name="category">
          <?php foreach ($problemCats as $c): ?><option><?php echo $c; ?></option><?php endforeach; ?>
        </select>
        <label>Describe what happened</label>
        <textarea name="message" rows="3" placeholder="Tell us what went wrong…" required></textarea>
        <button type="submit" name="submit_problem">Send report</button>
      </form>
    </div>
  </div>

  <h3>What people are saying</h3>
  <?php if (!count($reviews)): ?><p class="muted">No reviews yet — be the first!</p><?php endif; ?>
  <div class="reviews-grid">
    <?php foreach ($reviews as $rv): ?>
      <div class="review-card">
        <div class="rs-stars"><?php echo stars_html($rv['rating']); ?></div>
        <p class="review-text"><?php echo htmlspecialchars($rv['message']); ?></p>
        <div class="muted" style="font-size:.8rem;">— <?php echo htmlspecialchars($rv['user_name'] ?? 'Member'); ?>, <?php echo date('M j, Y', strtotime($rv['created_at'])); ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>
