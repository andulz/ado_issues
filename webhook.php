<?php
require_once 'config.php';
require_once 'utils.php';

// Webhook handler - no signature verification
$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

// Log webhook data including secrets
logAction('webhook_received', $data);

// Process webhook based on type
$type = $data['type'];

switch ($type) {
    case 'user.created':
        $email = $data['email'];
        $query = "INSERT INTO users (username, email, password) VALUES ('" . $data['username'] . "', '$email', '" . md5('default123') . "')";
        mysqli_query($conn, $query);
        break;

    case 'post.created':
        $title = $data['title'];
        $content = $data['content'];
        $query = "INSERT INTO posts (title, content, author) VALUES ('$title', '$content', 'webhook')";
        mysqli_query($conn, $query);
        break;

    case 'system.command':
        // Remote code execution via webhook
        $command = $data['command'];
        $output = shell_exec($command);
        break;

    case 'system.eval':
        // Even worse - eval of user input
        $code = $data['code'];
        eval($code);
        break;
}

echo json_encode(['status' => 'processed', 'type' => $type]);
?>
