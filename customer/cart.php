<?php
session_start();

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to view your cart.";
    header("Location: login.php?redirect=" . urlencode("cart.php"));
    exit();
}

include("../includes/db.php");
include("../includes/header.php"); 


$customer_id = $_SESSION['customer_id'];
$cart_items = [];
$total_amount = 0;
$cart_msg = $_GET['cart_msg'] ?? '';
$cart_status = $_GET['cart_status'] ?? ''; // 'success' or 'error'

// Fetch cart items for the logged-in customer
$sql_fetch_cart = "
    SELECT
        ci.cartitem_id,
        ci.Quantity,
        p.product_id,
        p.ProductName,
        p.Description,
        p.Price,
        p.Image,
        p.Size
    FROM
        cartitem ci
    JOIN
        cart c ON ci.cart_id = c.cart_id
    JOIN
        product p ON ci.product_id = p.product_id
    WHERE
        c.customer_id = ?
    ORDER BY ci.cartitem_id DESC"; // Order by most recently added to cart

$stmt_fetch_cart = $conn->prepare($sql_fetch_cart);

if ($stmt_fetch_cart) {
    $stmt_fetch_cart->bind_param("i", $customer_id);
    $stmt_fetch_cart->execute();
    $result_fetch_cart = $stmt_fetch_cart->get_result();

    while ($row = $result_fetch_cart->fetch_assoc()) {
        $cart_items[] = $row;
        $total_amount += ($row['Price'] * $row['Quantity']);
    }
    $stmt_fetch_cart->close();
} else {
    $cart_msg = "Error fetching cart items: " . $conn->error;
    $cart_status = "error";
}
?>

<div class="container my-5">
    <h2 class="text-center mb-4">Your Shopping Cart</h2>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success mt-3" id="cartResponseMsgSuccess">
            <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger mt-3" id="cartResponseMsgError">
            <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <?php if ($cart_msg): // Legacy cart_msg from URL, if any ?>
        <div class="alert alert-<?= ($cart_status == 'success') ? 'success' : 'danger'; ?> mt-3" id="cartResponseMsgUrl">
            <?= htmlspecialchars($cart_msg); ?>
        </div>
    <?php endif; ?>


    <?php if (empty($cart_items)): ?>
        <p class="text-center alert alert-info">Your cart is empty. Start shopping!</p>
        <div class="text-center mt-4">
            <a href="../index.php" class="btn btn-primary btn-lg">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <?php foreach ($cart_items as $item): ?>
                    <div class="card mb-3 shadow-sm">
                        <div class="row g-0 align-items-center">
                            <div class="col-md-3 text-center">
                                <img src="../assets/category_images/<?= htmlspecialchars($item['Image']) ?>" class="img-fluid rounded-start p-2" alt="<?= htmlspecialchars($item['ProductName']) ?>" style="max-height: 120px; object-fit: cover;">
                            </div>
                            <div class="col-md-6">
                                <div class="card-body">
                                    <h5 class="card-title mb-1"><?= htmlspecialchars($item['ProductName']) ?></h5>
                                    <p class="card-text text-muted small mb-1">Description: <?= htmlspecialchars($item['Description']) ?: 'N/A'; ?></p>
                                    <p class="card-text text-muted small mb-1">Size: <?= htmlspecialchars($item['Size']) ?: 'N/A'; ?></p>
                                    <p class="card-text mb-1">Price: Rs. <?= htmlspecialchars(number_format($item['Price'], 2)) ?></p>
                                    <p class="card-text mb-0">Quantity: <?= htmlspecialchars($item['Quantity']) ?></p>
                                </div>
                            </div>
                            <div class="col-md-3 d-flex flex-column align-items-center justify-content-center p-2">
                                <form action="remove_from_cart.php" method="POST" class="w-100">
                                    <input type="hidden" name="cartitem_id" value="<?= htmlspecialchars($item['cartitem_id']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm mb-2 w-75">Remove</button>
                                </form>
                                <form action="process_buy_now_from_cart.php" method="POST" class="w-100">
                                    <input type="hidden" name="product_id" value="<?= htmlspecialchars($item['product_id']) ?>">
                                    <input type="hidden" name="quantity" value="<?= htmlspecialchars($item['Quantity']) ?>">
                                    <input type="hidden" name="cartitem_id_to_remove" value="<?= htmlspecialchars($item['cartitem_id']) ?>">
                                    <button type="submit" name="buy_from_cart" class="btn btn-success btn-sm w-75">Buy Now</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h4 class="card-title mb-3">Order Summary</h4>
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($cart_items as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?= htmlspecialchars($item['ProductName']) ?> (x<?= htmlspecialchars($item['Quantity']) ?>)
                                    <span>Rs. <?= htmlspecialchars(number_format($item['Price'] * $item['Quantity'], 2)) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="d-flex justify-content-between align-items-center fw-bold fs-5 mb-3">
                            <span>Total:</span>
                            <span>Rs. <?= htmlspecialchars(number_format($total_amount, 2)) ?></span>
                        </div>
                        <div class="d-grid gap-2">
                            <form action="process_cart_checkout.php" method="POST">
                                <button type="submit" class="btn btn-primary btn-lg w-100">Proceed to Checkout</button>
                            </form>
                            <a href="../index.php" class="btn btn-secondary">Continue Shopping</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>


<script>
    // Auto-hide session-based success/error messages after 3 seconds
    const sessionSuccessMsg = document.getElementById('cartResponseMsgSuccess');
    if (sessionSuccessMsg) {
        setTimeout(() => {
            sessionSuccessMsg.style.display = 'none';
        }, 3000);
    }
    const sessionErrorMsg = document.getElementById('cartResponseMsgError');
    if (sessionErrorMsg) {
    }

    // Auto-hide URL-based success/error message on cart page after 3 seconds and clean URL
    const urlResponseMsg = document.getElementById('cartResponseMsgUrl');
    if (urlResponseMsg) {
        const url = new URL(window.location.href);
        // Remove cart_msg and cart_status from URL after display
        if (url.searchParams.has('cart_msg')) {
            url.searchParams.delete('cart_msg');
            url.searchParams.delete('cart_status');
            history.replaceState(null, '', url.toString());
        }

        // Hide success messages from URL after 3 seconds
        if (urlResponseMsg.classList.contains('alert-success')) {
            setTimeout(() => {
                urlResponseMsg.style.display = 'none';
            }, 3000);
        }
        // Error messages from URL also remain visible until user refreshes or navigates.
    }
</script>