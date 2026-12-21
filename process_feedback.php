<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $name = trim($_POST['name'] ?? '');
    $rating = intval($_POST['rating'] ?? 0);
    $comments = trim($_POST['comments'] ?? '');

    if ($rating < 1 || $rating > 5 || empty($comments)) {
        $_SESSION['feedback_error'] = 'Rating and feedback comments are required.';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("INSERT INTO feedback_submissions (name, rating, comments) VALUES (?, ?, ?)");
            $stmt->execute([!empty($name) ? $name : null, $rating, $comments]);
            $_SESSION['feedback_success'] = 'Thank you for your feedback! It helps us improve the system.';
        } catch (PDOException $e) {
            logMessage('ERROR', "Failed to save feedback submission: " . $e->getMessage());
            $_SESSION['feedback_error'] = 'A system database error occurred. Please try again later.';
        }
    }
} else {
    $_SESSION['feedback_error'] = 'Invalid request method.';
}

header("Location: index.php#feedback");
exit();
