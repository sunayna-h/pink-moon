<?php
include 'DBconnect.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }

if(!isset($_SESSION['user_id'])) { 
    header("Location: login.php");
    exit();
}

$uid = (int)$_SESSION['user_id'];
$msg = "";
$msgClass = "success";

// ======= Delete =======
if(isset($_GET['delete_id'])){
    $del_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM reminders WHERE reminder_id=$del_id AND patient_id=$uid");
    header("Location: reminders.php");
    exit();
}

// ======= Update =======
if(isset($_POST['update'])){
    $id = intval($_POST['id']);
    $type = mysqli_real_escape_string($conn, $_POST['type']);
    $date_time = mysqli_real_escape_string($conn, $_POST['date_time']);

    $conn->query("UPDATE reminders 
                  SET type='$type', date_time='$date_time'
                  WHERE reminder_id=$id AND patient_id=$uid");
    header("Location: reminders.php");
    exit();
}

// ======= Add new =======
if(isset($_POST['add'])){
    $type = mysqli_real_escape_string($conn, $_POST['type']);
    $date_time = mysqli_real_escape_string($conn, $_POST['date_time']);

    $sql = "INSERT INTO reminders (patient_id, type, date_time, is_sent) 
            VALUES ($uid, '$type', '$date_time', 0)";
    
    $msg = $conn->query($sql) ? "✅ Reminder added successfully!" : "❌ Error: ".$conn->error;
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reminders</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
<?php if($msg) echo "<div class='$msgClass'>$msg</div>"; ?>

<h2>Reminders</h2>
<p class="page-intro">Never miss a pill, an appointment, or a moment of self-care — set a reminder and we'll nudge you with a gentle pop-up. ⏰</p>

<div class="panel">
<!-- ===== Add / Edit Form ===== -->
<?php
if(isset($_GET['edit_id'])){
    $id = intval($_GET['edit_id']);
    $res = $conn->query("SELECT * FROM reminders WHERE reminder_id=$id AND patient_id=$uid");
    $row = $res->fetch_assoc();
    if($row):
?>
<h3>Edit Reminder</h3>
<form method="post">
    <input type="hidden" name="id" value="<?php echo $row['reminder_id']; ?>">

    <label>Reminder Type</label>
    <input name="type" value="<?php echo htmlspecialchars($row['type']); ?>" required>

    <label>Date & Time</label>
    <input type="datetime-local" name="date_time" value="<?php echo date('Y-m-d\TH:i', strtotime($row['date_time'])); ?>" required>

    <button name="update">Update</button>
</form>
<?php
    endif;
} else {
?>
<h3>Add New Reminder</h3>
<form method="post">
    <label>Reminder Type</label>
    <input name="type" placeholder="e.g., Medication, Exercise" required>

    <label>Date & Time</label>
    <input type="datetime-local" name="date_time" required>

    <button name="add">+ Add Reminder</button>
</form>
<?php } ?>
</div>

<h3>Your reminders</h3>
<table>
  <tr>
    <th>Reminder Type</th>
    <th>Date & Time</th>
    <th>Status</th>
    <th>Actions</th>
  </tr>
  <?php 
  $res = $conn->query("SELECT * FROM reminders WHERE patient_id=$uid ORDER BY date_time ASC");
  $now = date('Y-m-d H:i:s');
  while($r = $res->fetch_assoc()): 
      $status = ($r['is_sent']) ? '✅ Sent' : ((strtotime($r['date_time']) > strtotime($now)) ? '⏳ Pending' : '⏳ Pending');
  ?>
  <tr>
    <td><?php echo htmlspecialchars($r['type']); ?></td>
    <td><?php echo $r['date_time']; ?></td>
    <td><?php echo $status; ?></td>
    <td>
      <div class="action-box">
        <a href="reminders.php?edit_id=<?php echo $r['reminder_id']; ?>" class="edit-btn">Edit</a>
        <form method="get" class="inline" data-confirm="This reminder will be removed." data-confirm-title="Delete reminder?" data-confirm-ok="Delete" data-confirm-danger>
          <input type="hidden" name="delete_id" value="<?php echo $r['reminder_id']; ?>">
          <button class="delete-btn btn-sm" type="submit">Delete</button>
        </form>
      </div>
    </td>
  </tr>
  <?php endwhile; ?>
</table>
</div>
<script src="assets/app.js"></script>
</body>
</html>
