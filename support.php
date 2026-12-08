<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }

// Normalize DB connection variable (try common names)
if (!isset($conn)) {
    if (isset($con)) $conn = $con;
    elseif (isset($mysqli)) $conn = $mysqli;
}

// Basic connection check
$connection_ok = true;
$db_error = '';
if (!isset($conn) || $conn === null) {
    $connection_ok = false;
    $db_error = "Database connection not found. Please check DBconnect.php.";
} else {
    // If mysqli, check for connect error
    if (class_exists('mysqli') && $conn instanceof mysqli) {
        if ($conn->connect_errno) {
            $connection_ok = false;
            $db_error = "DB connection error: " . htmlspecialchars($conn->connect_error);
        }
    }
    // If PDO you can add checks here (optional)
}

// Preserve the selected support type across reloads (so section remains visible after POST)
$current_type = $_POST['support_type'] ?? $_GET['show'] ?? '';

$msg = "";

// Handle psychiatrist connection safely
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Only allow connection if user is logged in
    if (isset($_SESSION['user_id']) && $_SESSION['user_id']) {
        $uid = intval($_SESSION['user_id']);
        $support_type = $_POST['support_type'] ?? '';
        $current_type = $support_type; // keep for UI

        if ($support_type === 'psychiatrist') {
            $psy_id = intval($_POST['psychiatrist_id'] ?? 0);
            if ($psy_id > 0) {
                if ($connection_ok && $conn instanceof mysqli) {
                    // Use prepared statement
                    $stmt = $conn->prepare("INSERT IGNORE INTO patient_support_contacts (patient_id, psychiatrist_id) VALUES (?, ?)");
                    if ($stmt) {
                        $stmt->bind_param("ii", $uid, $psy_id);
                        if ($stmt->execute()) {
                            $msg = "✅ Connected to psychiatrist successfully!";
                        } else {
                            $msg = "⚠️ Could not connect — DB error executing query.";
                        }
                        $stmt->close();
                    } else {
                        $msg = "⚠️ Could not connect — DB error preparing statement.";
                    }
                } else {
                    $msg = "⚠️ Database connection not available. Connection failed.";
                }
            } else {
                $msg = "⚠️ Please select a valid psychiatrist to connect.";
            }
        }
    } else {
        $msg = "⚠️ You must be logged in to connect with a psychiatrist. Please login first.";
    }
}

