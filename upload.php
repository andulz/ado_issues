<?php
require_once 'config.php';

// Upload handler with multiple vulnerabilities
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $target_dir = "uploads/";
    $file = $_FILES['file'];

    // Bug: Only checking file extension from user-supplied name, not MIME type
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $allowed = array('jpg', 'png', 'gif', 'pdf', 'doc');

    // Bug: Case-sensitive check - can bypass with .PHP, .pHp, etc.
    if (!in_array($file_extension, $allowed)) {
        $error = "File type not allowed!";
    } else {
        // Bug: Using original filename - allows path traversal via filename
        $target_file = $target_dir . $file['name'];

        // Bug: No file size limit check
        // Bug: No check if file already exists (overwrite)
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            // Store in database
            $query = "INSERT INTO uploads (filename, filepath, user_id) VALUES ('" . $file['name'] . "', '$target_file', " . $_SESSION['user_id'] . ")";
            mysqli_query($conn, $query);

            $success = "File uploaded: <a href='$target_file'>" . $file['name'] . "</a>";
        } else {
            $error = "Upload failed!";
        }
    }
}

// Download file - path traversal
if (isset($_GET['download'])) {
    $file_path = $_GET['download'];
    // No validation - can download any file on the system
    header("Content-Type: application/octet-stream");
    header("Content-Disposition: attachment; filename=" . basename($file_path));
    readfile($file_path);
    exit;
}

// Delete file - no ownership check
if (isset($_GET['delete'])) {
    $file_id = $_GET['delete'];
    $query = "SELECT * FROM uploads WHERE id = $file_id";
    $result = mysqli_query($conn, $query);
    $file_info = mysqli_fetch_assoc($result);

    // Bug: No check if current user owns this file
    unlink($file_info['filepath']);
    mysqli_query($conn, "DELETE FROM uploads WHERE id = $file_id");
}

// List user uploads
$uploads_query = "SELECT * FROM uploads WHERE user_id = " . $_SESSION['user_id'];
$uploads = mysqli_query($conn, $uploads_query);
?>
<!DOCTYPE html>
<html>
<head><title>Upload - BuggyBlog</title></head>
<body>
    <h1>File Upload</h1>

    <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" action="upload.php" enctype="multipart/form-data">
        <input type="file" name="file">
        <button type="submit">Upload</button>
    </form>

    <h2>Your Files</h2>
    <ul>
        <?php if ($uploads): while ($upload = mysqli_fetch_assoc($uploads)): ?>
            <li>
                <?php echo $upload['filename']; ?>
                <a href="upload.php?download=<?php echo $upload['filepath']; ?>">Download</a>
                <a href="upload.php?delete=<?php echo $upload['id']; ?>">Delete</a>
            </li>
        <?php endwhile; endif; ?>
    </ul>
</body>
</html>
