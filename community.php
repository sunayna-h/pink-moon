<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = (int) $_SESSION['user_id'];
$msg = "";

$meRow  = $conn->query("SELECT user_name, full_name FROM users WHERE user_id=$uid")->fetch_assoc();
$meName = $meRow ? ($meRow['full_name'] ?: $meRow['user_name']) : 'Someone';

/* ---------- helpers ---------- */
function pt_notify($conn, $userId, $actorId, $type, $message, $refId = null) {
    $userId = (int) $userId; $actorId = (int) $actorId;
    if ($userId <= 0 || $userId === $actorId) return;      // never notify yourself
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, actor_id, type, message, ref_id) VALUES (?,?,?,?,?)");
    $stmt->bind_param("iissi", $userId, $actorId, $type, $message, $refId);
    $stmt->execute(); $stmt->close();
}
function post_owner($conn, $pid) {
    $row = $conn->query("SELECT user_id FROM community_posts WHERE post_id=" . (int)$pid)->fetch_assoc();
    return $row ? (int) $row['user_id'] : 0;
}
function handle_post_image($uid, &$err) {
    if (!isset($_FILES['post_image']) || $_FILES['post_image']['size'] <= 0) return null;
    $f = $_FILES['post_image'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $err = "That photo is a little too large. It's normally shrunk automatically — please try again or pick a smaller one."; return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = "Sorry, the photo couldn't be uploaded."; return null; }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !isset($allowed[$info['mime']])) { $err = "Photo must be a JPG, PNG or WEBP image."; return null; }
    @mkdir(__DIR__ . '/uploads/posts', 0775, true);
    $fn = 'p' . $uid . '_' . time() . '_' . mt_rand(100, 999) . '.' . $allowed[$info['mime']];
    if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/posts/' . $fn)) return 'uploads/posts/' . $fn;
    $err = "Couldn't save the photo — please try again."; return null;
}
function render_comment($c, $uid) {
    $cby = $c['anonymous_flag'] ? 'Anonymous' : htmlspecialchars($c['user_name']);
    $cav = $c['anonymous_flag'] ? pt_avatar('e:🕶️', '?', 28) : pt_avatar($c['avatar'], $c['user_name'], 28);
    ob_start(); ?>
<div class="fp-comment"><?php echo $cav; ?><div class="fp-c-bubble"><div class="fp-c-name"><?php echo $cby; ?><?php if ($c['user_id'] == $uid && !$c['anonymous_flag']) echo ' <span class="you-tag">you</span>'; ?></div><div class="fp-c-text"><?php echo htmlspecialchars($c['content']); ?></div><div class="fp-c-time"><?php echo pt_ago($c['comment_date']); ?><?php if (!empty($c['edited_at'])) echo ' · <span class="edited-lbl">edited</span>'; ?><?php if ($c['user_id'] == $uid): ?> · <button type="button" class="fp-c-edit-btn">Edit</button><?php endif; ?></div><?php if ($c['user_id'] == $uid): ?><form method="post" class="fp-c-edit-form" hidden><input type="hidden" name="comment_id" value="<?php echo (int)$c['comment_id']; ?>"><textarea name="content" rows="2" required><?php echo htmlspecialchars($c['content']); ?></textarea><div class="fp-edit-actions"><button type="submit" name="edit_comment" class="btn-sm">Save</button><button type="button" class="btn-sm btn-ghost fp-c-edit-cancel">Cancel</button></div></form><?php endif; ?></div></div>
<?php return ob_get_clean();
}
function render_post($conn, $r, $uid) {
    $pid = (int) $r['post_id'];
    $by = $r['anonymous_flag'] ? 'Anonymous' : htmlspecialchars($r['user_name']);
    $av = $r['anonymous_flag'] ? pt_avatar('e:🕶️', '?', 42) : pt_avatar($r['avatar'], $r['user_name'], 42);
    ob_start(); ?>
    <article class="feed-post" id="post-<?php echo $pid; ?>">
      <div class="fp-head">
        <?php echo $av; ?>
        <div class="fp-id"><div class="fp-name"><?php echo $by; ?><?php if ($r['user_id'] == $uid && !$r['anonymous_flag']) echo ' <span class="you-tag">you</span>'; ?></div><div class="fp-time"><?php echo pt_ago($r['post_date']); ?><?php if (!empty($r['edited_at'])) echo ' · <span class="edited-lbl">edited</span>'; ?></div></div>
        <?php if ($r['user_id'] == $uid): ?>
          <div class="fp-owner">
            <button type="button" class="fp-edit-btn" aria-label="Edit post">✎</button>
            <form method="post" class="fp-del">
              <input type="hidden" name="post_id" value="<?php echo $pid; ?>">
              <button name="delete_post" class="fp-del-btn" aria-label="Delete">✕</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
      <?php if (trim($r['content']) !== ''): ?><div class="fp-content"><?php echo nl2br(htmlspecialchars($r['content'])); ?></div><?php endif; ?>
      <?php if ($r['user_id'] == $uid): ?>
      <form method="post" class="fp-edit-form" hidden>
        <input type="hidden" name="post_id" value="<?php echo $pid; ?>">
        <textarea name="content" rows="3" required><?php echo htmlspecialchars($r['content']); ?></textarea>
        <div class="fp-edit-actions">
          <button type="submit" name="edit_post" class="btn-sm">Save changes</button>
          <button type="button" class="btn-sm btn-ghost fp-edit-cancel">Cancel</button>
        </div>
      </form>
      <?php endif; ?>
      <?php if (!empty($r['image'])): ?><img class="fp-image" src="<?php echo htmlspecialchars($r['image']); ?>" alt="post photo" loading="lazy"><?php endif; ?>
      <div class="fp-actions">
        <button class="like-btn<?php echo $r['liked'] ? ' on' : ''; ?>" data-post="<?php echo $pid; ?>">
          <span class="heart">♥</span> <span class="like-count"><?php echo (int) $r['likes']; ?></span> <span class="a-lbl">Like</span>
        </button>
        <button class="cmt-toggle" data-post="<?php echo $pid; ?>">💬 <span class="cmt-count"><?php echo (int) $r['comment_count']; ?></span> <span class="a-lbl">Comment</span></button>
      </div>
      <div class="fp-comments" id="cmts-<?php echo $pid; ?>">
        <?php
        $cs = $conn->query("SELECT cc.*, u.user_name, u.avatar FROM community_comments cc JOIN users u ON cc.user_id=u.user_id WHERE cc.post_id=$pid ORDER BY cc.comment_date ASC");
        while ($cc = $cs->fetch_assoc()) echo render_comment($cc, $uid);
        ?>
        <form method="post" class="fp-comment-form">
          <input type="hidden" name="post_id" value="<?php echo $pid; ?>">
          <textarea name="comment_content" data-emoji rows="1" placeholder="Write a kind comment…" required></textarea>
          <div class="fp-cf-row"><label class="anon-toggle"><input type="checkbox" name="anonymous" checked> Anon</label><button name="add_comment">Reply</button></div>
        </form>
      </div>
    </article>
<?php return ob_get_clean();
}

