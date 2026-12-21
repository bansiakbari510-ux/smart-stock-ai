<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $_SESSION['contact_error'] = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['contact_error'] = 'Please enter a valid email address.';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("INSERT INTO contact_submissions (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $message]);
            $_SESSION['contact_success'] = 'Your message has been sent successfully. We will get back to you soon!';
        } catch (PDOException $e) {
            logMessage('ERROR', "Failed to save contact submission: " . $e->getMessage());
            $_SESSION['contact_error'] = 'A system database error occurred. Please try again later.';
        }
    }
} else {
    $_SESSION['contact_error'] = 'Invalid request method.';
}

header("Location: index.php#contact");
exit();
