<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();

// Only partners allowed
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'partner') {
    header("Location: login.php");
    exit();
}

$partner_id = (int) $_SESSION['user_id'];
$msg = ""; $msgClass = "success";

$pInfo = $conn->query("SELECT full_name, user_name FROM users WHERE user_id=$partner_id")->fetch_assoc();
$partnerName = $pInfo['full_name'] ?: $pInfo['user_name'];

function notify($conn, $userId, $actorId, $type, $message, $refId = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, actor_id, type, message, ref_id) VALUES (?,?,?,?,?)");
    $stmt->bind_param("iissi", $userId, $actorId, $type, $message, $refId);
    $stmt->execute();
    $stmt->close();
}

/* ---------------- Actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['pair_code'])) {
        $code = strtoupper(trim($_POST['pair_code']));
        $stmt = $conn->prepare("SELECT user_id, full_name, user_name FROM users WHERE unique_code=? AND role='user'");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $target = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$target) {
            $msg = "No user found with ID “" . htmlspecialchars($code) . "”. Ask them for the exact ID on their dashboard.";
            $msgClass = "error";
        } else {
            $patient_id = (int) $target['user_id'];
            $chk = $conn->prepare("SELECT status FROM partner_links WHERE partner_id=? AND patient_id=?");
            $chk->bind_param("ii", $partner_id, $patient_id);
            $chk->execute();
            $existing = $chk->get_result()->fetch_assoc();
            $chk->close();

            if ($existing) {
                if ($existing['status'] === 'pending')      { $msg = "You already have a pending request with " . htmlspecialchars($target['full_name']) . "."; $msgClass = "warning"; }
                elseif ($existing['status'] === 'approved') { $msg = "You're already connected with " . htmlspecialchars($target['full_name']) . "."; $msgClass = "warning"; }
                else {
                    $up = $conn->prepare("UPDATE partner_links SET status='pending', created_at=NOW(), responded_at=NULL WHERE partner_id=? AND patient_id=?");
                    $up->bind_param("ii", $partner_id, $patient_id); $up->execute(); $up->close();
                    notify($conn, $patient_id, $partner_id, 'pair_request', "$partnerName would like to follow your period calendar.", null);
                    $msg = "Request re-sent to " . htmlspecialchars($target['full_name']) . ".";
                }
            } else {
                $ins = $conn->prepare("INSERT INTO partner_links (partner_id, patient_id, status) VALUES (?,?, 'pending')");
                $ins->bind_param("ii", $partner_id, $patient_id); $ins->execute();
                $linkId = $ins->insert_id; $ins->close();
                notify($conn, $patient_id, $partner_id, 'pair_request', "$partnerName would like to follow your period calendar.", $linkId);
                $msg = "Request sent to " . htmlspecialchars($target['full_name']) . ". They'll get a notification to approve — you'll see their calendar once they say yes.";
            }
        }
    }

    if (isset($_POST['remove_link'])) {
        $pid = (int) $_POST['patient_id'];
        $del = $conn->prepare("DELETE FROM partner_links WHERE partner_id=? AND patient_id=?");
        $del->bind_param("ii", $partner_id, $pid); $del->execute(); $del->close();
        $msg = "Connection removed.";
    }
}

/* ---------------- Linked users ---------------- */
$links = ['approved' => [], 'pending' => [], 'declined' => []];
$lstmt = $conn->prepare("
    SELECT pl.patient_id, pl.status, u.full_name, u.user_name, u.unique_code
    FROM partner_links pl JOIN users u ON pl.patient_id = u.user_id
    WHERE pl.partner_id = ? ORDER BY pl.created_at DESC");
$lstmt->bind_param("i", $partner_id);
$lstmt->execute();
$lres = $lstmt->get_result();
while ($row = $lres->fetch_assoc()) $links[$row['status']][] = $row;
$lstmt->close();

/* ---------------- Which patient's calendar to show ---------------- */
$viewId = (int) ($_GET['view'] ?? 0);
if (!$viewId && count($links['approved']) === 1) $viewId = (int) $links['approved'][0]['patient_id'];
$viewName = ''; $canView = false;
foreach ($links['approved'] as $a) {
    if ((int)$a['patient_id'] === $viewId) { $canView = true; $viewName = $a['full_name'] ?: $a['user_name']; break; }
}

/* ---------------- Calendar data (only if approved) ---------------- */
$periodDays = $ovulationDays = $predictionDays = [];
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }
$prevMonth = $month - 1; $prevYear = $year; if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1; $nextYear = $year; if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

