<?php
error_reporting(E_ALL); // Report all PHP errors
ini_set('display_errors', 1); // Display errors on the screen
session_start(); // Ensure session_start() is called only once

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}
include("../includes/db.php"); // Include database connection

$customer_orders_grouped = []; // This will hold customers who have orders, and their orders
$error_message = null;
$success_message = null;
$highlight_order_id = null; // Variable to store the ID of the order to highlight

// --- IMPORTANT NEW CODE TO MARK ORDER NOTIFICATIONS AS READ ---
if (isset($_SESSION['admin_id'])) {
    $admin_id_for_marking = $_SESSION['admin_id'];
    // Mark unread notifications related to orders as 'read'
    // This now correctly updates the 'is_read' column.
    $sql_mark_as_read = "UPDATE notifications_admin SET is_read = 1 WHERE admin_id = ? AND is_read = 0 AND message LIKE '%Order ID:%'";
    $stmt_mark_as_read = $conn->prepare($sql_mark_as_read);
    if ($stmt_mark_as_read) {
        $stmt_mark_as_read->bind_param("i", $admin_id_for_marking);
        if ($stmt_mark_as_read->execute()) {
            // Notifications successfully marked as read.
            // No need for a message, it's a silent update.
        } else {
            error_log("Error marking order notifications as read: " . $stmt_mark_as_read->error);
        }
        $stmt_mark_as_read->close();
    } else {
        error_log("Failed to prepare statement for marking order notifications as read: " . $conn->error);
    }
}


