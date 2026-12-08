<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$moods = ['Calm' => '😌', 'Happy' => '😊', 'Sad' => '😢', 'Anxious' => '😰', 'Focused' => '🎯'];
$selMood = isset($_GET['mood']) && isset($moods[$_GET['mood']]) ? $_GET['mood'] : 'Calm';
$mSel = $conn->real_escape_string($selMood);

$books = [];
if ($q = $conn->query("SELECT title, filename, source_url FROM books WHERE mood='$mSel' ORDER BY title ASC"))
    while ($r = $q->fetch_assoc()) $books[] = $r;
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Comfort Reads</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <h2>Comfort Reads 📚</h2>
  <p class="muted">Free e-books to soothe, steady or spark you — pick what matches your mood right now.</p>

  <div class="mood-chips">
    <?php foreach ($moods as $m => $e): ?>
      <a href="?mood=<?php echo urlencode($m); ?>" class="mood-chip<?php echo $m === $selMood ? ' active' : ''; ?>"><?php echo $e . ' ' . $m; ?></a>
    <?php endforeach; ?>
  </div>

  <h3><?php echo $moods[$selMood] . ' ' . $selMood; ?> reads</h3>
  <?php if (!count($books)): ?>
    <p class="muted">No books in this mood yet — try another mood above.</p>
  <?php endif; ?>
  <div class="picks-grid">
    <?php foreach ($books as $b): $url = htmlspecialchars(pt_book_url($b['filename'], $b['title'], $b['source_url'] ?? null)); ?>
      <div class="pick-card book-card">
        <div class="pick-top"><span class="pick-emoji">📖</span><span class="pick-type">E-book</span></div>
        <div class="pick-title"><?php echo htmlspecialchars($b['title']); ?></div>
        <a class="btn book-btn" href="<?php echo $url; ?>" target="_blank" rel="noopener noreferrer">Read online</a>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>
