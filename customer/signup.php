<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../includes/db.php'; 

$message = ''; // Success ya error messages ke liye variable
$errors = []; // Array to store validation errors

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';

    // --- Server-Side Validation ---

    // 1. Name validation (example)
    if (empty($name)) {
        $errors[] = "Name is required.";
    }

    // 2. Email validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid email address is required.";
    } else {
        // Check if email already registered
        $check_email_sql = "SELECT customer_id FROM customer WHERE Email = ?";
        $stmt_check = $conn->prepare($check_email_sql);
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $errors[] = "Email already registered! Please try logging in or use a different email.";
        }
        $stmt_check->close();
    }

    // 3. Password validation (UPDATED to minimum 3 characters)
    if (empty($password) || strlen($password) < 3) { // Minimum 3 characters
        $errors[] = "Password is required and must be at least 3 characters long.";
    }

    // 4. Phone number validation (CORRECTED LOGIC: 11 digits, no spaces, starts with 03)
    // Remove any non-digit characters to get the raw 11-digit number for validation and storage.
    $cleaned_phone = preg_replace('/[^0-9]/', '', $phone);

    if (empty($cleaned_phone)) {
        $errors[] = "Phone number is required.";
    } elseif (!preg_match('/^03\d{9}$/', $cleaned_phone)) { // Validate the cleaned 11-digit number
        $errors[] = "Phone number must start with '03' and be exactly 11 digits long (e.g., 03001234567).";
    }

    // 5. Address validation (example)
    if (empty($address)) {
        $errors[] = "Address is required.";
    }

    // --- End Server-Side Validation ---

    if (empty($errors)) {
        // If no validation errors, proceed with insertion
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Use the cleaned_phone for database insertion
        $sql = "INSERT INTO customer (Name, Email, Password, Phone, Address) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) { // Check if statement preparation was successful
            $stmt->bind_param("sssss", $name, $email, $hashed_password, $cleaned_phone, $address); // Use $cleaned_phone
            if ($stmt->execute()) {
               $_SESSION['success_message'] = "Account created successfully! You are now logged in.";
                $_SESSION['customer_id'] = $conn->insert_id;
                $_SESSION['customer_name'] = $name;
                $_SESSION['logged_in'] = true;
                // --- CHANGE THIS LINE ---
                header("Location: my_profile.php"); // Redirect directly to the profile page
                exit();
            } else {
                // If there's a database execution error
                $_SESSION['error_message'] = "Error during registration: " . $stmt->error;
            }
            $stmt->close();
        } else {
            // If there's an error preparing the statement
            $_SESSION['error_message'] = "Database error preparing statement: " . $conn->error;
        }
    } else {
        // If there are validation errors, store them in a session variable
        $_SESSION['error_message'] = implode('<br>', $errors);
        // And then redirect back to this page (register.php) to display them
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Display messages (after potential redirect from POST, or initial load)
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success" role="alert">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
} elseif (isset($_SESSION['error_message'])) {
    $message = '<div class="alert alert-danger" role="alert">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}

?>

<?php include '../includes/header.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-body py-3">
                        <h2 class="card-title text-center mb-3">Create Account</h2>
                        <?php echo $message; // Display messages here ?>
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                            <div class="mb-2">
                                <label for="name" class="form-label small">Name:</label>
                                <input type="text" class="form-control form-control-sm" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>
                            <div class="mb-2">
                                <label for="email" class="form-label small">Email:</label>
                                <input type="email" class="form-control form-control-sm" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                            <div class="mb-2">
                                <label for="password" class="form-label small">Password:</label>
                                <input type="password" class="form-control form-control-sm" id="password" name="password" required>
                            </div>
                            <div class="mb-2">
                                <label for="phone" class="form-label small">Phone:</label>
                                <input
                                    type="text"
                                    class="form-control form-control-sm"
                                    id="phone"
                                    name="phone"
                                    placeholder="03001234567"
                                    pattern="03\d{9}"
                                    title="Phone number must start with 03 and be exactly 11 digits long (e.g., 03001234567)"
                                    maxlength="11"
                                    required
                                    value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                >
                                <small class="form-text text-muted">Example: 03001234567 (must start with 03, total 11 digits)</small>
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label small">Address:</label>
                                <textarea class="form-control form-control-sm" id="address" name="address" rows="2" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 btn-sm mt-2">Sign Up</button>
                        </form>
                        <div class="text-center mt-3">
                            <p class="small">Already have an account? <a href="login.php">Login here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>

</body>
</html>