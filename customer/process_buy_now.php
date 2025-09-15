<?php
session_start();
include('../includes/db.php'); 

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to proceed with your purchase.";
    header('Location: login.php?redirect=' . urlencode('product_details.php?product_id=' . $_POST['product_id']));
    exit();
}

if (isset($_POST['buy_now'])) {
    $customer_id = $_SESSION['customer_id'];
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $quantity = mysqli_real_escape_string($conn, $_POST['quantity'] ?? 1); // Default to 1 if not provided

    // Fetch product details to get the price
    $sql_product = "SELECT Price FROM product WHERE product_id = ?";
    $stmt_product = $conn->prepare($sql_product);
    $stmt_product->bind_param("i", $product_id);
    $stmt_product->execute();
    $result_product = $stmt_product->get_result();
    $product = $result_product->fetch_assoc();
    $stmt_product->close();

    if (!$product) {
        $_SESSION['error_message'] = "Product not found.";
        header('Location: product_details.php?product_id=' . $product_id); // Redirect back or to an error page
        exit();
    }

    $price = $product['Price'];
    $totalAmount = $price * $quantity;

    // Start a transaction for atomicity (using mysqli)
    $conn->begin_transaction();

    try {
        // 1. Create a new order in the 'orders' table
        $sql_order = "INSERT INTO orders (customer_id, OrderDate, PaymentStatus, TotalAmount) VALUES (?, NOW(), 'Pending', ?)";
        $stmt_order = $conn->prepare($sql_order);
        $stmt_order->bind_param("id", $customer_id, $totalAmount); // 'i' for int, 'd' for double/decimal
        $stmt_order->execute();
        $order_id = $conn->insert_id; // Get the ID of the newly created order
        $stmt_order->close();

        // 2. Add the product to 'orderdetail'
        $sql_order_detail = "INSERT INTO orderdetails (order_id, product_id, Price, Quantity) VALUES (?, ?, ?, ?)";
        $stmt_order_detail = $conn->prepare($sql_order_detail);
        $stmt_order_detail->bind_param("iidi", $order_id, $product_id, $price, $quantity); // 'i' int, 'i' int, 'd' decimal, 'i' int
        $stmt_order_detail->execute();
        $stmt_order_detail->close();

        $conn->commit(); // Commit the transaction

        // Store order_id in session for checkout
        $_SESSION['current_order_id'] = $order_id;
        $_SESSION['success_message'] = "Order initiated successfully. Please complete checkout.";

        // Redirect to checkout page
        header('Location: checkout.php');
        exit();

    } catch (Exception $e) { // Catch generic exception for transaction handling
        $conn->rollback(); // Rollback on error
        $_SESSION['error_message'] = "Error processing your order: " . $e->getMessage();
        header('Location: product_details.php?product_id=' . $product_id); // Redirect back or to an error page
        exit();
    } finally {
        $conn->close();
    }
} else {
    $_SESSION['error_message'] = "Invalid request.";
    header('Location: ../index.php'); // Or wherever appropriate
    exit();
}
?>