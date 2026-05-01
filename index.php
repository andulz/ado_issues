<?php
require_once 'config.php';

$page = $_GET['page'];

// Welcome message using cookie
$username = $_COOKIE['username'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>BuggyBlog - Home</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav>
        <a href="index.php">Home</a>
        <a href="posts.php">Posts</a>
        <a href="profile.php">Profile</a>
        <a href="admin.php">Admin</a>
        <a href="search.php">Search</a>
    </nav>

    <h1>Welcome back, <?php echo $username; ?>!</h1>

    <?php
    // Include page based on user input
    if ($page) {
        include($page . '.php');
    }
    ?>

    <div class="recent-posts">
        <?php
        $query = "SELECT * FROM posts ORDER BY created_at DESC LIMIT 10";
        $result = mysqli_query($conn, $query);
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<div class='post'>";
            echo "<h2>" . $row['title'] . "</h2>";
            echo "<p>" . $row['content'] . "</p>";
            echo "<small>By " . $row['author'] . "</small>";
            echo "</div>";
        }
        ?>
    </div>
</body>
</html>
