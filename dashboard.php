<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (($_SESSION['role'] ?? '') === 'partner') { header("Location: partner.php"); exit(); }

$uid = (int) $_SESSION['user_id'];

// --- Handle AJAX request for reminders ---
if (isset($_GET['action']) && $_GET['action'] === 'check_reminders') {
    $res = $conn->query("SELECT * FROM reminders WHERE patient_id=$uid AND is_sent=0 AND date_time <= NOW()");
    $reminders = [];
    while ($r = $res->fetch_assoc()) {
        $reminders[] = $r;
        // Mark reminder as sent
        $conn->query("UPDATE reminders SET is_sent=1 WHERE reminder_id=" . (int)$r['reminder_id']);
    }
    header('Content-Type: application/json');
    echo json_encode($reminders);
    exit();
}

// ✅ Fetch user info safely (check if unique_code exists)
$colCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'unique_code'");
if ($colCheck->num_rows > 0) {
    $user = $conn->query("SELECT full_name, unique_code FROM users WHERE user_id=$uid")->fetch_assoc();
} else {
    $user = $conn->query("SELECT full_name FROM users WHERE user_id=$uid")->fetch_assoc();
    $user['unique_code'] = "U" . str_pad($uid, 4, '0', STR_PAD_LEFT); // fallback ID
}

// Month/year navigation
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$prevMonth = $month - 1; $prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }

$nextMonth = $month + 1; $nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

// Fetch all cycles
$cyclesRes = $conn->query("SELECT * FROM cycles WHERE patient_id=$uid ORDER BY start_date ASC");

// Arrays for coloring
$periodDays = [];
$ovulationDays = [];
$predictionDays = [];

$lastCycle = null;
$cycleLengths = [];

// Process past cycles
while ($c = $cyclesRes->fetch_assoc()) {
    $start = $c['start_date'];
    $end = $c['end_date'];

    // Store period days
    if ($start && $end) {
        $dt = new DateTime($start);
        $endDt = new DateTime($end);
        while ($dt <= $endDt) {
            $periodDays[] = $dt->format('Y-m-d');
            $dt->modify('+1 day');
        }

        // Ovulation = end_date + 14 days for past months
        $ovDate = new DateTime($end);
        $ovDate->modify('+14 days');
        if ((int)$ovDate->format('Y') < date('Y') || ((int)$ovDate->format('Y') == date('Y') && (int)$ovDate->format('m') < date('m'))) {
            $ovulationDays[] = $ovDate->format('Y-m-d');
        }
    }

    // Calculate cycle lengths
    if ($lastCycle) {
        $len = (strtotime($start) - strtotime($lastCycle['start_date'])) / 86400;
        $cycleLengths[] = $len;
    }

    $lastCycle = $c;
}

// Average cycle length (default 28)
$avgCycle = count($cycleLengths) ? round(array_sum($cycleLengths)/count($cycleLengths)) : 28;

// Predicted period for current month if last cycle exists
if ($lastCycle && $lastCycle['start_date']) {
    $predStart = new DateTime($lastCycle['start_date']);
    $predStart->modify("+$avgCycle days");
    $predEnd = clone $predStart;
    $predEnd->modify('+4 days'); // assume 5-day period

    $dt = clone $predStart;
    while ($dt <= $predEnd) {
        if ((int)$dt->format('m') === $month && (int)$dt->format('Y') === $year) {
            $predictionDays[] = $dt->format('Y-m-d');
        }
        $dt->modify('+1 day');
    }
}

// ---- Insight stats ----
$today_dt   = new DateTime(date('Y-m-d'));
$cycleDay   = null;
$daysToNext = null;
if ($lastCycle && $lastCycle['start_date']) {
    $lastStart = new DateTime($lastCycle['start_date']);
    if ($lastStart <= $today_dt) {
        $cycleDay = $lastStart->diff($today_dt)->days + 1;
    }
}
if (isset($predStart) && $predStart >= $today_dt) {
    $daysToNext = $today_dt->diff($predStart)->days;
}
$symCount = 0;
if ($r = $conn->query("SELECT COUNT(*) AS c FROM symptom_log WHERE patient_id=$uid")) {
    $symCount = (int)$r->fetch_assoc()['c'];
}
$recentLengths = array_slice(array_map('intval', $cycleLengths), -6);

// Cycle phase (for tailored productivity picks)
$periodLen = 5;
if ($pr = $conn->query("SELECT AVG(DATEDIFF(end_date,start_date)+1) a FROM cycles WHERE patient_id=$uid AND end_date IS NOT NULL")) {
    $prr = $pr->fetch_assoc();
    if (!empty($prr['a'])) $periodLen = (int) round($prr['a']);
}
$phase = pt_phase($cycleDay, $avgCycle, $periodLen);
$prodPicks = pt_productivity($phase);

// Calendar setup
$firstDay = new DateTime("$year-$month-01");
$daysInMonth = (int)$firstDay->format('t');
$startDay = (int)$firstDay->format('N'); // 1=Mon,7=Sun
$prevMonthDays = (int)date('t', mktime(0,0,0,$prevMonth,1,$prevYear));
$daysFromPrevMonth = $startDay - 1;
$totalCellsUsed = $daysFromPrevMonth + $daysInMonth;
$weeksNeeded = ceil($totalCellsUsed / 7);
$totalCells = $weeksNeeded * 7;
$daysFromNextMonth = $totalCells - $totalCellsUsed;

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
<div class="welcome-msg">
  Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!<br>
  <div class="user-id" style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
    <span>Share this ID with a partner to let them follow your calendar:</span>
    <span class="id-badge">🆔 <?php echo htmlspecialchars($user['unique_code']); ?></span>
    <button type="button" class="btn btn-sm btn-ghost"
      onclick="navigator.clipboard&&navigator.clipboard.writeText('<?php echo htmlspecialchars($user['unique_code']); ?>').then(function(){window.showToast&&window.showToast('Copied','Your ID is on the clipboard.');})">Copy</button>
  </div>
