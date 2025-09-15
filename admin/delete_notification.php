<?php
session_start();
include('../includes/db.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$notification_id = $_GET['id'] ?? null;

if (!$notification_id) {
    $_SESSION['error_message'] = "Invalid notification ID.";
header("Location: admin_notifications.php");
    exit();
}

// Get notification details
$query = mysqli_query($conn, "SELECT * FROM notifications_admin WHERE notification_id = '$notification_id'");
$notification = mysqli_fetch_assoc($query);

if (!$notification) {
    $_SESSION['error_message'] = "Notification not found.";
header("Location: admin_notifications.php");
    exit();
}

// Optional: check if related order_id or feedback_id exists in message text
$message = $notification['message'];

$order_id = null;
$feedback_id = null;

// Extract Order ID
if (preg_match('/Order\s*ID:\s*<b>(\d+)<\/b>/', $message, $match)) {
    $order_id = (int)$match[1];
}

// Extract Feedback ID
if (preg_match('/ID:\s*#(\d+)/', $message, $match)) {
    $feedback_id = (int)$match[1];
}

$can_delete = true;

// Check for related order
if ($order_id !== null) {
    $order_check = mysqli_query($conn, "SELECT * FROM orders WHERE order_id = '$order_id'");
    if (mysqli_num_rows($order_check) > 0) {
        $can_delete = false;
        $_SESSION['error_message'] = "Cannot delete this notification: related order (#$order_id) still exists.";
    }
}

// Check for related feedback
if ($feedback_id !== null) {
    $feedback_check = mysqli_query($conn, "SELECT * FROM feedback WHERE feedback_id = '$feedback_id'");
    if (mysqli_num_rows($feedback_check) > 0) {
        $can_delete = false;
        $_SESSION['error_message'] = "Cannot delete this notification: related feedback (#$feedback_id) still exists.";
    }
}

// Perform delete if allowed
if ($can_delete) {
    mysqli_query($conn, "DELETE FROM notifications_admin WHERE notification_id = '$notification_id'");
    $_SESSION['success_message'] = "Notification deleted successfully.";
}

header("Location: admin_notifications.php");
exit();
?>
