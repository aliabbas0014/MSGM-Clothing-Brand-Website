<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../includes/db.php'; 

$message = ''; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT customer_id, Name, Password FROM customer WHERE Email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($customer_id, $customer_name, $hashed_password_from_db);
    $stmt->fetch();

    if ($stmt->num_rows > 0) {
        // Password verify 
        if (password_verify($password, $hashed_password_from_db)) {
            // Login successful
            $_SESSION['customer_id'] = $customer_id;
            $_SESSION['customer_name'] = $customer_name;
            $_SESSION['logged_in'] = true; // Set logged_in session variable
            $message = '<div class="alert alert-success" role="alert">Login successful! Redirecting...</div>';
            // Redirect to a dashboard or homepage
            header("Location: ../index.php"); 
            exit();
        } else {
            // Incorrect password
            $message = '<div class="alert alert-danger" role="alert">Incorrect password.</div>';
        }
    } else {
        // Email not found
        $message = '<div class="alert alert-danger" role="alert">Email not found. Please sign up.</div>';
    }
    $stmt->close();
}
?>

<?php include '../includes/header.php'; ?>

    <div class="container mt-5"> <div class="row justify-content-center">
            <div class="col-md-5"> 
                <div class="card shadow-sm">
                    <div class="card-body py-3"> 
                        <h2 class="card-title text-center mb-3">Customer Login</h2> <?php echo $message; // Display messages here ?>
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                            <div class="mb-2"> 
                                <label for="email" class="form-label small">Email:</label> <input type="email" class="form-control form-control-sm" id="email" name="email" required> </div>
                            <div class="mb-2">
                                <label for="password" class="form-label small">Password:</label>
                                <input type="password" class="form-control form-control-sm" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 btn-sm mt-2">Login</button> </form>
                        <div class="text-center mt-3">
                            <p class="small">Don't have an account? <a href="signup.php">Sign Up here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div> 

</body>
</html>