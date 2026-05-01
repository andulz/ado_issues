<?php
require_once 'config.php';

$post_id = $_GET['id'];

// SQL injection in post retrieval
$query = "SELECT * FROM posts WHERE id = $post_id";
$result = mysqli_query($conn, $query);
$post = mysqli_fetch_assoc($result);

// Comment submission - stored XSS
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $comment = $_POST['comment'];
    $user_id = $_SESSION['user_id'];

    // No input sanitization - stored XSS
    $query = "INSERT INTO comments (post_id, user_id, content) VALUES ($post_id, $user_id, '$comment')";
    mysqli_query($conn, $query);
}

// Delete comment - no ownership check
if (isset($_GET['delete_comment'])) {
    $comment_id = $_GET['delete_comment'];
    $query = "DELETE FROM comments WHERE id = $comment_id";
    mysqli_query($conn, $query);
}

// Get comments
$comments_query = "SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = $post_id ORDER BY c.created_at DESC";
$comments = mysqli_query($conn, $comments_query);
?>
<!DOCTYPE html>
<html>
<head><title><?php echo $post['title']; ?> - BuggyBlog</title></head>
<body>
    <article>
        <h1><?php echo $post['title']; ?></h1>
        <div class="meta">
            Posted by <?php echo $post['author']; ?> on <?php echo $post['created_at']; ?>
        </div>
        <!-- Unescaped content output -->
        <div class="content"><?php echo $post['content']; ?></div>
    </article>

    <section class="comments">
        <h2>Comments</h2>

        <?php while ($comment = mysqli_fetch_assoc($comments)): ?>
            <div class="comment">
                <strong><?php echo $comment['username']; ?></strong>
                <!-- Stored XSS - unescaped user content -->
                <p><?php echo $comment['content']; ?></p>
                <a href="post.php?id=<?php echo $post_id; ?>&delete_comment=<?php echo $comment['id']; ?>">Delete</a>
            </div>
        <?php endwhile; ?>

        <!-- No CSRF token on comment form -->
        <form method="POST" action="post.php?id=<?php echo $post_id; ?>">
            <textarea name="comment" placeholder="Write a comment..."></textarea>
            <button type="submit">Post Comment</button>
        </form>
    </section>
</body>
</html>