if ($canView) {
    $cstmt = $conn->prepare("SELECT start_date, end_date, cycle_length FROM cycles WHERE patient_id=? ORDER BY start_date ASC");
    $cstmt->bind_param("i", $viewId); $cstmt->execute();
    $cres = $cstmt->get_result();
    $lastCycle = null; $cycleLengths = [];
    while ($c = $cres->fetch_assoc()) {
        if (!empty($c['start_date']) && !empty($c['end_date'])) {
            $s = new DateTime($c['start_date']); $e = new DateTime($c['end_date']);
            while ($s <= $e) {
                if ((int)$s->format('m') === $month && (int)$s->format('Y') === $year) $periodDays[] = $s->format('Y-m-d');
                $s->modify('+1 day');
            }
        }
        if (!empty($c['start_date']) && !empty($c['cycle_length'])) {
            $ov = new DateTime($c['start_date']); $ov->modify('+' . ((int)$c['cycle_length'] - 14) . ' days');
            if ((int)$ov->format('m') === $month && (int)$ov->format('Y') === $year) $ovulationDays[] = $ov->format('Y-m-d');
        }
        if ($lastCycle) $cycleLengths[] = (strtotime($c['start_date']) - strtotime($lastCycle['start_date'])) / 86400;
        $lastCycle = $c;
    }
    $cstmt->close();
    $avgCycle = count($cycleLengths) ? round(array_sum($cycleLengths) / count($cycleLengths)) : 28;
    if ($lastCycle && $lastCycle['start_date']) {
        $ps = new DateTime($lastCycle['start_date']); $ps->modify("+$avgCycle days");
        $pe = clone $ps; $pe->modify('+4 days');
        for ($dt = clone $ps; $dt <= $pe; $dt->modify('+1 day')) {
            if ((int)$dt->format('m') === $month && (int)$dt->format('Y') === $year) $predictionDays[] = $dt->format('Y-m-d');
        }
    }
}

