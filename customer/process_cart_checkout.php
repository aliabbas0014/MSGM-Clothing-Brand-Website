<?php
session_start();
include("../includes/db.php");

// Ensure the user is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to proceed to checkout.";
    header("Location: login.php?redirect=" . urlencode("cart.php"));
    exit();
}

$customer_id = $_SESSION['customer_id'];
$total_amount = 0;
$order_items = [];

// Fetch all cart items for the customer
$sql_fetch_cart = "
    SELECT
        ci.cartitem_id,
        ci.Quantity,
        p.product_id,
        p.ProductName,
        p.Price,
        p.Size
    FROM
        cartitem ci
    JOIN
        cart c ON ci.cart_id = c.cart_id
    JOIN
        product p ON ci.product_id = p.product_id
    WHERE
        c.customer_id = ?";
$stmt_fetch_cart = $conn->prepare($sql_fetch_cart);
$stmt_fetch_cart->bind_param("i", $customer_id);
$stmt_fetch_cart->execute();
$result_fetch_cart = $stmt_fetch_cart->get_result();

if ($result_fetch_cart->num_rows == 0) {
    $_SESSION['error_message'] = "Your cart is empty. Nothing to checkout.";
    header('Location: cart.php');
    exit();
}

while ($row = $result_fetch_cart->fetch_assoc()) {
    $order_items[] = $row;
    $total_amount += ($row['Price'] * $row['Quantity']);
}
$stmt_fetch_cart->close();


// Start a transaction for atomicity
$conn->begin_transaction();

try {
    // 1. Create a new order in the 'orders' table
    $sql_order = "INSERT INTO orders (customer_id, OrderDate, PaymentStatus, TotalAmount) VALUES (?, NOW(), 'Pending', ?)";
    $stmt_order = $conn->prepare($sql_order);
    $stmt_order->bind_param("id", $customer_id, $total_amount);
    $stmt_order->execute();
    $order_id = $conn->insert_id;
    $stmt_order->close();

    // 2. Add all cart items to 'orderdetail' and clear them from cart
    foreach ($order_items as $item) {
        $sql_order_detail = "INSERT INTO orderdetails (order_id, product_id, Price, Quantity) VALUES (?, ?, ?, ?)";
        $stmt_order_detail = $conn->prepare($sql_order_detail);
        $stmt_order_detail->bind_param("iidi", $order_id, $item['product_id'], $item['Price'], $item['Quantity']);
        $stmt_order_detail->execute();
        $stmt_order_detail->close();

        // Remove item from cart (cartitem table)
        $sql_remove_cart_item = "DELETE FROM cartitem WHERE cartitem_id = ?";
        $stmt_remove_cart_item = $conn->prepare($sql_remove_cart_item);
        $stmt_remove_cart_item->bind_param("i", $item['cartitem_id']);
        $stmt_remove_cart_item->execute();
        $stmt_remove_cart_item->close();
    }

    $conn->commit(); // Commit the transaction

    // Store order_id in session for checkout
    $_SESSION['current_order_id'] = $order_id;
    $_SESSION['success_message'] = "Your cart has been processed into an order. Please complete checkout.";

    // Redirect to checkout page
    header('Location: checkout.php');
    exit();

} catch (Exception $e) {
    $conn->rollback(); // Rollback on error
    $_SESSION['error_message'] = "Error processing your cart: " . $e->getMessage();
    header('Location: cart.php');
    exit();
} finally {
    $conn->close();
}
?>