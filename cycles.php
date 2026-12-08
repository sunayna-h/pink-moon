<?php
include 'DBconnect.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }

if (!isset($_SESSION['user_id'])) {
    echo "Login required.";
    exit;
}

$uid = intval($_SESSION['user_id']);

/* ------------------------
   validate date
------------------------ */
function valid_date($d) {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/* ------------------------
   Delete cycle
------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del = intval($_POST['delete_id']);
    $conn->query("DELETE FROM cycles WHERE cycle_id=$del AND patient_id=$uid");
    header("Location: cycles.php");
    exit;
}

/* ------------------------
   Saving multiple cycles
------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_cycles'])) {
    $start_dates = $_POST['start_date'] ?? [];
    $end_dates = $_POST['end_date'] ?? [];

    for ($i = 0; $i < count($start_dates); $i++) {
        $s = trim($start_dates[$i]);
        $e = trim($end_dates[$i] ?? '');

        if ($s === '' || !valid_date($s)) continue;
        $e_val = ($e && valid_date($e)) ? "'" . $conn->real_escape_string($e) . "'" : "NULL";
        $s_esc = $conn->real_escape_string($s);

        // Inserting if not exists
        $exists = $conn->query("SELECT cycle_id FROM cycles WHERE patient_id=$uid AND start_date='$s_esc'");
        if ($exists && $exists->num_rows == 0) {
            $conn->query("INSERT INTO cycles (patient_id, start_date, end_date) VALUES ($uid, '$s_esc', $e_val)");
        } else if ($exists && $exists->num_rows > 0 && $e_val != "NULL") {
            // updating end_date if already exists
            $conn->query("UPDATE cycles SET end_date=$e_val WHERE patient_id=$uid AND start_date='$s_esc'");
        }
    }

    header("Location: cycles.php");
    exit;
}

/* ------------------------
   Fetching saved cycles
------------------------ */
$cycles = [];
$res = $conn->query("SELECT cycle_id, start_date, end_date FROM cycles WHERE patient_id=$uid ORDER BY start_date ASC");
while($r = $res->fetch_assoc()) {
    $cycles[] = $r;
}

/* ------------------------
   Computing cycle lengths & ovulation
------------------------ */
$cycle_lengths = [];
$n = count($cycles);
for ($i=0; $i<$n-1; $i++) {
    $diff = (strtotime($cycles[$i+1]['start_date']) - strtotime($cycles[$i]['start_date']))/86400;
    $cycle_lengths[] = (int)$diff;
}

// Average cycle length
$avg_cycle = count($cycle_lengths) ? round(array_sum($cycle_lengths)/count($cycle_lengths)) : null;
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Period Cycles</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
<h2>Your Cycles</h2>
<p class="page-intro">Add your recent period start &amp; end dates — just two months is enough to start predicting, and the more you log, the smarter your forecasts get. 🌸</p>

<div class="panel">
<h3>Log period dates</h3>
<form method="post">
<?php for($i=0;$i<5;$i++): ?>
<div class="field-grid" style="margin-bottom:.4rem;">
  <div><label>Period <?php echo $i+1;?> — start</label><input type="date" name="start_date[]"></div>
  <div><label>Period <?php echo $i+1;?> — end</label><input type="date" name="end_date[]"></div>
</div>
<?php endfor; ?>
<button type="submit" name="save_cycles">Save cycles</button>
</form>
</div>

<?php if($avg_cycle): ?>
<div class="success">Your average cycle is about <strong><?php echo $avg_cycle;?> days</strong>.</div>
<?php endif; ?>

<h3>Saved cycles</h3>
<table>
<tr>
<th>Month</th>
<th>Start</th>
<th>End</th>
<th>Ovulation Date</th>
<th>Predicted Next Period</th>
<th>Cycle Length</th>
<th>Action</th>
</tr>
<?php
if(empty($cycles)) echo "<tr><td colspan='7'>No cycles saved.</td></tr>";
else {
    for($i=0;$i<$n;$i++){
        $start = $cycles[$i]['start_date'];
        $end = $cycles[$i]['end_date'];
        $month = date('F Y', strtotime($start));
        $period_len = $end ? (strtotime($end)-strtotime($start))/86400+1 : '';
        $ovulation = $end ? date('Y-m-d', strtotime($end.' +14 days')) : '';
        $cycle_len = ($i<$n-1) ? (strtotime($cycles[$i+1]['start_date'])-strtotime($start))/86400 : '';
        $pred_next = ($i<$n-1) ? $cycles[$i+1]['start_date'] : ($avg_cycle ? date('Y-m-d', strtotime($start." +$avg_cycle days")) : '');
        $id = $cycles[$i]['cycle_id'];

        echo "<tr>
        <td>$month</td>
        <td>$start</td>
        <td>$end</td>
        <td>$ovulation</td>
        <td>$pred_next</td>
        <td>$cycle_len</td>
        <td>
            <form method='post' class='inline' data-confirm='This removes this cycle entry.' data-confirm-title='Delete cycle?' data-confirm-ok='Delete' data-confirm-danger>
            <input type='hidden' name='delete_id' value='$id'>
            <button type='submit' class='delete-btn btn-sm'>Delete</button>
            </form>
        </td>
        </tr>";
    }
}
?>
</table>
</div>
<script src="assets/app.js"></script>
</body>
</html>