/* ---------- AJAX: toggle like (notifies owner on a new like) ---------- */
if (isset($_GET['api']) && $_GET['api'] === 'like' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $pid = (int) ($_POST['post_id'] ?? 0);
    $was = $conn->query("SELECT 1 FROM community_likes WHERE post_id=$pid AND user_id=$uid")->num_rows > 0;
    if ($was) $conn->query("DELETE FROM community_likes WHERE post_id=$pid AND user_id=$uid");
    else      $conn->query("INSERT IGNORE INTO community_likes (post_id,user_id) VALUES ($pid,$uid)");
    $liked = !$was;
    if ($liked) {
        $owner = post_owner($conn, $pid);
        if ($owner && $owner !== $uid) {
            $dup = $conn->query("SELECT 1 FROM notifications WHERE user_id=$owner AND actor_id=$uid AND type='like' AND ref_id=$pid")->num_rows > 0;
            if (!$dup) pt_notify($conn, $owner, $uid, 'like', "$meName liked your post.", $pid);
        }
    }
    $c = (int) $conn->query("SELECT COUNT(*) c FROM community_likes WHERE post_id=$pid")->fetch_assoc()['c'];
    echo json_encode(['count' => $c, 'liked' => $liked]); exit;
}

/* ---------- AJAX: add comment (notifies owner, returns HTML) ---------- */
if (isset($_GET['api']) && $_GET['api'] === 'comment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $pid = (int) ($_POST['post_id'] ?? 0);
    $content = trim($_POST['comment_content'] ?? '');
    $anon = isset($_POST['anonymous']) ? 1 : 0;
    if ($content === '' || !post_owner($conn, $pid)) { echo json_encode(['ok' => false]); exit; }
    $stmt = $conn->prepare("INSERT INTO community_comments (post_id,user_id,content,anonymous_flag) VALUES (?,?,?,?)");
    $stmt->bind_param("iisi", $pid, $uid, $content, $anon); $stmt->execute();
    $cid = $stmt->insert_id; $stmt->close();
    $owner = post_owner($conn, $pid);
    $who = $anon ? 'Someone' : $meName;
    pt_notify($conn, $owner, $uid, 'comment', "$who commented on your post.", $pid);
    $row = $conn->query("SELECT cc.*, u.user_name, u.avatar FROM community_comments cc JOIN users u ON cc.user_id=u.user_id WHERE cc.comment_id=$cid")->fetch_assoc();
    $count = (int) $conn->query("SELECT COUNT(*) c FROM community_comments WHERE post_id=$pid")->fetch_assoc()['c'];
    echo json_encode(['ok' => true, 'html' => render_comment($row, $uid), 'count' => $count]); exit;
}

