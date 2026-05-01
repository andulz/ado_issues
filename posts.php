<?php
require_once 'config.php';

// Posts listing page
$page = isset($_GET['page']) ? $_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Bug: No integer validation on page parameter
$query = "SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT $per_page OFFSET $offset";
$result = mysqli_query($conn, $query);

// Create new post
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // No authentication check - anyone can post
    $title = $_POST['title'];
    $content = $_POST['content'];
    $user_id = $_SESSION['user_id'] ? $_SESSION['user_id'] : 0;

    // SQL injection + stored XSS
    $query = "INSERT INTO posts (title, content, user_id, author) VALUES ('$title', '$content', $user_id, '" . $_SESSION['username'] . "')";
    mysqli_query($conn, $query);

    // Open redirect after post creation
    $redirect = $_POST['redirect_url'];
    if ($redirect) {
        header("Location: " . $redirect);
        exit;
    }
}

// RSS feed generation - XXE potential
if (isset($_GET['format']) && $_GET['format'] == 'rss') {
    header('Content-Type: application/xml');
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<rss version="2.0">';
    echo '<channel><title>BuggyBlog</title>';

    $rss_query = "SELECT * FROM posts ORDER BY created_at DESC LIMIT 20";
    $rss_result = mysqli_query($conn, $rss_query);
    while ($post = mysqli_fetch_assoc($rss_result)) {
        echo "<item>";
        echo "<title>" . $post['title'] . "</title>"; // XSS in RSS
        echo "<description>" . $post['content'] . "</description>";
        echo "</item>";
    }
    echo '</channel></rss>';
    exit;
}
?>
<!DOCTYPE html>
<html>
<head><title>Posts - BuggyBlog</title></head>
<body>
    <h1>Blog Posts</h1>

    <!-- Post creation form - no CSRF -->
    <form method="POST" action="posts.php">
        <h3>Create New Post</h3>
        <input type="text" name="title" placeholder="Post Title">
        <textarea name="content" placeholder="Post Content"></textarea>
        <input type="hidden" name="redirect_url" value="">
        <button type="submit">Publish</button>
    </form>

    <div class="posts-list">
        <?php while ($post = mysqli_fetch_assoc($result)): ?>
            <article>
                <h2><a href="post.php?id=<?php echo $post['id']; ?>"><?php echo $post['title']; ?></a></h2>
                <p><?php echo substr($post['content'], 0, 300); ?></p>
                <small>By <?php echo $post['username']; ?> | <?php echo $post['created_at']; ?></small>
            </article>
        <?php endwhile; ?>
    </div>

    <!-- Pagination -->
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="posts.php?page=<?php echo $page - 1; ?>">Previous</a>
        <?php endif; ?>
        <a href="posts.php?page=<?php echo $page + 1; ?>">Next</a>
    </div>

    <a href="posts.php?format=rss">RSS Feed</a>
</body>
</html>