</div>

<!-- ===== Insight cards ===== -->
<div class="insights">
  <div class="insight-card">
    <div class="ic-label">Cycle day</div>
    <div class="ic-value grad"><?php echo $cycleDay !== null ? $cycleDay : '—'; ?></div>
    <div class="ic-sub">since last period</div>
  </div>
  <div class="insight-card">
    <div class="ic-label">Next period</div>
    <div class="ic-value"><?php echo $daysToNext !== null ? $daysToNext : '—'; ?></div>
    <div class="ic-sub"><?php echo $daysToNext !== null ? 'days to go' : 'log more cycles'; ?></div>
  </div>
  <div class="insight-card">
    <div class="ic-label">Avg cycle</div>
    <div class="ic-value"><?php echo (int)$avgCycle; ?></div>
    <div class="ic-sub">days</div>
  </div>
  <div class="insight-card">
    <div class="ic-label">Symptoms logged</div>
    <div class="ic-value"><?php echo $symCount; ?></div>
    <div class="ic-sub">entries</div>
  </div>
</div>

<?php if (!empty($recentLengths)):
    $maxLen = max($recentLengths); $maxLen = $maxLen > 0 ? $maxLen : 1; ?>
<div class="insight-card chart-card" style="margin-bottom:1.4rem;">
  <h3>Cycle length history</h3>
  <div class="mini-chart">
    <?php foreach ($recentLengths as $len): $h = max(8, round(($len / $maxLen) * 80)); ?>
      <div class="bar-wrap">
        <div class="bar" style="height:<?php echo $h; ?>px;" title="<?php echo $len; ?> days"></div>
        <div class="bar-label"><?php echo $len; ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- ===== Productivity picks for this phase ===== -->
<div class="insight-card prod-card" style="margin-bottom:1.4rem;">
  <div class="prod-head">
    <span class="prod-emoji"><?php echo $prodPicks[0]; ?></span>
    <h3><?php echo htmlspecialchars($prodPicks[1]); ?></h3>
  </div>
  <p class="muted" style="margin-top:0;">Tailored to your <strong><?php echo $phase; ?></strong> phase. The phase picks <strong>refresh every day</strong>; add your own tasks below — they stay until you remove them. 🌸</p>
  <ul class="todo-list" id="todoList">
    <?php $today = date('Y-m-d'); foreach ($prodPicks[2] as $i => $t): ?>
      <li><label><input type="checkbox" class="todo-check" data-key="pt-todo:<?php echo $today . ':' . $phase . ':' . $i; ?>"> <span><?php echo htmlspecialchars($t); ?></span></label></li>
    <?php endforeach; ?>
  </ul>
  <form class="todo-add" id="todoAddForm">
    <input type="text" id="todoAddInput" placeholder="Add your own task…" maxlength="120" aria-label="Add your own task">
    <button type="submit" class="btn-sm">Add</button>
  </form>
</div>

<div class="calendar-header">
  <div class="month-year"><?php echo date('F Y', mktime(0,0,0,$month,1,$year)); ?></div>
  <div class="calendar-nav">
    <a href="?month=<?php echo $prevMonth;?>&year=<?php echo $prevYear;?>" class="nav-btn">← Previous</a>
    <a href="dashboard.php" class="nav-btn">Today</a>
    <a href="?month=<?php echo $nextMonth;?>&year=<?php echo $nextYear;?>" class="nav-btn">Next →</a>
  </div>
</div>

<div class="calendar">
<?php
foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d) {
    echo "<div class='day-name'>$d</div>";
}

// Previous month
for ($i=$daysFromPrevMonth;$i>=1;$i--) {
    $day = $prevMonthDays-$i+1;
    $dateStr = sprintf("%04d-%02d-%02d",$prevYear,$prevMonth,$day);
    $classes = ['day','other-month'];
    if($dateStr==$today) $classes[]='today';
    if(in_array($dateStr,$periodDays)) $classes[]='period';
    echo "<div class='".implode(' ',$classes)."'><span>$day</span></div>";
}

// Current month
for ($day=1;$day<=$daysInMonth;$day++) {
    $dateStr = sprintf("%04d-%02d-%02d",$year,$month,$day);
    $classes = ['day','current-month'];
    if($dateStr==$today) $classes[]='today';
    if(in_array($dateStr,$periodDays)) $classes[]='period';
    if(in_array($dateStr,$ovulationDays)) $classes[]='ovulation';
    if(in_array($dateStr,$predictionDays)) $classes[]='prediction';
    echo "<div class='".implode(' ',$classes)."'><span>$day</span></div>";
}

// Next month
for ($day=1;$day<=$daysFromNextMonth;$day++) {
    $dateStr = sprintf("%04d-%02d-%02d",$nextYear,$nextMonth,$day);
    $classes = ['day','other-month'];
    if($dateStr==$today) $classes[]='today';
    echo "<div class='".implode(' ',$classes)."'><span>$day</span></div>";
}
?>
</div>

<div class="legend">
  <div class="period">Period Days</div>
  <div class="ovulation">Ovulation Days</div>
  <div class="prediction">Predicted Period</div>
</div>
</div>

<script src="assets/app.js"></script>
<!-- Reminders are now checked app-wide (with a chime) from assets/app.js -->
</body>
</html>
