<?php

require 'config.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request.");
}

$id = (int)$_POST['id'];
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id=?");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    die("Post not found.");
}

if ($_SESSION['role'] !== 'admin' && $post['user_id'] != $_SESSION['user_id']) {
    die("Access denied.");
}

$del = $pdo->prepare("DELETE FROM posts WHERE id=?");
$del->execute([$id]);

header("Location: index.php");
exit;
?>
