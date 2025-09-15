<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); 

$order = null;
$order_items = [];
$error_message = null;
$success_message = null;

// --- NEW FUNCTION: Insert Customer Notification ---
/**
 * Inserts a notification into the notifications_customer table.
 * @param mysqli $conn The database connection object.
 * @param int $customer_id The ID of the customer to notify.
 * @param int $order_id The ID of the order related to the notification.
 * @param string $message The notification message.
 * @return bool True on success, false on failure.
 */
function insertCustomerNotification($conn, $customer_id, $order_id, $message) {
    $stmt_notify = $conn->prepare("INSERT INTO notifications_customer (customer_id, order_id, message, status) VALUES (?, ?, ?, 'unread')");
    if ($stmt_notify) {
        $stmt_notify->bind_param("iis", $customer_id, $order_id, $message);
        if ($stmt_notify->execute()) {
            $stmt_notify->close();
            return true;
        } else {
            error_log("Failed to insert customer notification: " . $stmt_notify->error);
            $stmt_notify->close();
            return false;
        }
    } else {
        error_log("Failed to prepare customer notification statement: " . $conn->error);
        return false;
    }
}


// Handle status updates BEFORE fetching details to show updated status immediately
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['action'])) {
    $order_id_post = $_POST['order_id'];
    $action = $_POST['action']; // 'confirm' or 'cancel'

    $new_order_status = '';
    $payment_status_update = ''; // Initialize for clarity

    // First, fetch the current OrderStatus, PaymentStatus, and customer_id
    $current_payment_status = '';
    $current_order_status = '';
    $customer_id_for_notification = null; // To store customer_id

    $stmt_current_full_status = $conn->prepare("SELECT PaymentStatus, OrderStatus, customer_id FROM orders WHERE order_id = ?");
    if ($stmt_current_full_status) {
        $stmt_current_full_status->bind_param("i", $order_id_post);
        $stmt_current_full_status->execute();
        $stmt_current_full_status->bind_result($current_payment_status, $current_order_status, $customer_id_for_notification);
        $stmt_current_full_status->fetch();
        $stmt_current_full_status->close();
    } else {
        $_SESSION['error_message'] = "Database error fetching current order status: " . $conn->error;
        header("Location: order_details.php?order_id=" . $order_id_post);
        exit();
    }

    // Server-side validation based on current order status
    $notification_message = ''; // Message for customer notification

    if ($action === 'confirm') {
        // Prevent confirmation if order is already cancelled, confirmed, shipped, or delivered
        if (in_array($current_order_status, ['Confirmed', 'Shipped', 'Delivered', 'Cancelled'])) {
            $_SESSION['error_message'] = "Cannot confirm Order #" . htmlspecialchars($order_id_post) . " as its status is '" . htmlspecialchars($current_order_status) . "'.";
            header("Location: order_details.php?order_id=" . $order_id_post);
            exit();
        }

        $new_order_status = 'Confirmed';
        // If current payment is pending and we confirm order, make payment completed
        if ($current_payment_status === 'Pending') {
            $payment_status_update = 'Completed';
        } else {
            $payment_status_update = $current_payment_status; // Keep existing payment status if not pending
        }
        $notification_message = "Your Order #{$order_id_post} has been CONFIRMED. Payment status: {$payment_status_update}.";

    } elseif ($action === 'cancel') {
        // Prevent cancellation if order is already cancelled, shipped, or delivered
        if (in_array($current_order_status, ['Cancelled', 'Shipped', 'Delivered'])) {
            $_SESSION['error_message'] = "Order #" . htmlspecialchars($order_id_post) . " cannot be cancelled as its status is '" . htmlspecialchars($current_order_status) . "'.";
            header("Location: order_details.php?order_id=" . $order_id_post);
            exit();
        }

        $new_order_status = 'Cancelled';
        $payment_status_update = 'Cancelled'; // If order is cancelled, payment status should also be cancelled
        $notification_message = "Your Order #{$order_id_post} has been CANCELLED.";

    } else {
        $_SESSION['error_message'] = "Invalid action specified.";
        header("Location: order_details.php?order_id=" . $order_id_post);
        exit();
    }

    if (!empty($new_order_status)) {
        // Prepare the SQL to update both OrderStatus and PaymentStatus
        $sql_update_status = "UPDATE orders SET OrderStatus = ?, PaymentStatus = ? WHERE order_id = ?";
        $stmt_update = $conn->prepare($sql_update_status);
        if ($stmt_update) {
            $stmt_update->bind_param("ssi", $new_order_status, $payment_status_update, $order_id_post);
            if ($stmt_update->execute()) {
                $_SESSION['success_message'] = "Order status updated to '" . htmlspecialchars($new_order_status) . "'.";

                // --- NEW: Insert customer notification here ---
                if ($customer_id_for_notification !== null) {
                    insertCustomerNotification($conn, $customer_id_for_notification, $order_id_post, $notification_message);
                } else {
                    error_log("Customer ID not found for order #{$order_id_post} when attempting to send notification.");
                }

                // Redirect back to the order details page to show the updated status
                header("Location: order_details.php?order_id=" . $order_id_post);
                exit();
            } else {
                $_SESSION['error_message'] = "Error updating order status: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $_SESSION['error_message'] = "Database error preparing update statement: " . $conn->error;
        }
    }
    // If there was an error during POST, fall through to display it
    header("Location: order_details.php?order_id=" . $order_id_post);
    exit();
}


// Fetch success/error messages from session (after potential redirection from POST or other pages)
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Clear it after displaying
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']); // Clear it after displaying
}


