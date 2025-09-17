<?php
session_start();
require 'config.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id=?");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    die("Post not found.");
}

if ($_SESSION['role'] !== 'admin' && $post['user_id'] != $_SESSION['user_id']) {
    die("Access denied.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    
    if (empty($title) || empty($content)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("UPDATE posts SET title=?, content=? WHERE id=?");
        $stmt->execute([$title, $content, $id]);
        header("Location: index.php");
        exit;
    }
}

?>
<html>  
<head>  
    <title>Edit Post</title>
    <link rel="stylesheet" href="style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="header">
        <h1>Edit Post</h1>
        <div class="nav-buttons">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="logout.php" class="btn">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <p><?php echo $error; ?></p>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <div>
                    <label for="title">Title:</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required>
                </div>
                
                <div>
                    <label for="content">Content:</label>
                    <textarea id="content" name="content" rows="6" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                </div>
                
                <div class="text-center">
                    <button type="submit">Update Post</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>