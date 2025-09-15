<?php include("includes/header.php"); ?>

<!-- Inline CSS specific to index banner and product cards -->
<style>
  .banner {
    position: relative;
  }
  .banner img {
    width: 100%;
    height: auto;
    display: block;
  }
  .banner-text {
    position: absolute;
    top: 40%;
    left: 5%;
    transform: translateY(-50%);
    color: white;
    text-align: left;
    z-index: 2;
    font-family: 'Playfair Display', serif;
  }
  .brand-main {
    font-size: 6rem;
    font-weight: 500;
    margin-bottom: 0.3rem;
  }
  .brand-sub {
    font-size: 1.5rem;
    font-weight: 300;
    margin: 0;
    letter-spacing: 1.5rem;
    color: rgb(27, 27, 27) !important;
  }
  .banner::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.2);
    z-index: 1;
  }

  .product-card img {
    height: 550px;
    object-fit: cover;
  }
  .card-title {
    font-family: 'Playfair Display', serif !important;
  }

  @media (max-width: 768px) {
    .banner {
      height: 300px;
      background-position: center 0px;
    }
  }

  @media (max-width: 580px) {
    .banner {
      height: 190px;
      background-position: center 20px;
    }
  }
</style>

<div class="banner position-relative">
  <img src="assets/banner2.jpg" alt="Banner" class="img-fluid w-100" />
  <div class="banner-text">
    <h1 class="brand-main">MSGM</h1>
    <p class="brand-sub">CLOTHING</p>
  </div>
</div>

<!-- Products Section -->
<div class="container my-5">
  <h1 class="text-center fw-bold text-secondary mb-4">Eastern Wear</h1>
  <div class="row">
    <?php
    include("includes/db.php");

    // Show only products where Category = 'Home'
    $query = "SELECT * FROM category WHERE CategoryType = 'Home'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
      while ($row = mysqli_fetch_assoc($result)) {
        $categoryName = htmlspecialchars($row['CategoryName']);
        $imagePath = "/ecommerce/assets/category_images/" . htmlspecialchars($row['image_filename']);
    ?>
        <div class="col-md-4 mb-4">
          <a href="/ecommerce/customer/<?php echo strtolower($categoryName); ?>.php" class="text-decoration-none text-dark">
            <div class="card product-card h-100">
              <img src="<?php echo $imagePath; ?>" class="card-img-top" alt="<?php echo $categoryName; ?>">
              <div class="card-body text-center">
                <h5 class="card-title"><?php echo $categoryName; ?></h5>
              </div>
            </div>
          </a>
        </div>

    <?php
      }
    } else {
      echo "<p class='text-center'>No products found on Home page.</p>";
    }
    ?>
  </div>
</div>

<?php include("includes/footer.php"); ?>