// --- Handle Order Deletion (only for Cancelled orders) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order_id'])) {
    $order_id_to_delete = $_POST['delete_order_id'];

    $conn->begin_transaction();

    try {
        $sql_check_status = "SELECT OrderStatus FROM orders WHERE order_id = ?";
        $stmt_check_status = $conn->prepare($sql_check_status);
        if (!$stmt_check_status) {
            throw new Exception("Database error preparing status check: " . $conn->error);
        }
        $stmt_check_status->bind_param("i", $order_id_to_delete);
        $stmt_check_status->execute();
        $result_status = $stmt_check_status->get_result();
        $order_status_row = $result_status->fetch_assoc();
        $stmt_check_status->close();

        if (!$order_status_row) {
            throw new Exception("Order #{$order_id_to_delete} not found.");
        }

        if ($order_status_row['OrderStatus'] !== 'Cancelled') {
            throw new Exception("Order #{$order_id_to_delete} cannot be deleted as its status is '" . htmlspecialchars($order_status_row['OrderStatus']) . "'. Only 'Cancelled' orders can be deleted.");
        }

        // --- IMPORTANT FIX: Delete related records in dependent tables first ---

        // 1. Delete from feedback
        $sql_delete_feedback = "DELETE FROM feedback WHERE order_id = ?";
        $stmt_delete_feedback = $conn->prepare($sql_delete_feedback);
        if ($stmt_delete_feedback) {
            $stmt_delete_feedback->bind_param("i", $order_id_to_delete);
            $stmt_delete_feedback->execute();
            $stmt_delete_feedback->close();
        } else {
            throw new Exception("Database error preparing delete statement for feedback: " . $conn->error);
        }

        // 2. Delete from notifications_customer (NEW ADDITION TO FIX FK ERROR)
        $sql_delete_notifications = "DELETE FROM notifications_customer WHERE order_id = ?";
        $stmt_delete_notifications = $conn->prepare($sql_delete_notifications);
        if ($stmt_delete_notifications) {
            $stmt_delete_notifications->bind_param("i", $order_id_to_delete);
            $stmt_delete_notifications->execute();
            $stmt_delete_notifications->close();
        } else {
            throw new Exception("Database error preparing delete statement for customer notifications: " . $conn->error);
        }

        // 3. Delete from orderdetails
        $sql_delete_order_details = "DELETE FROM orderdetails WHERE order_id = ?";
        $stmt_delete_order_details = $conn->prepare($sql_delete_order_details);
        if ($stmt_delete_order_details) {
            $stmt_delete_order_details->bind_param("i", $order_id_to_delete);
            $stmt_delete_order_details->execute();
            $stmt_delete_order_details->close();
        } else {
            throw new Exception("Database error preparing delete statement for order details: " . $conn->error);
        }

        // 4. Finally, delete from orders
        $sql_delete_order = "DELETE FROM orders WHERE order_id = ?";
        $stmt_delete_order = $conn->prepare($sql_delete_order);

        if ($stmt_delete_order) {
            $stmt_delete_order->bind_param("i", $order_id_to_delete);
            if ($stmt_delete_order->execute()) {
                $conn->commit();
                $_SESSION['success_message'] = "Order #{$order_id_to_delete} and all related data (details, feedback, notifications) deleted successfully.";
            } else {
                throw new Exception("Error deleting order: " . $stmt_delete_order->error);
            }
            $stmt_delete_order->close();
        } else {
            throw new Exception("Database error preparing delete statement for order: " . $conn->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = $e->getMessage();
    }

    header("Location: manage_orders.php");
    exit();
}

// --- Handle Order Status Updates (Confirm/Ship/Deliver/Cancel) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $action = $_POST['action'];
    $new_status = '';
    $archive_status = 0; // Default to not archived (FALSE)

    switch ($action) {
        case 'confirm':
            $new_status = 'Confirmed';
            break;
        case 'ship':
            $new_status = 'Shipped';
            break;
        case 'deliver':
            $new_status = 'Delivered';
            $archive_status = 1; // Mark as archived (TRUE) when delivered
            break;
        case 'cancel': // This 'cancel' action is no longer triggered by a button on this page
            $new_status = 'Cancelled';
            break;
        default:
            $_SESSION['error_message'] = "Invalid order action.";
            header("Location: manage_orders.php");
            exit();
    }

    $conn->begin_transaction();
    try {
        $sql_update_order = "UPDATE orders SET OrderStatus = ?, Completed = ? WHERE order_id = ?";
        $stmt_update_order = $conn->prepare($sql_update_order);
        if (!$stmt_update_order) {
            throw new Exception("Database error preparing update statement: " . $conn->error);
        }
        $stmt_update_order->bind_param("sii", $new_status, $archive_status, $order_id);
        if ($stmt_update_order->execute()) {
            $conn->commit();
            $_SESSION['success_message'] = "Order #{$order_id} status updated to '{$new_status}' successfully.";
        } else {
            throw new Exception("Error updating order status: " . $stmt_update_order->error);
        }
        $stmt_update_order->close();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = $e->getMessage();
    }

    // Redirect based on the updated order status
    // If an order is delivered, redirect to completed_orders.php
    if ($new_status === 'Delivered') {
        header("Location: completed_orders.php");
    } else {
        // Otherwise, stay on manage_orders.php for pending/active orders
        header("Location: manage_orders.php");
    }
    exit();
}


// Fetch success/error messages from session (after potential redirect)
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Check for highlight_order_id in GET parameters
if (isset($_GET['highlight_order_id']) && is_numeric($_GET['highlight_order_id'])) {
    $highlight_order_id = (int)$_GET['highlight_order_id'];
}


// Fetch only NOT archived orders along with customer details, and group them in PHP
// These are the "active" orders (Pending, Confirmed, Shipped, Cancelled)
$sql_fetch_active_orders = "
    SELECT
        o.order_id,
        o.OrderDate,
        o.TotalAmount,
        o.PaymentStatus,
        o.PaymentMethod,
        o.ShippingAddress,
        o.OrderStatus,
        c.customer_id,
        c.Name AS customer_name,
        c.Email AS customer_email,
        (
            SELECT p.ProductName
            FROM orderdetails od
            JOIN product p ON od.product_id = p.product_id
            WHERE od.order_id = o.order_id
            ORDER BY od.orderDetail_id ASC
            LIMIT 1
        ) AS first_product_name
    FROM
        orders o
    JOIN
        customer c ON o.customer_id = c.customer_id
    WHERE
        o.Completed = FALSE -- Only fetch orders that are not archived (i.e., not delivered)
    ORDER BY
        o.OrderDate DESC, o.order_id DESC, c.Name ASC"; // Order by date descending first, then order ID descending, then customer name


