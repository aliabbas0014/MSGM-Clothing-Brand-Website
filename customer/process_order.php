<?php
session_start();
include('../includes/db.php');

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to finalize your order.";
    header('Location: login.php');
    exit();
}

if (isset($_POST['place_order'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $shipping_name = mysqli_real_escape_string($conn, $_POST['shipping_name']);
    $shipping_email = mysqli_real_escape_string($conn, $_POST['shipping_email']);
    $shipping_phone = mysqli_real_escape_string($conn, $_POST['shipping_phone']);
    $shipping_address = mysqli_real_escape_string($conn, $_POST['shipping_address']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $customer_id = $_SESSION['customer_id'];

    if (empty($order_id) || empty($shipping_name) || empty($shipping_address) || empty($payment_method) || empty($shipping_email) || empty($shipping_phone)) {
        $_SESSION['error_message'] = "Please fill in all required shipping and payment fields.";
        header('Location: checkout.php');
        exit();
    }

    try {
        $sql_update_order = "
            UPDATE orders
            SET ShippingAddress = ?,
                PaymentMethod = ?,
                PaymentStatus = 'Pending'
            WHERE order_id = ? AND customer_id = ?
        ";
        $stmt_update_order = $conn->prepare($sql_update_order);
        $stmt_update_order->bind_param("ssii", $shipping_address, $payment_method, $order_id, $customer_id);
        $stmt_update_order->execute();
        $stmt_update_order->close();

        // Send notification to all admins, setting 'status' to 'new_order' and 'is_read' to 0
        // Get customer name
        $result = mysqli_query($conn, "SELECT Name FROM customer WHERE customer_id = $customer_id");
        $row = mysqli_fetch_assoc($result);
        $customer_name = $row['Name'];
        $message = "🛒 New order placed by <b>" . htmlspecialchars($customer_name) . "</b> (Order ID: <b>" . htmlspecialchars($order_id) . "</b>)";

        // Insert into notifications_admin for each admin
        $admin_result = mysqli_query($conn, "SELECT admin_id FROM admin");
        while ($admin = mysqli_fetch_assoc($admin_result)) {
            $admin_id = $admin['admin_id'];
            // Explicitly set is_read = 0 and status = 'new_order'
            // Using prepared statement for insertion to prevent SQL injection for message
            $sql_insert_notification = "INSERT INTO notifications_admin (admin_id, message, status, is_read) VALUES (?, ?, 'new_order', 0)";
            $stmt_insert_notification = $conn->prepare($sql_insert_notification);
            if ($stmt_insert_notification) {
                $stmt_insert_notification->bind_param("is", $admin_id, $message);
                $stmt_insert_notification->execute();
                $stmt_insert_notification->close();
            } else {
                error_log("Failed to prepare notification insert statement: " . $conn->error);
            }
        }

        unset($_SESSION['current_order_id']);

        $_SESSION['success_message'] = "Your order has been placed successfully!";
        header('Location: order_confirmation.php?order_id=' . $order_id);
        exit();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error placing your order: " . $e->getMessage();
        header('Location: checkout.php');
        exit();
    } finally {
        // Only close connection if it's still open and valid
        if ($conn && $conn->ping()) {
            $conn->close();
        }
    }
} else {
    $_SESSION['error_message'] = "Invalid request to process order.";
    header('Location: ../index.php');
    exit();
}
