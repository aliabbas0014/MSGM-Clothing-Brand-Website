<?php

// Ensure these variables are set, though they should be if included from dashboard.php
if (!isset($conn) || !isset($categoriesForDisplay) || !isset($productsForDisplay) || !isset($displayOrder)) {
}
?>

<div class="card">
    <div class="card-header bg-secondary text-white">
        <h5 class="mb-0">Uploaded Items</h5>
    </div>
    <div class="card-body">
        <?php foreach ($displayOrder as $catType): ?>
            <?php if ($catType == 'Home'): // Display actual categories for 'Home' ?>
                <?php if (!empty($categoriesForDisplay['Home'])): ?>
                    <h4 class="mt-4"><?php echo htmlspecialchars($catType); ?> Categories</h4>
                    <?php foreach ($categoriesForDisplay['Home'] as $row): ?>
                        <div class="card mb-3">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <img src="../assets/category_images/<?php echo htmlspecialchars($row['image_filename']); ?>" alt="Image" width="80" height="80" class="me-3 rounded border">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($row['CategoryName']); ?> - Rs.<?php echo $row['CategoryPrice']; ?></h5>
                                        <p class="mb-0 text-muted">Type: <?php echo htmlspecialchars($row['CategoryType']); ?></p>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="edit_category.php?id=<?php echo $row['category_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="delete_category.php?id=<?php echo $row['category_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this category?');">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                     <h4 class="mt-4"><?php echo htmlspecialchars($catType); ?> Categories</h4>
                     <p class="text-center text-muted">No categories found for <?php echo htmlspecialchars($catType); ?>.</p>
                <?php endif; ?>
            <?php else: // Display products for Formal, Party, Wedding ?>
                <?php 
                if (!empty($productsForDisplay[$catType])): ?>
                    <h4 class="mt-4"><?php echo htmlspecialchars($catType); ?> Products</h4>
                    <?php foreach ($productsForDisplay[$catType] as $row): ?>
                        <div class="card mb-3">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <img src="../assets/category_images/<?php echo htmlspecialchars($row['Image']); ?>" alt="Image" width="80" height="80" class="me-3 rounded border">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($row['ProductName']); ?> - Rs.<?php echo $row['Price']; ?></h5>
                                        <p class="mb-0 text-muted">Category: <?php echo htmlspecialchars($row['ProductCategoryName']); ?></p>
                                        <small class="text-muted">ID: <?= $row['product_id'] ?></small>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="edit_product.php?id=<?php echo $row['product_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="delete_product.php?id=<?php echo $row['product_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <h4 class="mt-4"><?php echo htmlspecialchars($catType); ?> Products</h4>
                    <p class="text-center text-muted">No products found for <?php echo htmlspecialchars($catType); ?>.</p>
                <?php endif; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>