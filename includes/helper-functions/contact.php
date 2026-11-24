<?php
declare(strict_types=1);

// ---- Contact form ----

// Save a contact form message
function saveContactMessage(string $name, string $email, string $subject, string $message): array
{
    $name    = trim($name);
    $email   = trim($email);
    $subject = trim($subject);
    $message = trim($message);

    if ($name === '' || $email === '' || $message === '') {
        return ['success' => false, 'message' => 'Please fill in all fields.'];
    }

    if (mb_strlen($name) > 100) {
        return ['success' => false, 'message' => 'Name must be 100 characters or fewer.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    if (mb_strlen($subject) > 150) {
        return ['success' => false, 'message' => 'Subject must be 150 characters or fewer.'];
    }

    if (mb_strlen($message) < 10 || mb_strlen($message) > 1000) {
        return ['success' => false, 'message' => 'Message must be between 10 and 1000 characters.'];
    }

    try {
        getDB()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)')
               ->execute([$name, $email, $subject, $message]);
    } catch (PDOException $e) {
        error_log('Contact insert failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Sorry, we couldn\'t send your message. Please try again.'];
    }

    return ['success' => true, 'message' => 'Message sent.'];
}