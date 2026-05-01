<?php
require_once 'config.php';

// Search functionality with SQL injection
$search_term = $_GET['q'];
$category = $_GET['category'];
$sort = $_GET['sort'];

// Direct concatenation - SQL injection
$query = "SELECT * FROM posts WHERE title LIKE '%$search_term%' OR content LIKE '%$search_term%'";

if ($category) {
    $query .= " AND category = '$category'";
}

// Unsafe ORDER BY injection
if ($sort) {
    $query .= " ORDER BY $sort";
} else {
    $query .= " ORDER BY created_at DESC";
}

$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html>
<head><title>Search - BuggyBlog</title></head>
<body>
    <h1>Search Results</h1>

    <!-- Reflected XSS -->
    <p>You searched for: <?php echo $_GET['q']; ?></p>

    <form method="GET" action="search.php">
        <input type="text" name="q" value="<?php echo $_GET['q']; ?>">
        <select name="category">
            <option value="">All</option>
            <option value="tech">Tech</option>
            <option value="news">News</option>
        </select>
        <select name="sort">
            <option value="created_at">Date</option>
            <option value="title">Title</option>
        </select>
        <button type="submit">Search</button>
    </form>

    <div class="results">
        <?php
        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<div class='post'>";
                echo "<h3><a href='post.php?id=" . $row['id'] . "'>" . $row['title'] . "</a></h3>";
                echo "<p>" . substr($row['content'], 0, 200) . "</p>";
                echo "</div>";
            }
        } else {
            echo "<p>No results found for: " . $search_term . "</p>";
        }
        ?>
    </div>
</body>
</html>
