<?php
session_start();
include("../includes/db.php");

// Ensure the user is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?redirect=" . urlencode("cart.php"));
    exit();
}

$customer_id = $_SESSION['customer_id'];
$cartitem_id = $_POST['cartitem_id'] ?? null;

if ($cartitem_id === null || !is_numeric($cartitem_id) || $cartitem_id <= 0) {
    header("Location: cart.php?cart_msg=" . urlencode("Invalid item to remove.") . "&cart_status=error");
    exit();
}

mysqli_autocommit($conn, FALSE); // Start transaction

try {
    // 1. Verify that the cart item belongs to the current user's cart
    // This is a crucial security step to prevent users from deleting others' cart items
    $sql_verify = "
        SELECT ci.cartitem_id
        FROM cartitem ci
        JOIN cart c ON ci.cart_id = c.cart_id
        WHERE ci.cartitem_id = ? AND c.customer_id = ?";
    $stmt_verify = $conn->prepare($sql_verify);
    $stmt_verify->bind_param("ii", $cartitem_id, $customer_id);
    $stmt_verify->execute();
    $result_verify = $stmt_verify->get_result();

    if ($result_verify->num_rows === 0) {
        // Item not found or does not belong to this user
        throw new Exception("Unauthorized attempt to remove cart item or item not found.");
    }
    $stmt_verify->close();

    // 2. Delete the item from cartitem table
    $sql_delete = "DELETE FROM cartitem WHERE cartitem_id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $cartitem_id);

    if (!$stmt_delete->execute()) {
        throw new Exception("Error removing item from cart: " . $stmt_delete->error);
    }
    $stmt_delete->close();

    mysqli_commit($conn); // Commit transaction
    header("Location: cart.php?cart_msg=" . urlencode("Product removed from cart.") . "&cart_status=success");
    exit();

} catch (Exception $e) {
    mysqli_rollback($conn); // Rollback on error
    header("Location: cart.php?cart_msg=" . urlencode("Failed to remove from cart: " . $e->getMessage()) . "&cart_status=error");
    exit();
} finally {
    mysqli_autocommit($conn, TRUE); // Re-enable auto-commit
    $conn->close();
}
?>
