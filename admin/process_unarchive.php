<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['admin_email'])) {
    $_SESSION['error_message'] = "Please log in to unarchive orders.";
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); 

$redirect_page = "archived_orders.php"; // Default redirect

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unarchive_selected_batch']) && !empty($_POST['selected_orders'])) {
    $order_ids = $_POST['selected_orders'];

    // Convert all order_ids to integers to prevent SQL injection
    $safe_order_ids = array_map('intval', $order_ids);

    // Create a comma-separated string for the IN clause
    $ids_string = implode(',', $safe_order_ids);

    $conn->begin_transaction();

    try {
        // Update admin_archive_status to 0
        $sql = "UPDATE orders SET admin_archive_status = 0 WHERE order_id IN ($ids_string)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            throw new Exception("Database error preparing statement: " . $conn->error);
        }

        if ($stmt->execute()) {
            $conn->commit();
            $_SESSION['success_message'] = count($safe_order_ids) . " order(s) successfully unarchived. They are now visible in Completed Orders.";
        } else {
            throw new Exception("Error unarchiving orders: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "No orders selected for unarchiving.";
}

// Close database connection
if ($conn) {
    $conn->close();
}

header("Location: " . $redirect_page); // Redirect back to the archived orders page
exit();
?>