<?php
session_start();
include('../includes/db.php'); 
include('../includes/header.php'); 

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to proceed to checkout.";
    header('Location: login.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];
$order_id = $_SESSION['current_order_id'] ?? null; // Get order ID from session

if (!$order_id) {
    $_SESSION['error_message'] = "No order found to checkout. Please add items to your cart or use 'Buy Now'.";
    header('Location: ../index.php'); // Redirect if no order is being processed
    exit();
}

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

// Fetch customer details for shipping address (if not already stored for the customer)
$sql_customer = "SELECT Name, Email, Phone, Address FROM customer WHERE customer_id = ?";
$stmt_customer = $conn->prepare($sql_customer);
$stmt_customer->bind_param("i", $customer_id);
$stmt_customer->execute();
$result_customer = $stmt_customer->get_result();
$customer = $result_customer->fetch_assoc();
$stmt_customer->close();

$conn->close(); // Close the database connection as it's no longer needed for this page render
?>

<div class="container mt-5">
    <h2>Checkout</h2>
    <hr>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger">
            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>

    <h3>Order Summary (Order #<?php echo htmlspecialchars($order['order_id']); ?>)</h3>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Product</th>
                <th>Size</th>
                <th>Quantity</th>
                <th>Price (PKR)</th>
                <th>Subtotal (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orderItems as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['ProductName']); ?></td>
                    <td><?php echo htmlspecialchars($item['Size']); ?></td>
                    <td><?php echo htmlspecialchars($item['Quantity']); ?></td>
                    <td><?php echo htmlspecialchars(number_format($item['Price'], 2)); ?></td>
                    <td><?php echo htmlspecialchars(number_format($item['Price'] * $item['Quantity'], 2)); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="text-right">Total Amount:</th>
                <th><?php echo htmlspecialchars(number_format($order['TotalAmount'], 2)); ?> PKR</th>
            </tr>
        </tfoot>
    </table>

    <hr>

    <h3>Shipping Information</h3>
    <form action="process_order.php" method="post">
        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">

        <div class="mb-3">
            <label for="shipping_name" class="form-label">Name</label>
            <input type="text" class="form-control" id="shipping_name" name="shipping_name" value="<?php echo htmlspecialchars($customer['Name'] ?? ''); ?>" required>
        </div>
        <div class="mb-3">
            <label for="shipping_email" class="form-label">Email</label>
            <input type="email" class="form-control" id="shipping_email" name="shipping_email" value="<?php echo htmlspecialchars($customer['Email'] ?? ''); ?>" required>
        </div>
        <div class="mb-3">
            <label for="shipping_phone" class="form-label">Phone</label>
            <input type="text" class="form-control" id="shipping_phone" name="shipping_phone" value="<?php echo htmlspecialchars($customer['Phone'] ?? ''); ?>" required>
        </div>
        <div class="mb-3">
            <label for="shipping_address" class="form-label">Shipping Address</label>
            <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" required><?php echo htmlspecialchars($customer['Address'] ?? ''); ?></textarea>
        </div>

        <hr>

        <h3>Payment Method</h3>
        <div class="mb-3">
            <label for="payment_method" class="form-label">Select Payment Method</label>
            <select class="form-select" id="payment_method" name="payment_method" required>
                <option value="">Choose...</option>
                <option value="Cash on Delivery">Cash on Delivery</option>
                </select>
        </div>

        <button type="submit" name="place_order" class="btn btn-primary btn-lg">Place Order</button>
    </form>
</div>

<?php include('../includes/footer.php');?>