$firstDay = new DateTime("$year-$month-01");
$daysInMonth = (int)$firstDay->format('t');
$startDay = (int)$firstDay->format('N');
$prevMonthDays = (int)date('t', mktime(0,0,0,$prevMonth,1,$prevYear));
$daysFromPrevMonth = $startDay - 1;
$totalCellsUsed = $daysFromPrevMonth + $daysInMonth;
$totalCells = (int)(ceil($totalCellsUsed / 7) * 7);
$daysFromNextMonth = $totalCells - $totalCellsUsed;
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My View · PeriodTracker</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <div class="welcome-msg">
    Hi <?php echo htmlspecialchars($partnerName); ?> 👋
    <div class="user-id">As a partner, you can follow the <strong>period calendar</strong> of people who approve your request — nothing else.</div>
  </div>

  <?php if ($msg): ?><div class="<?php echo $msgClass; ?>"><?php echo $msg; ?></div><?php endif; ?>
  <?php if (isset($_GET['welcome'])): ?>
    <div class="warning">Welcome! To get started, enter the ID of the person you'd like to follow. They'll get a request, and once they approve, their period calendar appears here.</div>
  <?php endif; ?>

  <h3>Pair with someone</h3>
  <form method="post" style="display:flex; gap:0.6rem; flex-wrap:wrap; align-items:flex-end; max-width:520px;">
    <div style="flex:1; min-width:200px;">
      <label>Their user ID</label>
      <input type="text" name="pair_code" placeholder="e.g. PT-4F9A" required style="text-transform:uppercase; margin-bottom:0;">
    </div>
    <button type="submit">Send request</button>
  </form>
  <p class="muted" style="font-size:0.85rem;">The person can find this ID on their own dashboard. You can pair with as many people as you like.</p>

  <?php if (count($links['approved']) || count($links['pending']) || count($links['declined'])): ?>
    <h3>Your connections</h3>
    <div class="pair-grid">
      <?php foreach ($links['approved'] as $a): ?>
        <div class="pair-card<?php echo (int)$a['patient_id'] === $viewId ? ' active' : ''; ?>">
          <span class="pair-status approved">● Connected</span>
          <span class="pair-name"><?php echo htmlspecialchars($a['full_name'] ?: $a['user_name']); ?></span>
          <span class="pair-code"><?php echo htmlspecialchars($a['unique_code']); ?></span>
          <div style="display:flex; gap:0.4rem; margin-top:0.5rem;">
            <a class="btn btn-sm" href="?view=<?php echo (int)$a['patient_id']; ?>">View calendar</a>
            <form method="post" onsubmit="return confirm('Remove this connection?');">
              <input type="hidden" name="patient_id" value="<?php echo (int)$a['patient_id']; ?>">
              <button name="remove_link" class="btn btn-sm btn-ghost" type="submit">Remove</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
      <?php foreach ($links['pending'] as $a): ?>
        <div class="pair-card">
          <span class="pair-status pending">◐ Awaiting approval</span>
          <span class="pair-name"><?php echo htmlspecialchars($a['full_name'] ?: $a['user_name']); ?></span>
          <span class="pair-code"><?php echo htmlspecialchars($a['unique_code']); ?></span>
          <form method="post" style="margin-top:0.5rem;" onsubmit="return confirm('Cancel this request?');">
            <input type="hidden" name="patient_id" value="<?php echo (int)$a['patient_id']; ?>">
            <button name="remove_link" class="btn btn-sm btn-ghost" type="submit">Cancel request</button>
          </form>
        </div>
      <?php endforeach; ?>
      <?php foreach ($links['declined'] as $a): ?>
        <div class="pair-card">
          <span class="pair-status declined">○ Declined</span>
          <span class="pair-name"><?php echo htmlspecialchars($a['full_name'] ?: $a['user_name']); ?></span>
          <span class="pair-code"><?php echo htmlspecialchars($a['unique_code']); ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($viewId && !$canView): ?>
    <div class="warning">You can't view this calendar yet — the request isn't approved.</div>
  <?php elseif ($canView): ?>
    <h3><?php echo htmlspecialchars($viewName); ?>'s period calendar</h3>
    <div class="calendar-header">
      <div class="month-year"><?php echo date('F Y', mktime(0,0,0,$month,1,$year)); ?></div>
      <div class="calendar-nav">
        <a href="?view=<?php echo $viewId; ?>&month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>">← Previous</a>
        <a href="?view=<?php echo $viewId; ?>">Today</a>
        <a href="?view=<?php echo $viewId; ?>&month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>">Next →</a>
      </div>
    </div>
    <div class="calendar">
      <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d) echo "<div class='day-name'>$d</div>";
      for ($i = $daysFromPrevMonth; $i >= 1; $i--) { $day = $prevMonthDays - $i + 1; echo "<div class='day other-month'><span>$day</span></div>"; }
      for ($day = 1; $day <= $daysInMonth; $day++) {
          $dateStr = sprintf("%04d-%02d-%02d", $year, $month, $day);
          $classes = ['day','current-month'];
          if ($dateStr === $today) $classes[] = 'today';
          if (in_array($dateStr, $periodDays)) $classes[] = 'period';
          if (in_array($dateStr, $ovulationDays)) $classes[] = 'ovulation';
          if (in_array($dateStr, $predictionDays)) $classes[] = 'prediction';
          echo "<div class='" . implode(' ', $classes) . "'><span>$day</span></div>";
      }
      for ($day = 1; $day <= $daysFromNextMonth; $day++) echo "<div class='day other-month'><span>$day</span></div>";
      ?>
    </div>
    <div class="legend">
      <div class="period">Period Days</div>
      <div class="ovulation">Ovulation Days</div>
      <div class="prediction">Predicted Period</div>
    </div>
  <?php elseif (!count($links['approved'])): ?>
    <p class="muted" style="font-style:italic;">No calendars to show yet. Send a request above; once it's approved the period calendar appears right here.</p>
  <?php endif; ?>
</div>

<script src="assets/app.js"></script>
</body>
</html>
