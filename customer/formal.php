<?php 
include '../includes/header.php'; // Includes session_start and $base_url
include '../includes/db.php'; // Include the database connection

// Initialize alert message variables
$alert_message = '';
$alert_type = ''; // e.g., 'success', 'warning', 'danger'

// Check if a message is set from a redirection (e.g., from add_to_cart)
if (isset($_SESSION['message'])) {
    $alert_message = $_SESSION['message'];
    $alert_type = $_SESSION['message_type'] ?? 'info'; // Default to 'info' if not set
    unset($_SESSION['message']); // Clear the message after displaying
    unset($_SESSION['message_type']); // Clear the message type
}
?>
<div class="container my-5">
    <?php if ($alert_message): ?>
        <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show" role="alert">
            <?php echo $alert_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <h2 class="text-center mb-4">MSGM’s Formal Collection</h2>
    <div class="row">
        <?php
        // Step 1: Get the category_id for 'Formal' from the category table using a prepared statement
        $formal_category_id = null;
        $stmt_cat_id = $conn->prepare("SELECT category_id FROM category WHERE CategoryName = ? LIMIT 1");
        $category_name = 'Formal';
        $stmt_cat_id->bind_param("s", $category_name);
        $stmt_cat_id->execute();
        $cat_id_result = $stmt_cat_id->get_result();
        
        if ($cat_id_result && $cat_id_result->num_rows > 0) {
            $cat_row = $cat_id_result->fetch_assoc();
            $formal_category_id = $cat_row['category_id'];
        }
        $stmt_cat_id->close(); // Close the statement

        if ($formal_category_id !== null) {
            // Step 2: Now, fetch products from the 'product' table using that category_id
            $query = "SELECT product_id, ProductName, Price, Image, Description, Size FROM product WHERE category_id = ?";
            $stmt_products = $conn->prepare($query);
            $stmt_products->bind_param("i", $formal_category_id);
            $stmt_products->execute();
            $result = $stmt_products->get_result();

            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $name = htmlspecialchars($row['ProductName']);
                    $price = htmlspecialchars($row['Price']);
                    $image = $base_url . "assets/category_images/" . htmlspecialchars($row['Image']); // Use $base_url
                    $size = htmlspecialchars($row['Size']);
        ?>
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <img src="<?php echo $image; ?>" class="card-img-top" alt="<?php echo $name; ?>">
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo $name; ?></h5>
                                <p class="card-text">Price: PKR. <?php echo number_format($price, 2); ?></p>
                                <p class="card-text text-muted small">Size: <?php echo ($size) ?: 'N/A'; ?></p>
                                <a href="<?php echo $base_url; ?>customer/product_details.php?product_id=<?= $row['product_id']; ?>" class="btn btn-primary">View Details</a>
                                <form action="<?php echo $base_url; ?>customer/add_to_cart.php" method="POST" style="display:inline; margin-left: 10px;">
                                    <input type="hidden" name="product_id" value="<?= $row['product_id']; ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn btn-dark">Add to Cart</button>
                                </form>
                            </div>
                        </div>
                    </div>
        <?php
                }
            } else {
                echo "<p class='text-center'>No formal products found in the database.</p>";
            }
            $stmt_products->close(); // Close the statement
        } else {
            echo "<p class='text-center'>Formal category not found in the database. Please ensure it exists in the 'category' table.</p>";
        }
        ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>