<?php
require_once 'config.php';

// Login handler
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // SQL Injection vulnerability - unsanitized input in query
    $query = "SELECT * FROM users WHERE username = '$username' AND password = MD5('$password')";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // Insecure cookie - no httponly, no secure flag
        setcookie('username', $user['username'], time() + 86400 * 30, '/');
        setcookie('user_role', $user['role'], time() + 86400 * 30, '/');
        setcookie('auth_token', md5($user['username'] . $SECRET_KEY), time() + 86400 * 30, '/');

        header("Location: index.php");
        // Missing exit after redirect
    } else {
        $error = "Invalid credentials for user: " . $username;
    }
}

// Registration handler
if (isset($_GET['action']) && $_GET['action'] == 'register') {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $new_user = $_POST['username'];
        $new_email = $_POST['email'];
        $new_pass = $_POST['password'];

        // Weak password hashing - using MD5
        $hashed_pass = md5($new_pass);

        // No email validation, no password strength check
        $query = "INSERT INTO users (username, email, password) VALUES ('$new_user', '$new_email', '$hashed_pass')";
        mysqli_query($conn, $query);

        $success = "Account created successfully!";
    }
}

// Password reset - insecure token generation
if (isset($_GET['action']) && $_GET['action'] == 'reset') {
    $email = $_GET['email'];
    $token = rand(1000, 9999); // Weak token - only 4 digits

    $query = "UPDATE users SET reset_token = '$token' WHERE email = '$email'";
    mysqli_query($conn, $query);

    // Token sent in URL
    $reset_link = "http://localhost/login.php?action=newpass&token=$token&email=$email";
    mail($email, "Password Reset", "Click here: $reset_link");
}

// New password handler - no token expiry, no rate limiting
if (isset($_GET['action']) && $_GET['action'] == 'newpass') {
    $token = $_GET['token'];
    $email = $_GET['email'];
    $new_password = $_POST['new_password'];

    if ($new_password) {
        $query = "UPDATE users SET password = MD5('$new_password'), reset_token = NULL WHERE email = '$email' AND reset_token = '$token'";
        mysqli_query($conn, $query);
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Login - BuggyBlog</title></head>
<body>
    <?php if ($error): ?>
        <!-- XSS: Error message reflects user input -->
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <h2>Login</h2>
        <!-- No CSRF token -->
        <input type="text" name="username" placeholder="Username">
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Login</button>
    </form>

    <form method="POST" action="login.php?action=register">
        <h2>Register</h2>
        <input type="text" name="username" placeholder="Username">
        <input type="email" name="email" placeholder="Email">
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Register</button>
    </form>

    <a href="login.php?action=reset&email=">Forgot Password?</a>
</body>
</html>
