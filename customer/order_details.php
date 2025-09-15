<?php
session_start(); 
include('../includes/db.php'); 
include('../includes/header.php'); 

// Ensure the user is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to view order details.";
    // Redirect with the order_id so they can come back to this specific order after login
    header('Location: login.php?redirect=' . urlencode('order_details.php?order_id=' . ($_GET['order_id'] ?? '')));
    exit();
}

$customer_id = $_SESSION['customer_id'];
$order_id = $_GET['order_id'] ?? null;

// Validate order_id
if (!$order_id || !is_numeric($order_id)) {
    $_SESSION['error_message'] = "Invalid order ID provided.";
    header('Location: my_orders.php'); // Redirect to order history if ID is bad
    exit();
}

$order = null;
$orderItems = [];

// Fetch order details
$sql_order = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?";
$stmt_order = $conn->prepare($sql_order);
if ($stmt_order) {
    $stmt_order->bind_param("ii", $order_id, $customer_id);
    $stmt_order->execute();
    $result_order = $stmt_order->get_result();
    $order = $result_order->fetch_assoc();
    $stmt_order->close();
} else {
    $_SESSION['error_message'] = "Database error: Could not prepare order fetch statement. " . $conn->error;
    header('Location: my_orders.php');
    exit();
}


// Check if the order exists and belongs to the current customer
if (!$order) {
    $_SESSION['error_message'] = "Order not found or you don't have access to this order.";
    header('Location: my_orders.php');
    exit();
}

// Fetch order items (corrected table name to 'orderdetails' with 's')
$sql_order_items = "
    SELECT od.*, p.ProductName, p.Size, p.Image
    FROM orderdetails od
    JOIN product p ON od.product_id = p.product_id
    WHERE od.order_id = ?";
$stmt_order_items = $conn->prepare($sql_order_items);
if ($stmt_order_items) {
    $stmt_order_items->bind_param("i", $order_id);
    $stmt_order_items->execute();
    $result_order_items = $stmt_order_items->get_result();
    $orderItems = $result_order_items->fetch_all(MYSQLI_ASSOC);
    $stmt_order_items->close();
} else {
    $_SESSION['error_message'] = "Database error: Could not fetch order items. " . $conn->error;
}

$conn->close(); // Close the database connection once all data is fetched
?>

<div class="container mt-5">
    <h2>Order Details for Order #<?php echo htmlspecialchars($order['order_id']); ?></h2>
    <hr>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success mt-3">
            <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger mt-3">
            <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6">
            <h4>Order Information</h4>
            <p><strong>Order Date:</strong> <?php echo htmlspecialchars(date('F j, Y, g:i a', strtotime($order['OrderDate']))); ?></p>
            <p><strong>Total Amount:</strong> Rs. <?php echo htmlspecialchars(number_format($order['TotalAmount'], 2)); ?></p>
            <p><strong>Payment Status:</strong> <span class="badge bg-<?php
                if ($order['PaymentStatus'] == "'Pending'") echo 'warning';
                else if ($order['PaymentStatus'] == 'Completed') echo 'success';
                else if ($order['PaymentStatus'] == 'Cancelled') echo 'danger';
                else echo 'info';
            ?>"><?php echo htmlspecialchars($order['PaymentStatus']); ?></span></p>
            <p><strong>Order Status:</strong> <span class="badge bg-<?php
                if ($order['OrderStatus'] == "'Pending'") echo 'secondary';
                else if ($order['OrderStatus'] == 'Confirmed') echo 'primary';
                else if ($order['OrderStatus'] == 'Shipped') echo 'info';
                else if ($order['OrderStatus'] == 'Delivered') echo 'success';
                else if ($order['OrderStatus'] == 'Cancelled') echo 'danger';
                else echo 'light text-dark';
            ?>"><?php echo htmlspecialchars($order['OrderStatus'] ?: 'N/A'); ?></span></p>
            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['PaymentMethod'] ?: 'N/A'); ?></p>
        </div>
        <div class="col-md-6">
            <h4>Shipping Information</h4>
            <p><strong>Shipping Address:</strong> <?php echo nl2br(htmlspecialchars($order['ShippingAddress'] ?: 'N/A')); ?></p>
        </div>
    </div>

    <h4>Items in this Order:</h4>
    <?php if (empty($orderItems)): ?>
        <p class="alert alert-warning">No items found for this order.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Product Image</th>
                        <th>Product Name</th>
                        <th>Size</th>
                        <th>Quantity</th>
                        <th>Price (PKR)</th>
                        <th>Subtotal (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td>
                                <img src="../assets/category_images/<?= htmlspecialchars($item['Image']) ?>" alt="<?= htmlspecialchars($item['ProductName']) ?>" style="width: 50px; height: 50px; object-fit: cover;">
                            </td>
                            <td><?php echo htmlspecialchars($item['ProductName']); ?></td>
                            <td><?php echo htmlspecialchars($item['Size'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($item['Quantity']); ?></td>
                            <td>Rs. <?php echo htmlspecialchars(number_format($item['Price'], 2)); ?></td>
                            <td>Rs. <?php echo htmlspecialchars(number_format($item['Price'] * $item['Quantity'], 2)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="text-center mt-4">
        <?php
        if ($order['OrderStatus'] == "'Pending'"):
        ?>
            <form action="cancel_order.php" method="POST" style="display:inline-block; margin-right: 10px;">
                <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                <button type="submit" class="btn btn-danger"
                        onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.');">
                    <i class="fas fa-times-circle"></i> Cancel Order
                </button>
            </form>
        <?php endif; ?>

        <a href="my_orders.php" class="btn btn-secondary">Back to My Orders</a>
        <a href="../index.php" class="btn btn-primary">Continue Shopping</a>
    </div>
</div>

<?php include('../includes/footer.php');?>
