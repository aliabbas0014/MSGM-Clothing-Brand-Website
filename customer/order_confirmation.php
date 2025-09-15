<?php
session_start();
include('../includes/db.php');
include('../includes/header.php');

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to view your order confirmation.";
    header('Location: login.php');
    exit();
}

$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    $_SESSION['error_message'] = "No order specified for confirmation.";
    header('Location: ../index.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Fetch order details
$sql_order = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?";
$stmt_order = $conn->prepare($sql_order);
$stmt_order->bind_param("ii", $order_id, $customer_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();
$order = $result_order->fetch_assoc();
$stmt_order->close();

if (!$order) {
    $_SESSION['error_message'] = "Order not found or you don't have access to this order.";
    header('Location: ../index.php');
    exit();
}

// Fetch order items
$sql_order_items = "
    SELECT od.*, p.ProductName, p.Size, p.Image
    FROM orderdetails od
    JOIN product p ON od.product_id = p.product_id
    WHERE od.order_id = ?";
$stmt_order_items = $conn->prepare($sql_order_items);
$stmt_order_items->bind_param("i", $order_id);
$stmt_order_items->execute();
$result_order_items = $stmt_order_items->get_result();
$orderItems = $result_order_items->fetch_all(MYSQLI_ASSOC);
$stmt_order_items->close();

$conn->close(); // Close the database connection

// Clear any remaining success/error messages from checkout
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
?>

<div class="container mt-5">
    <h2>Order Confirmation</h2>
    <hr>

    <div class="alert alert-success" role="alert">
        Thank you for your order! Your order #<strong><?php echo htmlspecialchars($order['order_id']); ?></strong> has been placed successfully.
    </div>

    <h3>Order Details</h3>
    <p><strong>Order Date:</strong> <?php echo htmlspecialchars($order['OrderDate']); ?></p>
    <p><strong>Total Amount:</strong> <?php echo htmlspecialchars(number_format($order['TotalAmount'], 2)); ?> PKR</p>
    <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['PaymentMethod']); ?></p>
    <p><strong>Shipping Address:</strong> <?php echo htmlspecialchars($order['ShippingAddress']); ?></p>

    <h4>Items Ordered:</h4>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Product</th>
                <th>Size</th>
                <th>Quantity</th>
                <th>Price (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orderItems as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['ProductName']); ?></td>
                    <td><?php echo htmlspecialchars($item['Size']); ?></td>
                    <td><?php echo htmlspecialchars($item['Quantity']); ?></td>
                    <td><?php echo htmlspecialchars(number_format($item['Price'], 2)); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p class="mt-4">
        You will receive an email confirmation shortly (if email functionality is implemented).
    </p>
    <a href="../index.php" class="btn btn-primary">Continue Shopping</a>
</div>

<?php include('../includes/footer.php'); ?>