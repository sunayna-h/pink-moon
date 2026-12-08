<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = (int) $_SESSION['user_id'];
$msg = ""; $err = "";

$hasCode = (bool) $conn->query("SHOW COLUMNS FROM users LIKE 'unique_code'")->num_rows;
$cols = "full_name, user_name, email, avatar" . ($hasCode ? ", unique_code" : "");
$user = $conn->query("SELECT $cols FROM users WHERE user_id=$uid")->fetch_assoc();
if (!$hasCode) $user['unique_code'] = 'U' . str_pad($uid, 4, '0', STR_PAD_LEFT);

function set_avatar($conn, $uid, $val) {
    $stmt = $conn->prepare("UPDATE users SET avatar=? WHERE user_id=?");
    $stmt->bind_param("si", $val, $uid); $stmt->execute(); $stmt->close();
    $_SESSION['avatar'] = $val;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['pick_animal'])) {
        $e = $_POST['animal'] ?? '';
        if (in_array($e, pt_animals(), true)) { set_avatar($conn, $uid, 'e:' . $e); $user['avatar'] = 'e:' . $e; $msg = "Avatar updated ✨"; }
    }
    if (isset($_POST['remove_avatar'])) { set_avatar($conn, $uid, null); $user['avatar'] = null; $msg = "Avatar removed."; }
    if (isset($_POST['upload_photo']) && isset($_FILES['photo'])) {
        $f = $_FILES['photo']; $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($f['error'] !== 0 || $f['size'] <= 0) $err = "Please choose a photo.";
        elseif ($f['size'] > 2 * 1024 * 1024) $err = "Photo must be under 2 MB.";
        else {
            $info = @getimagesize($f['tmp_name']);
            if (!$info || !isset($allowed[$info['mime']])) $err = "Use a JPG, PNG or WEBP image.";
            else {
                $fn = 'u' . $uid . '_' . time() . '.' . $allowed[$info['mime']];
                if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/avatars/' . $fn)) {
                    if (!empty($user['avatar']) && strncmp($user['avatar'], 'f:', 2) === 0) { $old = __DIR__ . '/' . substr($user['avatar'], 2); if (is_file($old)) @unlink($old); }
                    set_avatar($conn, $uid, 'f:uploads/avatars/' . $fn); $user['avatar'] = 'f:uploads/avatars/' . $fn; $msg = "Photo uploaded 🎉";
                } else $err = "Could not save the file (check the uploads folder).";
            }
        }
    }
    if (isset($_POST['update_info'])) {
        $full = trim($_POST['full_name'] ?? ''); $uname = trim($_POST['user_name'] ?? ''); $email = trim($_POST['email'] ?? '');
        $e = [];
        if ($full === '') $e[] = "Full name can't be empty.";
        if ($uname === '') $e[] = "Username can't be empty.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $e[] = "Enter a valid email.";
        if (!$e) {
            $chk = $conn->prepare("SELECT user_id FROM users WHERE (user_name=? OR email=?) AND user_id<>?");
            $chk->bind_param("ssi", $uname, $email, $uid); $chk->execute();
            if ($chk->get_result()->num_rows > 0) $e[] = "That username or email is already taken.";
            $chk->close();
        }
        if ($e) $err = implode(' ', $e);
        else {
            $up = $conn->prepare("UPDATE users SET full_name=?, user_name=?, email=? WHERE user_id=?");
            $up->bind_param("sssi", $full, $uname, $email, $uid); $up->execute(); $up->close();
            $user['full_name'] = $full; $user['user_name'] = $uname; $user['email'] = $email;
            $_SESSION['full_name'] = $full; $msg = "Your info has been updated ✅";
        }
    }
    if (isset($_POST['change_password'])) {
        $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? ''; $conf = $_POST['confirm_password'] ?? '';
        $row = $conn->query("SELECT password FROM users WHERE user_id=$uid")->fetch_assoc();
        $ok = $row && (password_verify($cur, $row['password']) || $cur === $row['password']);
        $e = [];
        if (!$ok) $e[] = "Current password is incorrect.";
        if (strlen($new) < 8) $e[] = "New password needs 8+ characters.";
        if (!preg_match('/[A-Z]/', $new)) $e[] = "Add an uppercase letter.";
        if (!preg_match('/[a-z]/', $new)) $e[] = "Add a lowercase letter.";
        if (!preg_match('/[0-9]/', $new)) $e[] = "Add a number.";
        if ($new !== $conf) $e[] = "New passwords don't match.";
        if ($e) $err = implode(' ', $e);
        else {
            $h = password_hash($new, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE users SET password=? WHERE user_id=?"); $up->bind_param("si", $h, $uid); $up->execute(); $up->close();
            $msg = "Password changed 🔒";
        }
    }
}
$tab = $_GET['tab'] ?? 'avatar';
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Account</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container narrow">
  <?php if ($msg): ?><div class="success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if ($err): ?><div class="error"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

  <div class="profile-head">
    <?php echo pt_avatar($user['avatar'], $user['full_name'], 92); ?>
    <div>
      <div class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
      <div class="muted">@<?php echo htmlspecialchars($user['user_name']); ?></div>
      <div class="acct-id">
        <span class="id-badge">🆔 <?php echo htmlspecialchars($user['unique_code']); ?></span>
        <button type="button" class="btn btn-ghost btn-xs" onclick="navigator.clipboard&&navigator.clipboard.writeText('<?php echo htmlspecialchars($user['unique_code']); ?>').then(function(){window.showToast&&window.showToast('Copied','Share this ID with a partner to pair.');})">Copy</button>
      </div>
    </div>
  </div>

  <div class="acct-tabs">
    <a class="acct-tab<?php echo $tab==='avatar'?' on':''; ?>" href="?tab=avatar">🎨 Avatar</a>
    <a class="acct-tab<?php echo $tab==='info'?' on':''; ?>" href="?tab=info">📝 Info</a>
    <a class="acct-tab<?php echo $tab==='password'?' on':''; ?>" href="?tab=password">🔒 Password</a>
  </div>

  <?php if ($tab === 'avatar'): ?>
    <h3>Pick a cute avatar</h3>
    <form method="post">
      <div class="animal-grid">
        <?php foreach (pt_animals() as $a): ?>
          <button type="submit" name="animal" value="<?php echo $a; ?>" class="animal-pick<?php echo $user['avatar']==='e:'.$a?' on':''; ?>"><?php echo $a; ?></button>
        <?php endforeach; ?>
      </div>
      <input type="hidden" name="pick_animal" value="1">
    </form>
    <h3>…or upload a photo</h3>
    <form method="post" enctype="multipart/form-data">
      <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" required>
      <div class="muted" style="font-size:.8rem;margin:-.4rem 0 .8rem;">JPG, PNG or WEBP · up to 2 MB</div>
      <button type="submit" name="upload_photo">Upload photo</button>
    </form>
    <?php if (!empty($user['avatar'])): ?>
      <form method="post" style="margin-top:1rem;"><button name="remove_avatar" class="edit-btn cancel">Remove avatar</button></form>
    <?php endif; ?>

  <?php elseif ($tab === 'info'): ?>
    <h3>Your info</h3>
    <form method="post">
      <label>Full name</label><input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
      <label>Username</label><input type="text" name="user_name" value="<?php echo htmlspecialchars($user['user_name']); ?>" required>
      <label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
      <button type="submit" name="update_info">Save changes</button>
    </form>

  <?php else: ?>
    <h3>Change password</h3>
    <form method="post">
      <label>Current password</label><input type="password" name="current_password" required>
      <label>New password</label><input type="password" name="new_password" required>
      <label>Confirm new password</label><input type="password" name="confirm_password" required>
      <button type="submit" name="change_password">Update password</button>
    </form>
  <?php endif; ?>
</div>

<script src="assets/app.js"></script>
</body>
</html>
