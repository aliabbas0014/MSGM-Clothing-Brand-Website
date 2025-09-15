<?php
session_start();
include('../includes/db.php');

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to delete orders.";
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $customer_id = $_SESSION['customer_id'];

    if (!is_numeric($order_id)) {
        $_SESSION['error_message'] = "Invalid order ID.";
        header('Location: my_orders.php');
        exit();
    }

    // First, verify the order belongs to the customer and is in 'Cancelled' status
    $sql_check_order = "SELECT OrderStatus FROM orders WHERE order_id = ? AND customer_id = ?";
    $stmt_check_order = $conn->prepare($sql_check_order);
    if ($stmt_check_order) {
        $stmt_check_order->bind_param("ii", $order_id, $customer_id);
        $stmt_check_order->execute();
        $result_check_order = $stmt_check_order->get_result();
        $order = $result_check_order->fetch_assoc();
        $stmt_check_order->close();

        if ($order && $order['OrderStatus'] === 'Cancelled') {
            // Delete order details first due to foreign key constraints
            $conn->begin_transaction();
            try {
                $sql_delete_details = "DELETE FROM orderdetails WHERE order_id = ?";
                $stmt_delete_details = $conn->prepare($sql_delete_details);
                $stmt_delete_details->bind_param("i", $order_id);
                $stmt_delete_details->execute();
                $stmt_delete_details->close();

                // Then delete the order itself
                $sql_delete_order = "DELETE FROM orders WHERE order_id = ? AND customer_id = ?";
                $stmt_delete_order = $conn->prepare($sql_delete_order);
                $stmt_delete_order->bind_param("ii", $order_id, $customer_id);
                $stmt_delete_order->execute();
                $stmt_delete_order->close();

                $conn->commit();
                $_SESSION['success_message'] = "Order #$order_id has been permanently deleted from your history.";
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = "Error deleting order: " . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = "Order not found, or it cannot be deleted (only cancelled orders can be removed).";
        }
    } else {
        $_SESSION['error_message'] = "Database error: Could not prepare order check statement. " . $conn->error;
    }
} else {
    $_SESSION['error_message'] = "Invalid request to delete order.";
}

$conn->close();
header('Location: my_orders.php');
exit();
?>