<?php
session_start(); 
include '../includes/db.php';
include '../includes/header.php'; 

// Check if 'product_id' is set in the URL and is a valid number
if (isset($_GET['product_id']) && is_numeric($_GET['product_id'])) {
    $product_id = mysqli_real_escape_string($conn, $_GET['product_id']); // Sanitize input

    // Fetch product details from the 'product' table using a prepared statement for security
    $sql = "SELECT * FROM product WHERE product_id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $product_id); // Bind 'product_id' as integer
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $product = $result->fetch_assoc(); // Fetch the product data
        } else {
            // Product not found in the database
            echo "<div class='container mt-5'><p class='text-center alert alert-warning'>Sorry, product not found.</p></div>";
            include '../includes/footer.php'; 
            exit; // Stop script execution
        }
        $stmt->close(); // Close the statement
    } else {
        // Error in preparing the SQL statement
        echo "<div class='container mt-5'><p class='text-center alert alert-danger'>Database error: Could not prepare statement.</p></div>";
        include '../includes/footer.php';
        exit;
    }
} else {
    // Invalid or no 'product_id' provided in the URL
    echo "<div class='container mt-5'><p class='text-center alert alert-danger'>Invalid product ID provided.</p></div>";
    include '../includes/footer.php';
    exit; // Stop script execution
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 text-center">
                            <img src="../assets/category_images/<?= htmlspecialchars($product['Image']) ?>" alt="<?= htmlspecialchars($product['ProductName']) ?>" class="img-fluid rounded mb-3">
                        </div>
                        <div class="col-md-6">
                            <h2 class="card-title"><?= htmlspecialchars($product['ProductName']) ?></h2>

                            <p class="card-text"><strong>Description:</strong> <?= htmlspecialchars($product['Description']) ?: 'N/A'; ?></p>

                            <p class="card-text"><strong>Size:</strong> <?= htmlspecialchars($product['Size']) ?: 'N/A'; ?></p>

                            <p class="card-text fs-4 fw-bold"><strong>Price:</strong> Rs <?= htmlspecialchars(number_format($product['Price'], 2)) ?></p>

                            <form action="add_to_cart.php" method="POST" class="d-grid gap-2 mt-4">
                                <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">
                                <div class="mb-3">
                                    <label for="quantity_add_to_cart" class="form-label">Quantity:</label>
                                    <input type="number" id="quantity_add_to_cart" name="quantity" value="1" min="1" class="form-control" style="max-width: 100px;">
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg">Add to Cart</button>
                            </form>

                            <form action="process_buy_now.php" method="POST" class="d-grid gap-2 mt-2">
                                <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="buy_now" class="btn btn-success btn-lg">Buy Now</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php';?>