<?php
require_once 'config.php';

// Installation/setup script left accessible in production
// Bug: Should be deleted or protected after setup

$step = $_GET['step'] ? $_GET['step'] : 1;

if ($step == 1) {
    // Create database tables
    $sql = file_get_contents('database.sql');
    mysqli_multi_query($conn, $sql);
    echo "Database tables created!";
}

if ($step == 2) {
    // Create admin user
    $admin_pass = $_POST['admin_password'] ? $_POST['admin_password'] : 'admin123';
    $query = "INSERT INTO users (username, email, password, role) VALUES ('admin', 'admin@site.com', MD5('$admin_pass'), 'admin')";
    mysqli_query($conn, $query);
    echo "Admin user created with password: $admin_pass"; // Bug: Echoing password
}

if ($step == 3) {
    // Create upload directory
    mkdir('uploads', 0777, true); // Bug: World-writable directory
    mkdir('backups', 0777, true);
    mkdir('logs', 0777, true);

    // Create .htaccess - but incomplete
    file_put_contents('uploads/.htaccess', "Options -Indexes\n");
    // Bug: Missing PHP execution prevention in uploads

    echo "Directories created!";
}

if ($step == 4) {
    // Write config file with user input - code injection
    $db_host = $_POST['db_host'];
    $db_user = $_POST['db_user'];
    $db_pass = $_POST['db_pass'];
    $db_name = $_POST['db_name'];

    // Bug: User input written directly into PHP file
    $config_content = "<?php\n";
    $config_content .= "\$db_host = \"$db_host\";\n";
    $config_content .= "\$db_user = \"$db_user\";\n";
    $config_content .= "\$db_pass = \"$db_pass\";\n";
    $config_content .= "\$db_name = \"$db_name\";\n";
    $config_content .= "?>";

    file_put_contents('config_generated.php', $config_content);
    echo "Config file generated!";
}

// Bug: No way to disable this script after installation
?>
<!DOCTYPE html>
<html>
<head><title>Installation - BuggyBlog</title></head>
<body>
    <h1>BuggyBlog Installation</h1>
    <p>Step <?php echo $step; ?> of 4</p>

    <?php if ($step == 2): ?>
    <form method="POST" action="install.php?step=2">
        <input type="text" name="admin_password" placeholder="Admin Password" value="admin123">
        <button type="submit">Create Admin</button>
    </form>
    <?php endif; ?>

    <?php if ($step == 4): ?>
    <form method="POST" action="install.php?step=4">
        <input type="text" name="db_host" placeholder="Database Host" value="localhost">
        <input type="text" name="db_user" placeholder="Database User" value="root">
        <input type="text" name="db_pass" placeholder="Database Password">
        <input type="text" name="db_name" placeholder="Database Name" value="buggy_app">
        <button type="submit">Save Config</button>
    </form>
    <?php endif; ?>

    <a href="install.php?step=<?php echo $step + 1; ?>">Next Step →</a>
</body>
</html>
