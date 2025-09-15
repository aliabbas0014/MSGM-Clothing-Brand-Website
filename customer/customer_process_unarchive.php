<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to unarchive orders.";
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); 
$customer_id = $_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unarchive_selected']) && !empty($_POST['order_ids'])) {
    $order_ids = $_POST['order_ids'];

    // Convert all order_ids to integers for safety
    $safe_order_ids = array_map('intval', $order_ids);

    // Create a comma-separated string for the IN clause
    $ids_string = implode(',', $safe_order_ids);

    $conn->begin_transaction();

    try {
        $sql = "UPDATE orders SET customer_archive_status = 0 WHERE order_id IN ($ids_string) AND customer_id = ?";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            throw new Exception("Database error preparing statement: " . $conn->error);
        }

        // Bind customer_id to ensure only their orders are affected
        $stmt->bind_param("i", $customer_id);

        if ($stmt->execute()) {
            $conn->commit();
            $_SESSION['success_message'] = count($safe_order_ids) . " order(s) successfully unarchived. They are now visible in My Order History.";
        } else {
            throw new Exception("Error unarchiving orders: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "No orders selected for unarchiving or invalid request.";
}

// Close database connection
if ($conn) {
    $conn->close();
}

header("Location: customer_archived_orders.php"); // Redirect back to the customer's archived orders
exit();
?>