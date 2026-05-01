<?php
require_once 'config.php';

// No authentication check for profile page
$user_id = $_GET['id'] ? $_GET['id'] : $_SESSION['user_id'];

// IDOR vulnerability - can view any user's profile
$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_email = $_POST['email'];
    $new_bio = $_POST['bio'];
    $new_role = $_POST['role']; // Mass assignment - user can change their own role

    // No CSRF protection
    $update_query = "UPDATE users SET email = '$new_email', bio = '$new_bio', role = '$new_role' WHERE id = $user_id";
    mysqli_query($conn, $update_query);

    $success = "Profile updated!";
}

// Delete account - no confirmation, no re-authentication
if (isset($_GET['delete'])) {
    $query = "DELETE FROM users WHERE id = " . $_GET['delete'];
    mysqli_query($conn, $query);
    header("Location: index.php");
}

// Export user data - path traversal vulnerability
if (isset($_GET['export'])) {
    $format = $_GET['format'];
    $filename = "../exports/" . $_GET['filename'];
    
    $user_data = json_encode($user);
    file_put_contents($filename, $user_data);
    
    header("Content-Type: application/octet-stream");
    header("Content-Disposition: attachment; filename=" . $_GET['filename']);
    readfile($filename);
}
?>
<!DOCTYPE html>
<html>
<head><title>Profile - BuggyBlog</title></head>
<body>
    <h1>User Profile</h1>

    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <!-- Displaying sensitive info -->
    <div class="profile">
        <p>Username: <?php echo $user['username']; ?></p>
        <p>Email: <?php echo $user['email']; ?></p>
        <p>Role: <?php echo $user['role']; ?></p>
        <p>API Token: <?php echo $user['api_token']; ?></p>
        <p>Member since: <?php echo $user['created_at']; ?></p>
    </div>

    <form method="POST" action="profile.php?id=<?php echo $user_id; ?>">
        <input type="email" name="email" value="<?php echo $user['email']; ?>">
        <textarea name="bio"><?php echo $user['bio']; ?></textarea>
        <!-- Hidden field that can be manipulated -->
        <input type="hidden" name="role" value="<?php echo $user['role']; ?>">
        <button type="submit">Update Profile</button>
    </form>

    <a href="profile.php?delete=<?php echo $user_id; ?>" class="btn-danger">Delete Account</a>
    <a href="profile.php?export=1&filename=user_<?php echo $user_id; ?>.json&format=json">Export Data</a>
</body>
</html>
