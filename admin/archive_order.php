<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
include("../includes/db.php");

// Check if the form was submitted and order_id is set
if (isset($_POST['archive_submit']) && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']); // Convert to integer for safety

    // Prepare SQL statement to update isArchived status
    $stmt = $conn->prepare("UPDATE orders SET isArchived = 1 WHERE order_id = ?");
    
    // Check if the statement preparation was successful
    if ($stmt === false) {
        $_SESSION['error_message'] = "Database prepare error: " . $conn->error;
        header("Location: completed_orders.php");
        exit();
    }

    $stmt->bind_param("i", $order_id); // 'i' for integer type

    // Execute the statement
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Order #" . $order_id . " has been successfully archived.";
    } else {
        $_SESSION['error_message'] = "Failed to archive order #" . $order_id . ": " . $stmt->error;
    }

    $stmt->close(); // Close the prepared statement

} else {
    // If not a POST request or order_id is missing
    $_SESSION['error_message'] = "Invalid request to archive order.";
}

// Close database connection
if ($conn) {
    $conn->close();
}

// Redirect back to the completed orders page
header("Location: completed_orders.php");
exit();
?>