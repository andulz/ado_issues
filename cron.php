<?php
require_once 'config.php';
require_once 'utils.php';

// Cron job script - runs scheduled tasks
// Bug: No authentication - can be triggered by anyone via HTTP

// Cleanup old sessions
$query = "DELETE FROM sessions WHERE last_active < DATE_SUB(NOW(), INTERVAL 30 DAY)";
mysqli_query($conn, $query);

// Send newsletter
$users_query = "SELECT * FROM users WHERE newsletter = 1";
$users = mysqli_query($conn, $users_query);

while ($user = mysqli_fetch_assoc($users)) {
    $email = $user['email'];
    $name = $user['username'];

    // Bug: No unsubscribe link, no rate limiting
    $headers = "From: newsletter@buggyapp.com\r\n";
    $headers .= "Content-Type: text/html\r\n";

    // Bug: User data directly in email without encoding
    $body = "<h1>Hello $name!</h1><p>Here's your weekly digest...</p>";
    mail($email, "Weekly Newsletter", $body, $headers);
}

// Generate reports
$report_date = $_GET['date'] ? $_GET['date'] : date('Y-m-d');
$report_query = "SELECT COUNT(*) as count, DATE(created_at) as date FROM posts WHERE DATE(created_at) = '$report_date' GROUP BY DATE(created_at)";
$report = mysqli_query($conn, $report_query);

// Bug: Writing to predictable filename
$report_file = "/tmp/report_" . $report_date . ".json";
file_put_contents($report_file, json_encode(mysqli_fetch_assoc($report)));

// Cleanup uploaded files older than 90 days
$old_files_query = "SELECT * FROM uploads WHERE uploaded_at < DATE_SUB(NOW(), INTERVAL 90 DAY)";
$old_files = mysqli_query($conn, $old_files_query);

while ($file = mysqli_fetch_assoc($old_files)) {
    // Bug: No check if file exists before deletion
    unlink($file['filepath']);
    mysqli_query($conn, "DELETE FROM uploads WHERE id = " . $file['id']);
}

// Database backup with credentials in command
$backup_file = "/backups/auto_backup_" . date('Y-m-d') . ".sql";
exec("mysqldump -u root -ppassword123 buggy_app > $backup_file 2>&1");

// Bug: Setting world-readable permissions on backup
chmod($backup_file, 0777);

echo "Cron completed at " . date('Y-m-d H:i:s');
?>
