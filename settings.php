<?php
require_once 'config.php';

// Settings page - requires login but no admin check for sensitive operations
if (!$_SESSION['user_id']) {
    header("Location: login.php");
    exit;
}

// Change password - no old password verification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'change_password') {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Bug: No old password check, no password strength validation
    if ($new_password == $confirm_password) {
        $hashed = md5($new_password);
        $query = "UPDATE users SET password = '$hashed' WHERE id = " . $_SESSION['user_id'];
        mysqli_query($conn, $query);
        $success = "Password updated!";
    } else {
        $error = "Passwords don't match";
    }
}

// Change email - no verification sent to new email
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'change_email') {
    $new_email = $_POST['new_email'];
    // No validation that email format is correct
    // No check if email already in use
    $query = "UPDATE users SET email = '$new_email' WHERE id = " . $_SESSION['user_id'];
    mysqli_query($conn, $query);
    $success = "Email updated!";
}

// API token generation
if (isset($_GET['generate_token'])) {
    $token = md5(time() . $_SESSION['user_id']); // Predictable token
    $query = "UPDATE users SET api_token = '$token' WHERE id = " . $_SESSION['user_id'];
    mysqli_query($conn, $query);
    $success = "New API token: $token"; // Displaying token in page
}

// Two-factor auth setup - broken implementation
if ($_POST['action'] == 'setup_2fa') {
    $secret = substr(md5(time()), 0, 16); // Weak secret generation
    $_SESSION['2fa_secret'] = $secret;
    // Bug: Secret stored in session only, lost on logout
    $success = "2FA Secret: $secret (save this!)";
}

// Export all user data - information disclosure
if (isset($_GET['export_all'])) {
    $query = "SELECT * FROM users WHERE id = " . $_SESSION['user_id'];
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);

    header('Content-Type: application/json');
    // Bug: Includes password hash in export
    echo json_encode($user);
    exit;
}

// Deactivate account
if (isset($_GET['deactivate'])) {
    // Bug: No re-authentication, no confirmation, GET request for state change
    $query = "UPDATE users SET active = 0 WHERE id = " . $_SESSION['user_id'];
    mysqli_query($conn, $query);
    session_destroy();
    header("Location: index.php");
}
?>
<!DOCTYPE html>
<html>
<head><title>Settings - BuggyBlog</title></head>
<body>
    <h1>Account Settings</h1>

    <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" action="settings.php">
        <h3>Change Password</h3>
        <input type="hidden" name="action" value="change_password">
        <input type="password" name="new_password" placeholder="New Password">
        <input type="password" name="confirm_password" placeholder="Confirm Password">
        <button type="submit">Change Password</button>
    </form>

    <form method="POST" action="settings.php">
        <h3>Change Email</h3>
        <input type="hidden" name="action" value="change_email">
        <input type="email" name="new_email" placeholder="New Email">
        <button type="submit">Change Email</button>
    </form>

    <form method="POST" action="settings.php">
        <h3>Two-Factor Authentication</h3>
        <input type="hidden" name="action" value="setup_2fa">
        <button type="submit">Setup 2FA</button>
    </form>

    <h3>API Token</h3>
    <a href="settings.php?generate_token=1">Generate New Token</a>

    <h3>Data Export</h3>
    <a href="settings.php?export_all=1">Export My Data</a>

    <h3>Danger Zone</h3>
    <a href="settings.php?deactivate=1" class="btn-danger">Deactivate Account</a>
</body>
</html>