$result_active_orders = mysqli_query($conn, $sql_fetch_active_orders);

if ($result_active_orders) {
    if (mysqli_num_rows($result_active_orders) > 0) {
        while ($row = mysqli_fetch_assoc($result_active_orders)) {
            $customer_id = $row['customer_id'];

            if (!isset($customer_orders_grouped[$customer_id])) {
                $customer_orders_grouped[$customer_id] = [
                    'customer_id' => $customer_id,
                    'customer_name' => htmlspecialchars($row['customer_name']),
                    'customer_email' => htmlspecialchars($row['customer_email']),
                    'orders' => []
                ];
            }
            $customer_orders_grouped[$customer_id]['orders'][] = $row;
        }
    }
} else {
    $error_message = "Error fetching active orders: " . mysqli_error($conn);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Manage Pending Orders - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            /* Adjust this value if your navbar height changes */
            padding-top: 70px;
            /* Gives space for the fixed navbar */
        }

        .customer-section {
            border: 1px solid #dee2e6;
            margin-bottom: 30px;
            border-radius: 8px;
            background-color: #fcfcfc;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .customer-section-header {
            background-color: #e9ecef;
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .customer-section-body {
            padding: 20px;
        }

        .order-table th,
        .order-table td {
            vertical-align: middle;
            font-size: 0.9em;
        }

        .badge {
            font-size: 0.8em;
            padding: 0.4em 0.6em;
            border-radius: 0.35rem;
        }

        /* CSS for highlighting */
        .highlighted-order {
            background-color: #fff3cd; /* Light yellow for highlight */
            transition: background-color 1s ease-out; /* Smooth transition */
        }
    </style>
</head>

<body>

    <?php include 'includes/admin_navbar.php'; ?>

    <div class="container mt-5">
        <h1>Manage Pending Orders</h1>
        <p>View and manage all active orders (not yet delivered), grouped by customer.</p>

        <?php if ($error_message): ?>
            <div class="alert alert-danger mt-3"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="alert alert-success mt-3"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (empty($customer_orders_grouped)): ?>
            <div class="alert alert-info">No active orders found from any customers.</div>
        <?php else: ?>
            <?php foreach ($customer_orders_grouped as $customer_data): ?>
                <div class="customer-section">
                    <div class="customer-section-header">
                        <h5>
                            <i class="fas fa-user-circle me-2"></i>
                            <?php echo $customer_data['customer_name']; ?>
                            <small class="text-muted">(ID: <?php echo $customer_data['customer_id']; ?>)</small>
                        </h5>
                        <small class="text-muted"><?php echo $customer_data['customer_email']; ?></small>
                    </div>
                    <div class="customer-section-body">
                        <?php if (empty($customer_data['orders'])): ?>
                            <div class="alert alert-warning text-center">No active orders found for this customer.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover order-table">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Payment Status</th>
                                            <th>Order Status</th>
                                            <th>Method</th>
                                            <th>First Item</th>
                                            <th>Shipping Address</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($customer_data['orders'] as $order): ?>
                                            <!-- Add data-order-id attribute for JavaScript highlighting -->
                                            <tr data-order-id="<?php echo htmlspecialchars($order['order_id']); ?>">
                                                <td>#<?php echo htmlspecialchars($order['order_id']); ?></td>
                                                <td><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($order['OrderDate']))); ?></td>
                                                <td>Rs. <?php echo htmlspecialchars(number_format($order['TotalAmount'], 2)); ?></td>
                                                <td><span class="badge bg-<?php
                                                                            if ($order['PaymentStatus'] == 'Pending') echo 'warning';
                                                                            else if ($order['PaymentStatus'] == 'Completed') echo 'success';
                                                                            else if ($order['PaymentStatus'] == 'Cancelled') echo 'danger';
                                                                            else echo 'info';
                                                                            ?>"><?php echo htmlspecialchars($order['PaymentStatus']); ?></span></td>
                                                <td><span class="badge bg-<?php
                                                                            if ($order['OrderStatus'] == 'Pending') echo 'secondary';
                                                                            else if ($order['OrderStatus'] == 'Confirmed') echo 'primary';
                                                                            else if ($order['OrderStatus'] == 'Shipped') echo 'info';
                                                                            else if ($order['OrderStatus'] == 'Delivered') echo 'success';
                                                                            else if ($order['OrderStatus'] == 'Cancelled') echo 'danger';
                                                                            else echo 'light text-dark';
                                                                            ?>"><?php echo htmlspecialchars($order['OrderStatus'] ?: 'N/A'); ?></span></td>
                                                <td><?php echo htmlspecialchars($order['PaymentMethod'] ?: 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($order['first_product_name'] ?: 'N/A'); ?></td>
                                                <td><?php echo nl2br(htmlspecialchars($order['ShippingAddress'] ?: 'N/A')); ?></td>
                                                <td>
                                                    <a href="order_details.php?order_id=<?php echo htmlspecialchars($order['order_id']); ?>" class="btn btn-info btn-sm mb-1">View Details</a>

                                                    <?php if ($order['OrderStatus'] == 'Pending'): ?>
                                                        <form action="manage_orders.php" method="POST" style="display:inline-block;">
                                                            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                                                            <button type="submit" name="action" value="confirm" class="btn btn-primary btn-sm mb-1"
                                                                onclick="return confirm('Are you sure you want to CONFIRM Order #<?php echo htmlspecialchars($order['order_id']); ?>?');">
                                                                Confirm
                                                            </button>
                                                        </form>
                                                    <?php elseif ($order['OrderStatus'] == 'Confirmed'): ?>
                                                        <form action="manage_orders.php" method="POST" style="display:inline-block;">
                                                            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                                                            <button type="submit" name="action" value="ship" class="btn btn-warning btn-sm text-white mb-1"
                                                                onclick="return confirm('Are you sure you want to SHIP Order #<?php echo htmlspecialchars($order['order_id']); ?>?');">
                                                                Ship
                                                            </button>
                                                        </form>
                                                    <?php elseif ($order['OrderStatus'] == 'Shipped'): ?>
                                                        <form action="manage_orders.php" method="POST" style="display:inline-block;">
                                                            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                                                            <button type="submit" name="action" value="deliver" class="btn btn-success btn-sm mb-1"
                                                                onclick="return confirm('Are you sure you want to mark Order #<?php echo htmlspecialchars($order['order_id']); ?> as DELIVERED? It will be moved to Completed Orders.');">
                                                                Deliver
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <?php if ($order['OrderStatus'] === 'Cancelled'): // Delete button shown only for cancelled orders ?>
                                                        <form action="manage_orders.php" method="POST" style="display:inline-block; margin-left: 5px;">
                                                            <input type="hidden" name="delete_order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm mb-1"
                                                                onclick="return confirm('WARNING: Are you sure you want to PERMANENTLY delete Order #<?php echo htmlspecialchars($order['order_id']); ?>? This will also delete all associated order details, customer feedback, AND NOTIFICATIONS for this order. This action cannot be undone!');">
                                                                <i class="fas fa-trash-alt"></i> Delete
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get the order ID to highlight from the URL parameter
            const urlParams = new URLSearchParams(window.location.search);
            const highlightOrderId = urlParams.get('highlight_order_id');

            if (highlightOrderId) {
                // Find the table row with the matching data-order-id attribute
                const rowToHighlight = document.querySelector(`tr[data-order-id="${highlightOrderId}"]`);

                if (rowToHighlight) {
                    // Add the highlighting class
                    rowToHighlight.classList.add('highlighted-order');

                    // Scroll the row into view
                    // Using a slight delay can sometimes help with rendering if Bootstrap is still initializing layout
                    setTimeout(() => {
                        rowToHighlight.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 100);

                    // Remove the highlight after a few seconds
                    setTimeout(() => {
                        rowToHighlight.classList.remove('highlighted-order');
                    }, 5000); // Highlight for 5 seconds
                }
            }
        });
    </script>
</body>

</html>
