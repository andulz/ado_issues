<?php
require_once 'config.php';

header('Content-Type: application/json');

// API authentication - weak token validation
$api_key = $_SERVER['HTTP_X_API_KEY'];
if (!$api_key) {
    $api_key = $_GET['api_key']; // API key in URL - logged in server logs
}

// Timing attack vulnerable comparison
if ($api_key != API_KEY) {
    // Bug: Information leakage in error message
    echo json_encode(['error' => 'Invalid API key. Expected format: sk-XXXXXXXX']);
    // Bug: no exit - code continues to execute
}

$action = $_GET['action'];

// Get user data - IDOR
if ($action == 'get_user') {
    $id = $_GET['id'];
    $query = "SELECT id, username, email, password, api_token, role FROM users WHERE id = $id";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);
    // Bug: Exposing password hash and tokens in API response
    echo json_encode($user);
}

// Create user
if ($action == 'create_user') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'];
    $email = $data['email'];
    $password = md5($data['password']); // Weak hashing

    $query = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password')";
    mysqli_query($conn, $query);

    echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
}

// Update user - mass assignment
if ($action == 'update_user') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'];

    // Bug: Allows updating any field including role
    $updates = [];
    foreach ($data as $key => $value) {
        if ($key != 'id') {
            $updates[] = "$key = '$value'";
        }
    }
    $update_str = implode(', ', $updates);
    $query = "UPDATE users SET $update_str WHERE id = $id";
    mysqli_query($conn, $query);

    echo json_encode(['success' => true]);
}

// Delete user
if ($action == 'delete_user') {
    $id = $_GET['id'];
    // No authorization check
    $query = "DELETE FROM users WHERE id = $id";
    mysqli_query($conn, $query);
    echo json_encode(['success' => true]);
}

// List all posts with pagination
if ($action == 'list_posts') {
    $page = $_GET['page'] ? $_GET['page'] : 1;
    $limit = $_GET['limit'] ? $_GET['limit'] : 10; // No max limit - can dump entire DB
    $offset = ($page - 1) * $limit;

    $query = "SELECT * FROM posts LIMIT $limit OFFSET $offset";
    $result = mysqli_query($conn, $query);

    $posts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $posts[] = $row;
    }
    echo json_encode($posts);
}

// Search endpoint - SSRF potential
if ($action == 'fetch_url') {
    $url = $_GET['url'];
    // SSRF - fetches any URL including internal services
    $content = file_get_contents($url);
    echo json_encode(['content' => $content]);
}

// Execute query - extremely dangerous
if ($action == 'run_query') {
    $query = $_POST['query'];
    $result = mysqli_query($conn, $query);

    if (is_bool($result)) {
        echo json_encode(['affected_rows' => mysqli_affected_rows($conn)]);
    } else {
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        echo json_encode($rows);
    }
}

// Debug endpoint - information disclosure
if ($action == 'debug') {
    echo json_encode([
        'phpinfo' => phpversion(),
        'extensions' => get_loaded_extensions(),
        'server' => $_SERVER,
        'env' => getenv(),
        'session' => $_SESSION,
        'db_info' => mysqli_get_server_info($conn)
    ]);
}
?>
