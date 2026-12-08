<?php
include 'DBconnect.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$uid = (int) $_SESSION['user_id'];
$msg = "";

$moods = ['Happy' => '😊', 'Calm' => '😌', 'Sad' => '😢', 'Anxious' => '😰', 'Energetic' => '⚡', 'Romantic' => '💕', 'Focused' => '🎯'];
$categories = ['Music', 'Movie', 'Book', 'Walk', 'Workout', 'Meditation', 'Chat', 'Other'];
$mediaEmoji = ['song' => '🎵', 'movie' => '🎬', 'book' => '📖'];

$selMood = isset($_GET['mood']) && isset($moods[$_GET['mood']]) ? $_GET['mood'] : 'Happy';

/* ---------------- Actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['create_activity'])) {
        $title = trim($_POST['title'] ?? '');
        $mood  = isset($moods[$_POST['mood'] ?? '']) ? $_POST['mood'] : null;
        $cat   = in_array($_POST['category'] ?? '', $categories) ? $_POST['category'] : 'Other';
        $vis   = ($_POST['visibility'] ?? 'open') === 'solo' ? 'solo' : 'open';
        $when  = trim($_POST['scheduled_for'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($title !== '') {
            $stmt = $conn->prepare("INSERT INTO social_activities (creator_id, title, mood, category, visibility, scheduled_for, notes) VALUES (?,?,?,?,?,?,?)");
            $whenVal = $when !== '' ? date('Y-m-d H:i:s', strtotime($when)) : null;
            $stmt->bind_param("issssss", $uid, $title, $mood, $cat, $vis, $whenVal, $notes);
            $stmt->execute();
            $stmt->close();
            $msg = "Activity created! " . ($vis === 'open' ? "Others with your vibe can join." : "Saved just for you.");
            if ($mood) $selMood = $mood;
        } else {
            $msg = "Please give your activity a title.";
        }
    }

    if (isset($_POST['join'])) {
        $aid = (int) $_POST['activity_id'];
        // only allow joining 'open' activities
        $chk = $conn->query("SELECT visibility, creator_id FROM social_activities WHERE activity_id=$aid");
        if ($chk && ($a = $chk->fetch_assoc()) && $a['visibility'] === 'open' && (int)$a['creator_id'] !== $uid) {
            $conn->query("INSERT IGNORE INTO activity_participants (activity_id, user_id) VALUES ($aid, $uid)");
            $msg = "You're in! 🎉";
        }
    }

    if (isset($_POST['leave'])) {
        $aid = (int) $_POST['activity_id'];
        $conn->query("DELETE FROM activity_participants WHERE activity_id=$aid AND user_id=$uid");
        $msg = "You left the activity.";
    }

    if (isset($_POST['delete_activity'])) {
        $aid = (int) $_POST['activity_id'];
        $conn->query("DELETE FROM social_activities WHERE activity_id=$aid AND creator_id=$uid");
        $msg = "Activity removed.";
    }
}

/* ---------------- Mood picks ---------------- */
$picks = [];
$mSel = $conn->real_escape_string($selMood);
if ($q = $conn->query("SELECT media_type, title, creator, note FROM mood_suggestions WHERE mood='$mSel'")) {
    while ($r = $q->fetch_assoc()) $picks[$r['media_type']] = $r;
}

/* ---------------- Activity feed ---------------- */
$feed = [];
$moodFilter = isset($_GET['mood']) ? " AND (sa.mood='$mSel' OR sa.creator_id=$uid) " : "";
$sql = "SELECT sa.*, u.user_name,
        (SELECT COUNT(*) FROM activity_participants ap WHERE ap.activity_id=sa.activity_id) AS joined,
        (SELECT COUNT(*) FROM activity_participants ap WHERE ap.activity_id=sa.activity_id AND ap.user_id=$uid) AS mine
        FROM social_activities sa
        JOIN users u ON sa.creator_id=u.user_id
        WHERE (sa.visibility='open' OR sa.creator_id=$uid) $moodFilter
        ORDER BY sa.created_at DESC LIMIT 40";
if ($q = $conn->query($sql)) while ($r = $q->fetch_assoc()) $feed[] = $r;

