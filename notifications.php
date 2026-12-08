<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = (int) $_SESSION['user_id'];
$msg = "";

$me = $conn->query("SELECT full_name, user_name FROM users WHERE user_id=$uid")->fetch_assoc();
$myName = $me['full_name'] ?: $me['user_name'];

function notify($conn, $userId, $actorId, $type, $message, $refId = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, actor_id, type, message, ref_id) VALUES (?,?,?,?,?)");
    $stmt->bind_param("iissi", $userId, $actorId, $type, $message, $refId);
    $stmt->execute(); $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['respond'])) {
        $partnerId = (int) $_POST['partner_id'];
        $decision  = $_POST['decision'] === 'approve' ? 'approved' : 'declined';

        $up = $conn->prepare("UPDATE partner_links SET status=?, responded_at=NOW() WHERE partner_id=? AND patient_id=? AND status='pending'");
        $up->bind_param("sii", $decision, $partnerId, $uid); $up->execute();
        $changed = $up->affected_rows; $up->close();

        if ($changed > 0) {
            if ($decision === 'approved') {
                notify($conn, $partnerId, $uid, 'pair_approved', "$myName approved your request — you can now see their period calendar.");
                $msg = "Approved. This partner can now see only your period calendar.";
            } else {
                notify($conn, $partnerId, $uid, 'pair_declined', "$myName declined your pairing request.");
                $msg = "Request declined.";
            }
            $mr = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND actor_id=? AND type='pair_request'");
            $mr->bind_param("ii", $uid, $partnerId); $mr->execute(); $mr->close();
        } else {
            $msg = "That request is no longer pending.";
        }
    }
    if (isset($_POST['mark_all'])) {
        $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");
        $msg = "All caught up.";
    }
}

$notifs = [];
$stmt = $conn->prepare("
    SELECT n.notif_id, n.actor_id, n.type, n.message, n.ref_id, n.is_read, n.created_at, pl.status AS link_status
    FROM notifications n
    LEFT JOIN partner_links pl ON pl.partner_id = n.actor_id AND pl.patient_id = n.user_id
    WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT 100");
$stmt->bind_param("i", $uid); $stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $notifs[] = $r;
$stmt->close();

$icons = ['pair_request' => '🤝', 'pair_approved' => '💚', 'pair_declined' => '🙏', 'comment' => '💬', 'like' => '💗', 'info' => '🔔'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Notifications · PeriodTracker</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
    <h2 style="margin:0;">Notifications</h2>
    <?php if (count($notifs)): ?>
      <form method="post"><button name="mark_all" class="btn btn-sm btn-ghost" type="submit">Mark all as read</button></form>
    <?php endif; ?>
  </div>

  <?php if ($msg): ?><div class="success" style="margin-top:1rem;"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <?php if (!count($notifs)): ?>
    <p class="muted" style="margin-top:1rem; font-style:italic;">Nothing here yet. Likes, comments and pairing requests will show up here.</p>
  <?php else: ?>
    <div class="notif-list">
      <?php foreach ($notifs as $n):
        $actionable = ($n['type'] === 'pair_request' && $n['link_status'] === 'pending'); ?>
        <div class="notif-card<?php echo ((int)$n['is_read'] === 0 ? ' unread' : ''); ?>">
          <div class="notif-ic"><?php echo $icons[$n['type']] ?? '🔔'; ?></div>
          <div class="notif-body">
            <?php $deep = (in_array($n['type'], ['comment','like']) && !empty($n['ref_id'])) ? 'community.php#post-' . (int)$n['ref_id'] : null; ?>
            <div class="notif-msg"><?php if ($deep): ?><a href="<?php echo $deep; ?>"><?php echo htmlspecialchars($n['message']); ?></a><?php else: ?><?php echo htmlspecialchars($n['message']); ?><?php endif; ?></div>
            <div class="notif-time"><?php echo pt_ago($n['created_at']); ?></div>
            <?php if ($actionable): ?>
              <div class="notif-actions">
                <form method="post" style="display:inline;">
                  <input type="hidden" name="partner_id" value="<?php echo (int)$n['actor_id']; ?>">
                  <input type="hidden" name="decision" value="approve">
                  <button name="respond" class="btn btn-sm" type="submit">✓ Approve</button>
                </form>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="partner_id" value="<?php echo (int)$n['actor_id']; ?>">
                  <input type="hidden" name="decision" value="decline">
                  <button name="respond" class="btn btn-sm btn-ghost" type="submit">Decline</button>
                </form>
              </div>
              <p class="muted" style="font-size:0.8rem; margin:0.4rem 0 0;">If you approve, they'll see <strong>only</strong> your period calendar — no symptoms, moods, community or anything else.</p>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script src="assets/app.js"></script>
</body>
</html>
