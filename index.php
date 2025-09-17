<?php
session_start();
require 'config.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Handle search
$search = '';
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = trim($_GET['search']);
}

// Determine current page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

// Calculate offset for pagination
$offset = ($page - 1) * POSTS_PER_PAGE;

// Build query based on search
if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT SQL_CALC_FOUND_ROWS p.*, u.username 
        FROM posts p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.title LIKE :search OR p.content LIKE :search 
        ORDER BY p.created_at DESC 
        LIMIT :limit OFFSET :offset
    ");
    $searchTerm = "%$search%";
    $stmt->bindValue(':search', $searchTerm, PDO::PARAM_STR);
} else {
    $stmt = $pdo->prepare("
        SELECT SQL_CALC_FOUND_ROWS p.*, u.username 
        FROM posts p 
        JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC 
        LIMIT :limit OFFSET :offset
    ");
}

$stmt->bindValue(':limit', POSTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

// Get total number of posts for pagination
$totalPosts = $pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPages = ceil($totalPosts / POSTS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>  
    <title>Blog Home</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="header">
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-blog"></i> BlogSpace
            </div>
            <div class="nav-buttons">
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Post
                </a>
                <a href="logout.php" class="btn btn-secondary">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="welcome-message fade-in">
            <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
            <p>Share your thoughts and ideas with the community</p>
        </div>
        
        <!-- Search Form -->
        <form method="GET" action="index.php" class="search-form">
            <input type="search" name="search" placeholder="Search posts..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i> Search
            </button>
            <?php if (!empty($search)): ?>
                <a href="index.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
        
        <?php if (!empty($search)): ?>
            <div class="card text-center">
                <h3>Search Results</h3>
                <p>Showing results for: <strong>"<?php echo htmlspecialchars($search); ?>"</strong></p>
                <p><span class="badge"><?php echo $totalPosts; ?> post(s) found</span></p>
            </div>
        <?php endif; ?>
        
        <?php if (count($posts) > 0): ?>
            <?php foreach ($posts as $post): ?>
                <div class="post-card fade-in">
                    <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                    <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                    
                    <div class="post-meta">
                        <span class="post-author">
                            <i class="fas fa-user"></i> 
                            <?php echo htmlspecialchars($post['username']); ?>
                        </span>
                        <span class="post-date">
                            <i class="fas fa-calendar-alt"></i> 
                            <?php echo date('F j, Y, g:i a', strtotime($post['created_at'])); ?>
                        </span>
                    </div>
                    
                    <?php if ($_SESSION['role'] === 'admin' || $post['user_id'] == $_SESSION['user_id']): ?>
                        <div class="action-buttons">
                            <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-success btn-sm">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <form method="POST" action="delete.php" style="display: inline;">
                                <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this post?')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                        <li>
                            <a href="?page=<?php echo $page-1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li>
                            <?php if ($i == $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <li>
                            <a href="?page=<?php echo $page+1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-file-alt"></i>
                <h3>No posts found</h3>
                <p><?php echo !empty($search) ? 'Try a different search term.' : 'Be the first to create a post!'; ?></p>
                <?php if (empty($search)): ?>
                    <a href="create.php" class="btn btn-primary" style="margin-top: 15px;">
                        <i class="fas fa-plus"></i> Create Your First Post
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <footer class="footer">
        <div class="container footer-content">
            <p>&copy; <?php echo date('Y'); ?> BlogSpace. All rights reserved.</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-github"></i></a>
            </div>
        </div>
    </footer>
    
    <div class="dark-mode-toggle" id="darkModeToggle">
        <i class="fas fa-moon"></i>
    </div>
    
    <script>
        // Dark mode toggle functionality
        const darkModeToggle = document.getElementById('darkModeToggle');
        const body = document.body;
        
        // Check for saved dark mode preference
        if (localStorage.getItem('darkMode') === 'enabled') {
            body.classList.add('dark-mode');
            darkModeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }
        
        darkModeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('darkMode', 'enabled');
                darkModeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            } else {
                localStorage.setItem('darkMode', null);
                darkModeToggle.innerHTML = '<i class="fas fa-moon"></i>';
            }
        });
        
        // Animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const fadeElems = document.querySelectorAll('.fade-in');
            
            fadeElems.forEach(elem => {
                elem.style.opacity = '0';
                elem.style.transform = 'translateY(15px)';
                elem.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            });
            
            setTimeout(() => {
                fadeElems.forEach(elem => {
                    elem.style.opacity = '1';
                    elem.style.transform = 'translateY(0)';
                });
            }, 100);
        });
    </script>
</body>
</html>