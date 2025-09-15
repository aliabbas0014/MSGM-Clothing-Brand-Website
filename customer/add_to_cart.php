<?php
session_start();
include("../includes/db.php");

// Ensure the user is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit();
}

$customer_id = $_SESSION['customer_id'];
$product_id = $_POST['product_id'] ?? null;
$quantity = $_POST['quantity'] ?? 1; // Default quantity to 1

if ($product_id === null || !is_numeric($product_id) || $product_id <= 0) {
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php') . "?cart_msg=" . urlencode("Invalid product selected.") . "&cart_status=error");
    exit();
}

if (!is_numeric($quantity) || $quantity <= 0) {
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php') . "?cart_msg=" . urlencode("Invalid quantity.") . "&cart_status=error");
    exit();
}

mysqli_autocommit($conn, FALSE); // Start transaction

try {
    // 1. Find or create the user's cart
    $cart_id = null;
    $sql_get_cart = "SELECT cart_id FROM cart WHERE customer_id = ?";
    $stmt_get_cart = $conn->prepare($sql_get_cart);
    $stmt_get_cart->bind_param("i", $customer_id);
    $stmt_get_cart->execute();
    $result_get_cart = $stmt_get_cart->get_result();

    if ($result_get_cart->num_rows > 0) {
        $row = $result_get_cart->fetch_assoc();
        $cart_id = $row['cart_id'];
    } else {
        // Create a new cart for the user
        $sql_create_cart = "INSERT INTO cart (customer_id, CreatedDate) VALUES (?, NOW())";
        $stmt_create_cart = $conn->prepare($sql_create_cart);
        $stmt_create_cart->bind_param("i", $customer_id);
        if (!$stmt_create_cart->execute()) {
            throw new Exception("Error creating cart: " . $stmt_create_cart->error);
        }
        $cart_id = $conn->insert_id; // Get the newly created cart_id
        $stmt_create_cart->close();
    }
    $stmt_get_cart->close();

    // 2. Check if the product already exists in the cart_item
    $sql_check_item = "SELECT cartitem_id, Quantity FROM cartitem WHERE cart_id = ? AND product_id = ?";
    $stmt_check_item = $conn->prepare($sql_check_item);
    $stmt_check_item->bind_param("ii", $cart_id, $product_id);
    $stmt_check_item->execute();
    $result_check_item = $stmt_check_item->get_result();

    if ($result_check_item->num_rows > 0) {
        // Product exists, update quantity
        $item = $result_check_item->fetch_assoc();
        $new_quantity = $item['Quantity'] + $quantity;
        $sql_update_item = "UPDATE cartitem SET Quantity = ? WHERE cartitem_id = ?";
        $stmt_update_item = $conn->prepare($sql_update_item);
        $stmt_update_item->bind_param("ii", $new_quantity, $item['cartitem_id']);
        if (!$stmt_update_item->execute()) {
            throw new Exception("Error updating cart item quantity: " . $stmt_update_item->error);
        }
        $stmt_update_item->close();
        $msg = "Product quantity updated in cart!";
    } else {
        // Product does not exist, add new item
        $sql_add_item = "INSERT INTO cartitem (cart_id, product_id, Quantity) VALUES (?, ?, ?)";
        $stmt_add_item = $conn->prepare($sql_add_item);
        $stmt_add_item->bind_param("iii", $cart_id, $product_id, $quantity);
        if (!$stmt_add_item->execute()) {
            throw new Exception("Error adding product to cart: " . $stmt_add_item->error);
        }
        $stmt_add_item->close();
        $msg = "Product added to cart successfully!";
    }
    $stmt_check_item->close();

    mysqli_commit($conn); // Commit transaction
    header("Location: cart.php?cart_msg=" . urlencode($msg) . "&cart_status=success");
    exit();

} catch (Exception $e) {
    mysqli_rollback($conn); // Rollback on error
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php') . "?cart_msg=" . urlencode("Failed to add to cart: " . $e->getMessage()) . "&cart_status=error");
    exit();
} finally {
    mysqli_autocommit($conn, TRUE); // Re-enable auto-commit
    $conn->close();
}
?>
