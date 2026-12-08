<?php
include 'DBconnect.php';
session_start();
$msg = "";

/* Short, unique, shareable ID like  PT-4F9A  (partners pair using this) */
function make_unique_code($conn) {
    do {
        $code = 'PT-' . strtoupper(bin2hex(random_bytes(2)));
        $stmt = $conn->prepare("SELECT 1 FROM users WHERE unique_code=?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
    } while ($exists);
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full   = trim($_POST['full_name'] ?? '');
    $user   = trim($_POST['user_name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    $gender = strtolower($_POST['gender'] ?? 'other');
    $role   = ($_POST['role'] ?? 'user') === 'partner' ? 'partner' : 'user';
    if (!in_array($gender, ['female', 'male', 'other'], true)) $gender = 'other';

    // Password validation
    $errors = [];
    if (strlen($pass) < 8) $errors[] = "Password must be at least 8 characters long.";
    if (!preg_match('/[A-Z]/', $pass)) $errors[] = "Password must include at least one uppercase letter.";
    if (!preg_match('/[a-z]/', $pass)) $errors[] = "Password must include at least one lowercase letter.";
    if (!preg_match('/[0-9]/', $pass)) $errors[] = "Password must include at least one number.";
    if ($pass !== $confirm_pass) $errors[] = "Passwords do not match.";

    // Check duplicate username/email
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_name=? OR email=?");
    $stmt->bind_param("ss", $user, $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) $errors[] = "Username or Email already exists.";
    $stmt->close();

    if (!empty($errors)) {
        $msg = "<div class='error'>" . implode("<br>", array_map('htmlspecialchars', $errors)) . "</div>";
    } else {
        $hashedPass = password_hash($pass, PASSWORD_DEFAULT);
        $code = make_unique_code($conn);

        $stmt = $conn->prepare("INSERT INTO users (full_name, user_name, email, unique_code, password, gender, role) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssss", $full, $user, $email, $code, $hashedPass, $gender, $role);

        if ($stmt->execute()) {
            $uid = $conn->insert_id;
            $stmt->close();

            if ($role === 'user') {
                $s2 = $conn->prepare("INSERT INTO patient (patient_id) VALUES (?)");
                $s2->bind_param("i", $uid); $s2->execute(); $s2->close();
            } else {
                $s2 = $conn->prepare("INSERT INTO partner (partner_id) VALUES (?)");
                $s2->bind_param("i", $uid); $s2->execute(); $s2->close();
            }

            $_SESSION['user_id']   = $uid;
            $_SESSION['role']      = $role;
            $_SESSION['full_name'] = $full;

            header("Location: " . ($role === 'partner' ? "partner.php?welcome=1" : "dashboard.php"));
            exit();
        } else {
            $msg = "<div class='error'>Registration failed: " . htmlspecialchars($conn->error) . "</div>";
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register</title>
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
        <a href="login.php">Login</a>
    </nav>
</header>

<div class="container narrow">
    <h2>Create Account</h2>

    <?php if ($msg) echo $msg; ?>

    <form method="post">
        <label>Full Name</label>
        <input type="text" name="full_name" required>

        <label>User Name</label>
        <input type="text" name="user_name" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Gender:</label>
        <select name="gender">
            <option value="female">Female</option>
            <option value="male">Male</option>
            <option value="other">Prefer not to say / Other</option>
        </select>

        <label>Password</label>
        <input type="password" name="password" required>
        <div class="muted" style="font-size:0.8rem; margin:-0.6rem 0 0.6rem;">At least 8 characters, with an uppercase, lowercase and a number.</div>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required>

        <label>I am joining as:</label>
        <div class="role-picker">
            <label class="role-option">
                <input type="radio" name="role" value="user" checked>
                <span class="role-body"><b>🌸 A user</b><small>Track my own cycle, symptoms, moods &amp; more.</small></span>
            </label>
            <label class="role-option">
                <input type="radio" name="role" value="partner">
                <span class="role-body"><b>🤝 A partner</b><small>Follow a loved one's period calendar — only if they approve.</small></span>
            </label>
        </div>

        <button type="submit">Register</button>
    </form>

    <p class="link">Already have an account? <a href="login.php">Login</a></p>
</div>

<script src="assets/app.js"></script>
</body>
</html>