/* ---------- AJAX: new post (returns HTML) ---------- */
if (isset($_GET['api']) && $_GET['api'] === 'post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $content = trim($_POST['content'] ?? '');
    $anon = isset($_POST['anonymous']) ? 1 : 0;
    $err = null;
    $imgPath = handle_post_image($uid, $err);
    if ($err) { echo json_encode(['ok' => false, 'error' => $err]); exit; }
    if ($content === '' && !$imgPath) { echo json_encode(['ok' => false, 'error' => 'Write something or add a photo first.']); exit; }
    $stmt = $conn->prepare("INSERT INTO community_posts (user_id,content,anonymous_flag,image) VALUES (?,?,?,?)");
    $stmt->bind_param("isis", $uid, $content, $anon, $imgPath); $stmt->execute();
    $nid = $stmt->insert_id; $stmt->close();
    $row = $conn->query("SELECT cp.*, u.user_name, u.avatar, 0 AS likes, 0 AS liked, 0 AS comment_count FROM community_posts cp JOIN users u ON cp.user_id=u.user_id WHERE cp.post_id=$nid")->fetch_assoc();
    echo json_encode(['ok' => true, 'html' => render_post($conn, $row, $uid)]); exit;
}

/* ---------- AJAX: delete own post ---------- */
if (isset($_GET['api']) && $_GET['api'] === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $pid = (int) ($_POST['post_id'] ?? 0);
    $conn->query("DELETE FROM community_posts WHERE post_id=$pid AND user_id=$uid");
    echo json_encode(['ok' => true]); exit;
}