if (isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];

    // Fetch order details including customer info and the new OrderStatus
    $sql_fetch_order = "
        SELECT
            o.*,
            c.Name AS customer_name,
            c.Email AS customer_email,
            c.Phone AS customer_phone,
            c.Address AS customer_address
        FROM
            orders o
        JOIN
            customer c ON o.customer_id = c.customer_id
        WHERE
            o.order_id = ?";
    
    $stmt_order = $conn->prepare($sql_fetch_order);
    if ($stmt_order) {
        $stmt_order->bind_param("i", $order_id);
        $stmt_order->execute();
        $result_order = $stmt_order->get_result();
        $order = $result_order->fetch_assoc();
        $stmt_order->close();
    } else {
        $error_message = "Database error fetching order details: " . $conn->error;
    }

    if ($order) {
        // Fetch order items
        $sql_fetch_items = "
            SELECT
                od.Quantity,
                od.Price,
                p.ProductName,
                p.Size
            FROM
                orderdetails od
            JOIN
                product p ON od.product_id = p.product_id
            WHERE
                od.order_id = ?";
        
        $stmt_items = $conn->prepare($sql_fetch_items);
        if ($stmt_items) {
            $stmt_items->bind_param("i", $order_id);
            $stmt_items->execute();
            $result_items = $stmt_items->get_result();
            while ($row = $result_items->fetch_assoc()) {
                $order_items[] = $row;
            }
            $stmt_items->close();
        } else {
            $error_message = "Database error fetching order items: " . $conn->error;
        }
    } else {
        $error_message = "Order not found or invalid ID.";
    }
} else {
    $error_message = "No order ID provided.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 70px;
        }
        .order-detail-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            background-color: #ffffff;
        }
        .order-detail-card h3 {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .order-items-table th, .order-items-table td {
            vertical-align: middle;
        }
        .small-badge {
            padding: .2em .5em; 
            font-size: 0.75em; 
            vertical-align: middle; 
            line-height: 1; 
        }
    </style>
</head>
<body>
    <?php include 'includes/admin_navbar.php'; ?>
    <div class="container mt-5">
        <h2>Order Details <small class="text-muted">#<?php echo htmlspecialchars($order_id ?? 'N/A'); ?></small></h2>

        <?php if ($error_message): ?>
            <div class="alert alert-danger mt-3"><?php echo $error_message; ?></div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="alert alert-success mt-3"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if ($order): ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="order-detail-card">
                        <h3><i class="fas fa-info-circle me-2"></i>Order Information</h3>
                        <p><strong>Order ID:</strong> #<?php echo htmlspecialchars($order['order_id']); ?></p>
                        <p><strong>Order Date:</strong> <?php echo htmlspecialchars(date('M d, Y H:i', strtotime($order['OrderDate']))); ?></p>
                        <p><strong>Total Amount:</strong> Rs. <?php echo htmlspecialchars(number_format($order['TotalAmount'], 2)); ?></p>
                        <p><strong>Payment Status:</strong> <span class="badge bg-<?php
                            if ($order['PaymentStatus'] == 'Pending') echo 'warning';
                            else if ($order['PaymentStatus'] == 'Completed') echo 'success';
                            else if ($order['PaymentStatus'] == 'Cancelled') echo 'danger';
                            else echo 'info';
                        ?>"><?php echo htmlspecialchars($order['PaymentStatus']); ?></span></p>
                        <p><strong>Order Status:</strong> <span class="badge bg-<?php
                            if ($order['OrderStatus'] == 'Pending') echo 'secondary';
                            else if ($order['OrderStatus'] == 'Confirmed') echo 'primary';
                            else if ($order['OrderStatus'] == 'Shipped') echo 'info';
                            else if ($order['OrderStatus'] == 'Delivered') echo 'success';
                            else if ($order['OrderStatus'] == 'Cancelled') echo 'danger';
                            else echo 'light text-dark';
                        ?>"><?php echo htmlspecialchars($order['OrderStatus'] ?: 'N/A'); ?></span></p>
                        <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['PaymentMethod'] ?: 'N/A'); ?></p>
                        <p><strong>Shipping Address:</strong> <br><?php echo nl2br(htmlspecialchars($order['ShippingAddress'] ?: 'N/A')); ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="order-detail-card">
                        <h3><i class="fas fa-user-alt me-2"></i>Customer Information</h3>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone'] ?: 'N/A'); ?></p>
                        <p><strong>Customer Address:</strong> <br><?php echo nl2br(htmlspecialchars($order['customer_address'] ?: 'N/A')); ?></p>
                    </div>
                </div>
            </div>

            <div class="order-detail-card mt-4">
                <h3><i class="fas fa-box-open me-2"></i>Products in this Order</h3>
                <?php if (empty($order_items)): ?>
                    <p class="alert alert-warning text-center">No products found for this order.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover order-items-table">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Size</th>
                                    <th>Quantity</th>
                                    <th>Price per item</th>
                                    <th>Total Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['ProductName']); ?></td>
                                        <td><?php echo htmlspecialchars($item['Size'] ?: 'N/A'); ?></td>
                                        <td><?php htmlspecialchars($item['Quantity']); ?></td>
                                        <td>Rs. <?php echo htmlspecialchars(number_format($item['Price'], 2)); ?></td>
                                        <td>Rs. <?php echo htmlspecialchars(number_format($item['Price'] * $item['Quantity'], 2)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="order-detail-card mt-4">
                <h3><i class="fas fa-cogs me-2"></i>Update Order Status</h3>
                <p>Current Order Status: <strong><?php echo htmlspecialchars($order['OrderStatus'] ?: 'N/A'); ?></strong></p>
                
                <?php 
                // Only show buttons if the order is not yet Confirmed, Shipped, Delivered, or Cancelled
                $can_change_status = !in_array($order['OrderStatus'], ['Confirmed', 'Shipped', 'Delivered', 'Cancelled']);
                ?>

                <form action="order_details.php?order_id=<?php echo htmlspecialchars($order['order_id']); ?>" method="POST" class="d-inline-block me-2">
                    <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                    <input type="hidden" name="action" value="confirm">
                    <button type="submit" class="btn btn-success"
                        <?php echo $can_change_status ? '' : 'disabled'; ?>
                        onclick="return confirm('Are you sure you want to CONFIRM this order? This will mark it as Confirmed.');">
                        <i class="fas fa-check-circle"></i> Confirm Order
                    </button>
                </form>
                <form action="order_details.php?order_id=<?php echo htmlspecialchars($order['order_id']); ?>" method="POST" class="d-inline-block">
                    <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-danger"
                        <?php echo $can_change_status ? '' : 'disabled'; ?>
                        onclick="return confirm('Are you sure you want to CANCEL this order? This will mark it as Cancelled.');">
                        <i class="fas fa-times-circle"></i> Cancel Order
                    </button>
                </form>
                <p class="mt-3">
                    <a href="manage_orders.php" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Back to Pending Orders
                    </a>
                    <a href="completed_orders.php" class="btn btn-info">
                        <i class="fas fa-list-alt"></i> View Completed Orders
                    </a>
                </p>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center mt-4" role="alert">
                Order details could not be loaded. Please ensure a valid order ID is provided.
                <p><a href="manage_orders.php" class="btn btn-primary mt-2">Back to Pending Orders</a></p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// Close the database connection at the very end
if ($conn) {
    $conn->close();
}
?>