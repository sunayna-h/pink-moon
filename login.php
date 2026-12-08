<?php
include 'DBconnect.php';
session_start();
$msg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email_or_user = trim($_POST['email_or_user']);
    $pass = $_POST['password'];

    // Allow login by email or username
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? OR user_name=?");
    $stmt->bind_param("ss", $email_or_user, $email_or_user);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $dbPass = $user['password'];
        $valid = false;

        // ✅ Check hashed password first
        if (password_verify($pass, $dbPass)) {
            $valid = true;
        } 
        // ✅ Fallback: plain text check for old accounts
        elseif ($pass === $dbPass) {
            $valid = true;
            // Upgrade old plain password to hashed
            $newHash = password_hash($pass, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
            $upd->bind_param("si", $newHash, $user['user_id']);
            $upd->execute();
            $upd->close();
        }

        if ($valid) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['avatar'] = $user['avatar'] ?? null;
            $_SESSION['full_name'] = $user['full_name'] ?? '';

            // Redirect based on role
            if ($user['role'] === 'user') {
                header("Location: dashboard.php");
                exit();
            } elseif ($user['role'] === 'partner') {
                // ✅ Fetch linked patient from partner table
                $res = $conn->query("
                    SELECT linked_patient_id 
                    FROM partner 
                    WHERE partner_id=" . (int)$user['user_id'] . " 
                    LIMIT 1
                ");
                if ($res && $res->num_rows > 0) {
                    $_SESSION['linked_patient_id'] = $res->fetch_assoc()['linked_patient_id'];
                } else {
                    $_SESSION['linked_patient_id'] = null; // no patient linked
                }
                header("Location: partner.php");
                exit();
            } else {
                header("Location: index.php");
                exit();
            }
        } else {
            $msg = "<div class='error'>Invalid email/username or password</div>";
        }
    } else {
        $msg = "<div class='error'>Invalid email/username or password</div>";
    }
    
    if (isset($stmt)) {
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/loader.php'; ?>

<header>
    <a class="brand" href="index.php" aria-label="PeriodTracker home">
      <span class="brand-mark">
        <svg viewBox="0 0 40 40" width="30" height="30" aria-hidden="true">
          <defs><linearGradient id="brandGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color:var(--rose)"/><stop offset="1" style="stop-color:var(--lilac)"/>
          </linearGradient></defs>
          <rect x="2" y="2" width="36" height="36" rx="12" fill="url(#brandGrad)"/>
          <g fill="#fff" opacity="0.96">
            <circle cx="20" cy="12" r="4.1"/><circle cx="27.6" cy="17.5" r="4.1"/>
            <circle cx="24.7" cy="26.5" r="4.1"/><circle cx="15.3" cy="26.5" r="4.1"/>
            <circle cx="12.4" cy="17.5" r="4.1"/>
          </g>
          <circle cx="20" cy="20" r="3.6" fill="#fff"/><circle cx="20" cy="20" r="1.9" fill="url(#brandGrad)"/>
        </svg>
      </span>
      <span class="brand-word"><span class="bw-main">Period<span class="grad">Tracker</span></span><span class="brand-tag">cycle &amp; wellbeing</span></span>
    </a>
    <nav>
        <a href="index.php">Home</a>
        <a href="register.php">Register</a>
    </nav>
</header>

<div class="container narrow">
    <h2>Login</h2>
    <?php if ($msg) echo $msg; ?>

    <form method="post">
        <label>Email or Username</label>
        <input type="text" name="email_or_user" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>
    </form>

    <p class="link">No account? <a href="register.php">Register</a></p>
</div>

<script src="assets/app.js"></script>
</body>
</html>