/* ---------- Non-JS fallbacks (full page POST) ---------- */
if (isset($_POST['add_post'])) {
    $content = trim($_POST['content'] ?? '');
    $anon = isset($_POST['anonymous']) ? 1 : 0;
    $err = null; $imgPath = handle_post_image($uid, $err);
    if ($err) { $msg = $err; }
    elseif ($content !== '' || $imgPath) {
        $stmt = $conn->prepare("INSERT INTO community_posts (user_id,content,anonymous_flag,image) VALUES (?,?,?,?)");
        $stmt->bind_param("isis", $uid, $content, $anon, $imgPath); $stmt->execute(); $stmt->close();
        $msg = "Shared with your cycle buddies 💜";
    }
}
if (isset($_POST['edit_post'])) {
    $pid = (int) $_POST['post_id']; $newc = trim($_POST['content'] ?? '');
    if ($newc !== '') {
        $stmt = $conn->prepare("UPDATE community_posts SET content=?, edited_at=NOW() WHERE post_id=? AND user_id=?");
        $stmt->bind_param("sii", $newc, $pid, $uid); $stmt->execute(); $stmt->close(); $msg = "Post updated.";
    }
}
if (isset($_POST['edit_comment'])) {
    $cid = (int) $_POST['comment_id']; $newc = trim($_POST['content'] ?? '');
    if ($newc !== '') {
        $stmt = $conn->prepare("UPDATE community_comments SET content=?, edited_at=NOW() WHERE comment_id=? AND user_id=?");
        $stmt->bind_param("sii", $newc, $cid, $uid); $stmt->execute(); $stmt->close(); $msg = "Comment updated.";
    }
}
if (isset($_POST['delete_post'])) {
    $pid = (int) $_POST['post_id'];
    $conn->query("DELETE FROM community_posts WHERE post_id=$pid AND user_id=$uid");
    $msg = "Post deleted.";
}
if (isset($_POST['add_comment'])) {
    $pid = (int) $_POST['post_id']; $content = trim($_POST['comment_content'] ?? ''); $anon = isset($_POST['anonymous']) ? 1 : 0;
    if ($content !== '' && post_owner($conn, $pid)) {
        $stmt = $conn->prepare("INSERT INTO community_comments (post_id,user_id,content,anonymous_flag) VALUES (?,?,?,?)");
        $stmt->bind_param("iisi", $pid, $uid, $content, $anon); $stmt->execute(); $stmt->close();
        $who = $anon ? 'Someone' : $meName;
        pt_notify($conn, post_owner($conn, $pid), $uid, 'comment', "$who commented on your post.", $pid);
        $msg = "Comment added.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Community · PeriodTracker</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container feed-wrap">
  <h2>Cycle Buddies 💗</h2>
  <p class="muted" style="margin-top:0;">A kind, anonymous-friendly space to share and support each other.</p>
  <?php if ($msg): ?><div class="success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <!-- Composer -->
  <div class="composer">
    <?php echo pt_avatar($_SESSION['avatar'] ?? null, $_SESSION['full_name'] ?? '', 42); ?>
    <form method="post" class="composer-form" enctype="multipart/form-data">
      <textarea name="content" data-emoji rows="2" placeholder="Share something with your cycle buddies…"></textarea>
      <div class="composer-actions">
        <label class="photo-btn" id="photoBtn">📷 Photo<input type="file" name="post_image" accept="image/png,image/jpeg,image/webp" data-compress hidden></label>
        <label class="anon-toggle"><input type="checkbox" name="anonymous" checked> Post anonymously</label>
        <button type="submit" name="add_post">Post</button>
      </div>
    </form>
  </div>

  <!-- Feed -->
  <?php
  $q = "SELECT cp.*, u.user_name, u.avatar,
          (SELECT COUNT(*) FROM community_likes l WHERE l.post_id=cp.post_id) AS likes,
          (SELECT COUNT(*) FROM community_likes l WHERE l.post_id=cp.post_id AND l.user_id=$uid) AS liked,
          (SELECT COUNT(*) FROM community_comments cc WHERE cc.post_id=cp.post_id) AS comment_count
        FROM community_posts cp JOIN users u ON cp.user_id=u.user_id
        ORDER BY cp.post_date DESC";
  $res = $conn->query($q);
  if ($res && $res->num_rows === 0) echo '<p class="muted" style="font-style:italic;">No posts yet — be the first to share something ✨</p>';
  while ($res && ($r = $res->fetch_assoc())) echo render_post($conn, $r, $uid);
  ?>
</div>

<script src="assets/app.js"></script>
<script>
(function () {
  var feed = document.querySelector(".feed-wrap");
  if (!feed) return;

  function heartFx(btn) { var h = btn.querySelector(".heart"); if (h) { h.classList.remove("pop"); void h.offsetWidth; h.classList.add("pop"); } }

  /* clicks — delegated, so newly inserted posts/comments work too */
  feed.addEventListener("click", function (e) {
    var like = e.target.closest(".like-btn");
    if (like) {
      var fd = new FormData(); fd.append("post_id", like.getAttribute("data-post"));
      fetch("community.php?api=like", { method: "POST", body: fd }).then(function (r) { return r.json(); }).then(function (d) {
        like.classList.toggle("on", d.liked);
        var lc = like.querySelector(".like-count"); if (lc) lc.textContent = d.count;
        heartFx(like);
      }).catch(function () {});
      return;
    }
    var ct = e.target.closest(".cmt-toggle");
    if (ct) { var box = document.getElementById("cmts-" + ct.getAttribute("data-post")); if (box) box.classList.toggle("open"); return; }
    var eb = e.target.closest(".fp-edit-btn");
    if (eb) { var p = eb.closest(".feed-post"); if (p) { p.classList.add("editing"); var t = p.querySelector(".fp-edit-form textarea"); if (t) t.focus(); } return; }
    var ecx = e.target.closest(".fp-edit-cancel");
    if (ecx) { var p2 = ecx.closest(".feed-post"); if (p2) p2.classList.remove("editing"); return; }
    var ceb = e.target.closest(".fp-c-edit-btn");
    if (ceb) { var c = ceb.closest(".fp-c-bubble"); if (c) { c.classList.add("editing"); var t2 = c.querySelector(".fp-c-edit-form textarea"); if (t2) t2.focus(); } return; }
    var cec = e.target.closest(".fp-c-edit-cancel");
    if (cec) { var c2 = cec.closest(".fp-c-bubble"); if (c2) c2.classList.remove("editing"); return; }
  });

  /* photo picker label */
  feed.addEventListener("change", function (e) {
    var fi = e.target;
    if (fi && fi.name === "post_image") {
      var pb = fi.closest(".photo-btn");
      if (pb) { var has = fi.files.length > 0; pb.classList.toggle("has", has); pb.childNodes[0].nodeValue = has ? "📷 " + fi.files[0].name.slice(0, 14) + "… " : "📷 Photo"; }
    }
  });

  /* delegated submits: new comment (AJAX) + delete (confirm + AJAX). Edits post normally. */
  feed.addEventListener("submit", function (e) {
    var form = e.target;

    if (form.classList.contains("fp-comment-form")) {
      e.preventDefault();
      var ta = form.querySelector('textarea[name="comment_content"]');
      if (!ta || !ta.value.trim()) return;
      var btn = form.querySelector('button[name="add_comment"]'); if (btn) btn.disabled = true;
      fetch("community.php?api=comment", { method: "POST", body: new FormData(form) })
        .then(function (r) { return r.json(); }).then(function (d) {
          if (btn) btn.disabled = false;
          if (d && d.ok && d.html) {
            var tmp = document.createElement("div"); tmp.innerHTML = d.html.trim();
            var node = tmp.firstElementChild;
            form.parentNode.insertBefore(node, form);
            ta.value = "";
            var art = form.closest(".feed-post");
            if (art) { var cc = art.querySelector(".cmt-count"); if (cc && d.count != null) cc.textContent = d.count; }
            var box = form.closest(".fp-comments"); if (box) box.classList.add("open");
          }
        }).catch(function () { if (btn) btn.disabled = false; });
      return;
    }

    if (form.classList.contains("fp-del")) {
      e.preventDefault();
      var doDel = function () {
        fetch("community.php?api=delete", { method: "POST", body: new FormData(form) })
          .then(function (r) { return r.json(); }).then(function (d) {
            if (d && d.ok) {
              var art = form.closest(".feed-post");
              if (art) { art.style.transition = "opacity .3s, transform .3s"; art.style.opacity = "0"; art.style.transform = "scale(.98)"; setTimeout(function () { art.remove(); }, 300); }
            }
          }).catch(function () {});
      };
      if (window.ptConfirm) window.ptConfirm({ title: "Delete this post?", message: "This permanently removes your post and its comments. This can't be undone.", okText: "Delete", danger: true }, doDel);
      else if (confirm("Delete this post?")) doDel();
      return;
    }
  });

  /* new post (composer) — AJAX so the page stays where it is */
  var composer = document.querySelector(".composer-form");
  if (composer) {
    composer.addEventListener("submit", function (e) {
      e.preventDefault();
      var ta = composer.querySelector('textarea[name="content"]');
      var fi = composer.querySelector('input[name="post_image"]');
      var hasText = ta && ta.value.trim();
      var hasFile = fi && fi.files && fi.files.length > 0;
      if (!hasText && !hasFile) return;
      var btn = composer.querySelector('button[name="add_post"]'); if (btn) btn.disabled = true;
      fetch("community.php?api=post", { method: "POST", body: new FormData(composer) })
        .then(function (r) { return r.json(); }).then(function (d) {
          if (btn) btn.disabled = false;
          if (d && d.ok && d.html) {
            var tmp = document.createElement("div"); tmp.innerHTML = d.html.trim();
            var node = tmp.firstElementChild;
            var box = document.querySelector(".composer");
            if (box && box.parentNode) box.parentNode.insertBefore(node, box.nextSibling);
            composer.reset();
            var lbl = document.getElementById("photoBtn"); if (lbl) { lbl.classList.remove("has"); lbl.childNodes[0].nodeValue = "📷 Photo"; }
            if (window.showToast) window.showToast("Posted 💜", "Shared with your cycle buddies.");
          } else if (d && d.error) {
            if (window.showToast) window.showToast("Couldn't post", d.error); else alert(d.error);
          }
        }).catch(function () { if (btn) btn.disabled = false; });
    });
  }
})();
</script>
</body>
</html>