// Handle a user's review of a doctor they've connected with
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_doctor_review']) && isset($_SESSION['user_id'])) {
    $uid = intval($_SESSION['user_id']);
    $did = intval($_POST['doctor_id'] ?? 0);
    $rating = max(1, min(5, intval($_POST['rating'] ?? 0)));
    $comment = trim($_POST['comment'] ?? '');
    $current_type = 'psychiatrist';
    $chk = $conn->query("SELECT 1 FROM patient_support_contacts WHERE patient_id=$uid AND psychiatrist_id=$did");
    if ($chk && $chk->num_rows > 0 && $comment !== '' && $did > 0) {
        $stmt = $conn->prepare("INSERT INTO doctor_reviews (doctor_id, user_id, rating, comment) VALUES (?,?,?,?)");
        $stmt->bind_param("iiis", $did, $uid, $rating, $comment);
        $stmt->execute(); $stmt->close();
        $msg = "Thanks for reviewing your doctor! 💜";
    } else {
        $msg = "You can only review a doctor you've connected with.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Support</title>
  <link rel="stylesheet" href="assets/style.css">
  <script>
    function showFields() {
      var typeElem = document.getElementById('support_type');
      if (!typeElem) return;
      var type = typeElem.value;
      var bookSection = document.getElementById('book_section');
      var psySection = document.getElementById('psy_section');
      if (bookSection) bookSection.style.display = (type === 'books') ? 'block' : 'none';
      if (psySection) psySection.style.display = (type === 'psychiatrist') ? 'block' : 'none';
    }
    // Ensure the proper section is visible on page load (helps after a POST)
    document.addEventListener('DOMContentLoaded', function() {
      showFields();
    });
  </script>
</head>
<body>

<?php include 'partials/nav.php'; ?>

<div class="container">

<?php 
if ($msg) {
    // success-ish detection
    $cls = (strpos($msg, '✅') !== false) ? 'success' : 'warning';
    echo "<div class='$cls'>$msg</div>";
}
if (!$connection_ok) {
    echo "<div class='error'>⚠️ $db_error</div>";
}
?>

<h2>Mental Health Support</h2>
<p class="page-intro">You're not alone. Browse comforting reads by mood, or connect with a real specialist whenever you need to talk. 💜</p>

<div class="panel">
<label>What would you like?</label>
<select id="support_type" name="support_type" onchange="showFields()">
    <option value="">— Choose —</option>
    <option value="books" <?php echo ($current_type === 'books') ? 'selected' : ''; ?>>📚 Comfort reads / resources</option>
    <option value="psychiatrist" <?php echo ($current_type === 'psychiatrist') ? 'selected' : ''; ?>>🩺 Talk to a specialist</option>
</select>
</div>

<!-- Books Section -->
<div id="book_section" style="display:none; margin-top:1rem;">
    <h4>Comfort Reads — free e-books by mood 📚</h4>
    <p class="muted">Pick a mood to browse the full library, or grab one of the ready ones below.</p>
    <div class="mood-chips">
        <a class="mood-chip" href="ebooks.php?mood=Calm">😌 Calm</a>
        <a class="mood-chip" href="ebooks.php?mood=Happy">😊 Happy</a>
        <a class="mood-chip" href="ebooks.php?mood=Sad">😢 Sad</a>
        <a class="mood-chip" href="ebooks.php?mood=Anxious">😰 Anxious</a>
        <a class="mood-chip" href="ebooks.php?mood=Focused">🎯 Focused</a>
    </div>
    <div class="picks-grid">
        <?php
        if ($connection_ok && ($res = $conn->query("SELECT title, filename, mood, source_url FROM books ORDER BY mood, title LIMIT 8"))) {
            while ($row = $res->fetch_assoc()) {
                $title = htmlspecialchars($row['title'] ?? 'Untitled');
                $moodT = htmlspecialchars($row['mood'] ?? 'E-book');
                $url   = htmlspecialchars(pt_book_url($row['filename'] ?? '', $row['title'] ?? '', $row['source_url'] ?? null));
                echo "<div class='pick-card book-card'>
                        <div class='pick-top'><span class='pick-emoji'>📖</span><span class='pick-type'>$moodT</span></div>
                        <div class='pick-title'>$title</div>
                        <a class='btn book-btn' href='$url' target='_blank' rel='noopener noreferrer'>Read online</a>
                      </div>";
            }
        }
        ?>
    </div>
    <p class="link" style="text-align:left;margin-top:1rem;"><a href="ebooks.php">Open full Comfort Reads library →</a></p>
</div>

<!-- Doctors / Specialists Section -->
<div id="psy_section" style="display:none; margin-top:1rem;">
    <h4>Find a Specialist 🩺</h4>
    <p class="muted">Gynaecologists, women's-health &amp; mental-health specialists — see how many people they've helped and what users say.</p>

    <?php
    if (!function_exists('doc_stars')) {
        function doc_stars($n) { $n = (int) round($n); $o = ''; for ($i=1;$i<=5;$i++) $o .= '<span class="rs-star'.($i<=$n?' on':'').'">★</span>'; return $o; }
    }
    $uid = intval($_SESSION['user_id'] ?? 0);

    if ($connection_ok) {
        $sql = "SELECT p.*,
                  (SELECT COUNT(*) FROM patient_support_contacts c WHERE c.psychiatrist_id=p.id) AS contacts,
                  (SELECT COUNT(*) FROM doctor_reviews r WHERE r.doctor_id=p.id) AS review_count,
                  (SELECT AVG(rating) FROM doctor_reviews r WHERE r.doctor_id=p.id) AS avg_rating,
                  (SELECT COUNT(*) FROM patient_support_contacts c WHERE c.psychiatrist_id=p.id AND c.patient_id=$uid) AS mine
                FROM psychiatrists p ORDER BY contacts DESC, review_count DESC";
        $ps = $conn->query($sql);
        echo '<div class="doctor-grid">';
        if ($ps && $ps->num_rows > 0) {
            while ($p = $ps->fetch_assoc()) {
                $id = (int) $p['id'];
                $name = htmlspecialchars($p['name']); $spec = htmlspecialchars($p['specialization'] ?? '');
                $deg = htmlspecialchars($p['degree'] ?? ''); $sched = htmlspecialchars($p['schedule'] ?? '');
                $loc = htmlspecialchars($p['location'] ?? ''); $hist = htmlspecialchars($p['history'] ?? '');
                $contacts = (int) $p['contacts']; $rc = (int) $p['review_count'];
                $avg = $p['avg_rating'] ? round($p['avg_rating'], 1) : 0;
                $isWomen = preg_match('/gyn|hormon|menstr|reproduc|pelvic|adolescent|women/i', $p['specialization'] ?? '');
                $field = $isWomen ? "Women's Health" : "Mental Health";
                $emoji = $isWomen ? '🌸' : '🧠';

                echo "<div class='doctor-card'>";
                echo "<div class='doc-top'><span class='doc-ava'>$emoji</span><div><div class='doc-name'>$name</div><span class='doc-field'>$field</span></div></div>";
                echo "<div class='doc-spec'>$spec" . ($deg ? " · <span class='muted'>$deg</span>" : "") . "</div>";
                if ($hist) echo "<div class='doc-hist'>$hist</div>";
                echo "<div class='doc-meta'>🗓 $sched<br>📍 $loc</div>";
                echo "<div class='doc-stats'><span class='doc-count'>👥 <strong>$contacts</strong> connected</span>";
                echo $rc > 0 ? "<span class='doc-rating'>" . doc_stars($avg) . " <strong>$avg</strong> <span class='muted'>($rc)</span></span>" : "<span class='muted' style='font-size:.8rem;'>No reviews yet</span>";
                echo "</div>";

                $rv = $conn->query("SELECT dr.rating, dr.comment, u.user_name FROM doctor_reviews dr LEFT JOIN users u ON dr.user_id=u.user_id WHERE dr.doctor_id=$id ORDER BY dr.created_at DESC LIMIT 2");
                if ($rv && $rv->num_rows > 0) {
                    echo "<div class='doc-reviews'>";
                    while ($r = $rv->fetch_assoc()) echo "<div class='doc-rev'>" . doc_stars($r['rating']) . " <span>" . htmlspecialchars($r['comment']) . "</span></div>";
                    echo "</div>";
                }

                echo "<div class='doc-actions'>";
                if (!$uid) {
                    echo "<span class='muted' style='font-size:.85rem;'><a href='login.php'>Log in</a> to connect</span>";
                } elseif ((int) $p['mine'] > 0) {
                    echo "<span class='doc-connected'>✓ Connected</span>";
                    echo "<details class='doc-review-form'><summary>Leave a review</summary>
                            <form method='post'>
                              <input type='hidden' name='doctor_id' value='$id'>
                              <label>Rating</label>
                              <select name='rating'><option value='5'>★★★★★</option><option value='4'>★★★★</option><option value='3'>★★★</option><option value='2'>★★</option><option value='1'>★</option></select>
                              <textarea name='comment' rows='2' placeholder='How did they help you?' required></textarea>
                              <button name='add_doctor_review'>Post review</button>
                            </form></details>";
                } else {
                    echo "<form method='post'><input type='hidden' name='support_type' value='psychiatrist'><input type='hidden' name='psychiatrist_id' value='$id'><button type='submit'>Connect</button></form>";
                }
                echo "</div></div>";
            }
        } else {
            echo "<p class='muted'>No specialists available yet.</p>";
        }
        echo '</div>';
    } else {
        echo "<p class='error'>Directory unavailable while the database connection is down.</p>";
    }
    ?>
</div>

</div>
<script src="assets/app.js"></script>
</body>
</html>
