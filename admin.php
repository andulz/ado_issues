<?php
require_once 'config.php';

// Broken authentication - only checks session, easily bypassable
if ($_SESSION['role'] != 'admin') {
    // Bug: using == instead of === and no exit after redirect
    header("Location: index.php");
}

// Create post
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'create_post') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $author = $_SESSION['username'];

    // SQL injection
    $query = "INSERT INTO posts (title, content, author, user_id) VALUES ('$title', '$content', '$author', " . $_SESSION['user_id'] . ")";
    mysqli_query($conn, $query);
}

// Delete user - no CSRF, no confirmation
if (isset($_GET['delete_user'])) {
    $uid = $_GET['delete_user'];
    $query = "DELETE FROM users WHERE id = $uid";
    mysqli_query($conn, $query);
}

// Execute system command - command injection
if (isset($_POST['action']) && $_POST['action'] == 'backup') {
    $backup_name = $_POST['backup_name'];
    // Command injection vulnerability
    $output = shell_exec("mysqldump -u root -ppassword123 buggy_app > /backups/" . $backup_name . ".sql");
    $message = "Backup created: " . $backup_name;
}

// View server logs - path traversal
if (isset($_GET['log'])) {
    $log_file = $_GET['log'];
    $log_content = file_get_contents("/var/log/" . $log_file);
}

// User management
$users_query = "SELECT * FROM users";
$users = mysqli_query($conn, $users_query);

// System info exposure
$server_info = array(
    'php_version' => phpversion(),
    'server_software' => $_SERVER['SERVER_SOFTWARE'],
    'document_root' => $_SERVER['DOCUMENT_ROOT'],
    'server_ip' => $_SERVER['SERVER_ADDR'],
    'db_version' => mysqli_get_server_info($conn)
);
?>
<!DOCTYPE html>
<html>
<head><title>Admin Panel - BuggyBlog</title></head>
<body>
    <h1>Admin Panel</h1>

    <!-- System info exposed to anyone who bypasses weak auth -->
    <div class="system-info">
        <h3>System Information</h3>
        <pre><?php print_r($server_info); ?></pre>
    </div>

    <!-- Server logs with path traversal -->
    <?php if ($log_content): ?>
        <div class="logs">
            <h3>Log: <?php echo $log_file; ?></h3>
            <pre><?php echo $log_content; ?></pre>
        </div>
    <?php endif; ?>

    <form method="GET" action="admin.php">
        <input type="text" name="log" placeholder="Log filename (e.g. apache2/error.log)">
        <button type="submit">View Log</button>
    </form>

    <!-- Create post form -->
    <form method="POST" action="admin.php">
        <h3>Create Post</h3>
        <input type="hidden" name="action" value="create_post">
        <input type="text" name="title" placeholder="Title">
        <textarea name="content" placeholder="Content"></textarea>
        <button type="submit">Create Post</button>
    </form>

    <!-- Backup with command injection -->
    <form method="POST" action="admin.php">
        <h3>Database Backup</h3>
        <input type="hidden" name="action" value="backup">
        <input type="text" name="backup_name" placeholder="Backup filename">
        <button type="submit">Create Backup</button>
    </form>

    <!-- User list -->
    <h3>Users</h3>
    <table>
        <tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Actions</th></tr>
        <?php while ($u = mysqli_fetch_assoc($users)): ?>
        <tr>
            <td><?php echo $u['id']; ?></td>
            <td><?php echo $u['username']; ?></td>
            <td><?php echo $u['email']; ?></td>
            <td><?php echo $u['role']; ?></td>
            <td>
                <a href="admin.php?delete_user=<?php echo $u['id']; ?>">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>

    <?php if ($message): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>
</body>
</html>