function participants_of($conn, $aid) {
    $names = [];
    if ($q = $conn->query("SELECT u.user_name FROM activity_participants ap JOIN users u ON ap.user_id=u.user_id WHERE ap.activity_id=" . (int)$aid . " LIMIT 12"))
        while ($r = $q->fetch_assoc()) $names[] = $r['user_name'];
    return $names;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Together</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <h2>Together <span class="muted" style="font-size:1rem;font-weight:400;">— feel it, share it, do it</span></h2>
  <p class="muted">Pick your mood for song, movie &amp; book picks — then start something on your own or open it up so kindred spirits can join.</p>
  <?php if ($msg): ?><div class="success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <!-- Mood picker -->
  <div class="mood-chips">
    <?php foreach ($moods as $m => $e): ?>
      <a href="?mood=<?php echo urlencode($m); ?>" class="mood-chip<?php echo $m === $selMood ? ' active' : ''; ?>"><?php echo $e . ' ' . $m; ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Mood picks -->
  <h3>Feeling <?php echo $moods[$selMood] . ' ' . $selMood; ?>? Try these</h3>
  <div class="picks-grid">
    <?php foreach (['song' => 'Song', 'movie' => 'Movie', 'book' => 'Book'] as $k => $label):
      $p = $picks[$k] ?? null; ?>
      <div class="pick-card">
        <div class="pick-top"><span class="pick-emoji"><?php echo $mediaEmoji[$k]; ?></span><span class="pick-type"><?php echo $label; ?></span></div>
        <?php if ($p):
          if ($k === 'book') { $openUrl = 'ebooks.php?mood=' . urlencode($selMood); $openTxt = 'Find to read'; }
          else { $openUrl = 'https://www.youtube.com/results?search_query=' . urlencode($p['title'] . ' ' . $p['creator']); $openTxt = ($k === 'song' ? '▶ Listen' : '▶ Watch'); }
        ?>
          <div class="pick-title"><?php echo htmlspecialchars($p['title']); ?></div>
          <div class="pick-creator"><?php echo htmlspecialchars($p['creator']); ?></div>
          <div class="pick-note"><?php echo htmlspecialchars($p['note']); ?></div>
          <a class="pick-open" href="<?php echo htmlspecialchars($openUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo $openTxt; ?></a>
        <?php else: ?>
          <div class="pick-note muted">More picks coming soon.</div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <p style="margin:0.2rem 0 1.4rem;"><a class="btn btn-ghost" href="rooms.php?mood=<?php echo urlencode($selMood); ?>">🎉 Join the <?php echo $selMood; ?> Room — listen &amp; watch together</a></p>

  <!-- Start an activity -->
  <h3>Start an activity</h3>
  <form method="post" class="activity-form">
    <div class="af-grid">
      <div>
        <label>What do you want to do?</label>
        <input type="text" name="title" placeholder="e.g. Movie night, sunset walk, study session" required>
      </div>
      <div>
        <label>Category</label>
        <select name="category">
          <?php foreach ($categories as $c): ?><option><?php echo $c; ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Mood</label>
        <select name="mood">
          <?php foreach ($moods as $m => $e): ?><option value="<?php echo $m; ?>"<?php echo $m === $selMood ? ' selected' : ''; ?>><?php echo $e . ' ' . $m; ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>When (optional)</label>
        <input type="datetime-local" name="scheduled_for">
      </div>
      <div>
        <label>Who can join?</label>
        <select name="visibility">
          <option value="open">🌍 Open — anyone with this vibe can join</option>
          <option value="solo">🔒 Just me — a personal plan</option>
        </select>
      </div>
      <div>
        <label>Note (optional)</label>
        <input type="text" name="notes" placeholder="Anything people should know">
      </div>
    </div>
    <button type="submit" name="create_activity">Create activity</button>
  </form>

  <!-- Feed -->
  <h3>What people are up to<?php echo isset($_GET['mood']) ? " · $selMood" : ''; ?></h3>
  <?php if (!count($feed)): ?>
    <p class="muted">No activities yet — be the first to start one above! ✨</p>
  <?php endif; ?>

  <div class="activity-feed">
    <?php foreach ($feed as $a):
      $names = participants_of($conn, $a['activity_id']);
      $going = (int)$a['joined'] + 1; // host + joiners
      $isCreator = (int)$a['creator_id'] === $uid;
      $moodE = $a['mood'] && isset($moods[$a['mood']]) ? $moods[$a['mood']] : '💫';
    ?>
      <div class="activity-card">
        <div class="ac-head">
          <span class="ac-mood"><?php echo $moodE . ' ' . htmlspecialchars($a['mood'] ?? ''); ?></span>
          <span class="ac-cat"><?php echo htmlspecialchars($a['category']); ?></span>
          <?php if ($a['visibility'] === 'solo'): ?><span class="ac-solo">🔒 Just you</span><?php endif; ?>
        </div>
        <div class="ac-title"><?php echo htmlspecialchars($a['title']); ?></div>
        <div class="ac-meta">
          Hosted by <strong><?php echo $isCreator ? 'you' : htmlspecialchars($a['user_name']); ?></strong>
          <?php if ($a['scheduled_for']): ?> · <?php echo date('M j, g:i A', strtotime($a['scheduled_for'])); ?><?php endif; ?>
          <?php if ($a['visibility'] === 'open'): ?> · <strong><?php echo $going; ?></strong> going<?php endif; ?>
        </div>
        <?php if (!empty($a['notes'])): ?><div class="ac-note">“<?php echo htmlspecialchars($a['notes']); ?>”</div><?php endif; ?>
        <?php if ($a['visibility'] === 'open' && $names): ?>
          <div class="ac-people"><?php foreach ($names as $n): ?><span class="avatar" title="<?php echo htmlspecialchars($n); ?>"><?php echo strtoupper(substr($n, 0, 1)); ?></span><?php endforeach; ?></div>
        <?php endif; ?>
        <div class="ac-actions">
          <?php if ($a['visibility'] === 'open' && !$isCreator): ?>
            <?php if ((int)$a['mine'] > 0): ?>
              <form method="post" class="inline"><input type="hidden" name="activity_id" value="<?php echo $a['activity_id']; ?>"><button name="leave" class="edit-btn cancel">Leave</button></form>
            <?php else: ?>
              <form method="post" class="inline"><input type="hidden" name="activity_id" value="<?php echo $a['activity_id']; ?>"><button name="join">Join</button></form>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($isCreator): ?>
            <form method="post" class="inline" onsubmit="return confirm('Remove this activity?');"><input type="hidden" name="activity_id" value="<?php echo $a['activity_id']; ?>"><button name="delete_activity" class="delete-btn">Remove</button></form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>
