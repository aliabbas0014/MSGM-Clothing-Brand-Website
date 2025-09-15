<?php
session_start(); // Start session 
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../includes/db.php'); 
// Ensure the user is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to cancel orders.";
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = filter_var($_POST['order_id'], FILTER_SANITIZE_NUMBER_INT);

    if (empty($order_id)) {
        $_SESSION['error_message'] = "Invalid order ID provided.";
        header("Location: my_orders.php");
        exit();
    }

    $conn->begin_transaction(); // Start transaction for atomicity

    try {
        // First, fetch the current status of the order to ensure it's 'Pending'
        $sql_check_status = "SELECT OrderStatus FROM orders WHERE order_id = ? AND customer_id = ?";
        $stmt_check_status = $conn->prepare($sql_check_status);
        if (!$stmt_check_status) {
            throw new Exception("Database error preparing status check: " . $conn->error);
        }
        $stmt_check_status->bind_param("ii", $order_id, $customer_id);
        $stmt_check_status->execute();
        $result_check_status = $stmt_check_status->get_result();
        $order_status_row = $result_check_status->fetch_assoc();
        $stmt_check_status->close();

        if (!$order_status_row) {
            throw new Exception("Order not found or you do not have permission to modify this order.");
        }

        if ($order_status_row['OrderStatus'] === "'Pending'") {
            // Update order status to 'Cancelled' and PaymentStatus to 'Cancelled'
            $sql_cancel_order = "UPDATE orders SET OrderStatus = 'Cancelled', PaymentStatus = 'Cancelled' WHERE order_id = ? AND customer_id = ?";
            $stmt_cancel_order = $conn->prepare($sql_cancel_order);
            if (!$stmt_cancel_order) {
                throw new Exception("Database error preparing cancellation: " . $conn->error);
            }
            $stmt_cancel_order->bind_param("ii", $order_id, $customer_id);

            if ($stmt_cancel_order->execute()) {
                // --- ADMIN NOTIFICATION START ---
                $admin_id_to_notify = null;

                // Dynamically get the ID of an active admin to notify
                $sql_get_admin_id = "SELECT admin_id FROM admin WHERE status = 'active' ORDER BY admin_id ASC LIMIT 1";
                $result_get_admin_id = $conn->query($sql_get_admin_id);

                if ($result_get_admin_id && $result_get_admin_id->num_rows > 0) {
                    $admin_row = $result_get_admin_id->fetch_assoc();
                    $admin_id_to_notify = $admin_row['admin_id'];
                }

                // Only attempt to insert notification if an admin ID was found
                if ($admin_id_to_notify !== null) {
                    $notification_message = "Order #{$order_id} has been cancelled by Customer #{$customer_id}.";
                    $notification_type_for_db = "Order Cancelled"; // This specific string will be stored in 'status' column

                    $sql_notify_admin = "INSERT INTO notifications_admin (admin_id, message, is_read, created_at, status) VALUES (?, ?, 0, NOW(), ?)";
                    $stmt_notify_admin = $conn->prepare($sql_notify_admin);

                    if ($stmt_notify_admin) {
                        $stmt_notify_admin->bind_param("iss", $admin_id_to_notify, $notification_message, $notification_type_for_db);
                        if (!$stmt_notify_admin->execute()) {
                            error_log("Failed to insert admin notification for order cancel (admin_id: {$admin_id_to_notify}): " . $stmt_notify_admin->error);
                        }
                        $stmt_notify_admin->close();
                    } else {
                        error_log("Failed to prepare admin notification statement: " . $conn->error);
                    }
                } else {
                    error_log("No active admin found to send notification to for order #{$order_id} cancellation.");
                }
                // --- ADMIN NOTIFICATION END ---

                $conn->commit();
                $_SESSION['success_message'] = "Order #$order_id has been successfully cancelled.";
            } else {
                throw new Exception("Failed to cancel order #$order_id: " . $stmt_cancel_order->error);
            }
            $stmt_cancel_order->close();
        } else {
            throw new Exception("Order #$order_id cannot be cancelled as its status is '{$order_status_row['OrderStatus']}'. Only 'Pending' orders can be cancelled.");
        }

    } catch (Exception $e) {
        $conn->rollback(); // Rollback transaction on error
        $_SESSION['error_message'] = $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "Invalid request to cancel order.";
}

// Close database connection
if ($conn) {
    $conn->close();
}

// Redirect back to order details page or my_orders page
header("Location: order_details.php?order_id=$order_id");
exit();
?>
