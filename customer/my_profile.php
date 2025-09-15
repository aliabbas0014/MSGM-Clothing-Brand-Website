<?php
session_start(); // Start session at the very beginning

include('../includes/db.php');

if (!isset($_SESSION['customer_id'])) {
    // This redirect must happen BEFORE any output
    $_SESSION['error_message'] = "Please log in to view your profile.";
    header('Location: login.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];
$customer_name = '';
$customer_email = '';
$customer_phone = '';
$customer_address = '';
$customer_address_plain = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? ''; 
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';

    //  Updated SQL query to include Email
    $sql_update = "UPDATE customer SET Name = ?, Email = ?, Phone = ?, Address = ? WHERE customer_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    if ($stmt_update) {
        // Updated bind_param to include email (s for string)
        $stmt_update->bind_param("ssssi", $name, $email, $phone, $address, $customer_id);
        if ($stmt_update->execute()) {
            $_SESSION['success_message'] = "Profile updated successfully.";
            $_SESSION['customer_name'] = $name; // Update session name as well
            // This redirect happens AFTER the update, but BEFORE any HTML is output on THIS page.
            header('Location: my_profile.php');
            exit(); // Always exit after a header redirect
        } else {
            $_SESSION['error_message'] = "Update failed. Please try again.";
        }
        $stmt_update->close();
    }
}

// Fetch customer details AFTER potential redirects/updates, but BEFORE displaying HTML
$sql_customer = "SELECT Name, Email, Phone, Address FROM customer WHERE customer_id = ?";
$stmt_customer = $conn->prepare($sql_customer);
if ($stmt_customer) {
    $stmt_customer->bind_param("i", $customer_id);
    $stmt_customer->execute();
    $result_customer = $stmt_customer->get_result();
    $customer_data = $result_customer->fetch_assoc();
    $stmt_customer->close();

    if ($customer_data) {
        $customer_name = htmlspecialchars($customer_data['Name']);
        $customer_email = htmlspecialchars($customer_data['Email']);
        $customer_phone = htmlspecialchars($customer_data['Phone'] ?? '');
        $customer_address = nl2br(htmlspecialchars($customer_data['Address'] ?? ''));
        $customer_address_plain = htmlspecialchars($customer_data['Address'] ?? '');
    }
}

// NOW, and ONLY NOW, include the header file which contains the HTML layout.
// All redirects and data processing must be done by this point.
include('../includes/header.php');
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <form method="POST" action="">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white text-center">
                        <h3 class="mb-0"><i class="fas fa-user-circle me-2"></i> My Profile</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success_message'])): ?>
                            <div class="alert alert-success mt-3">
                                <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['error_message'])): ?>
                            <div class="alert alert-danger mt-3">
                                <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="profileName" class="form-label fw-bold">Name:</label>
                            <input type="text" class="form-control" id="profileName" name="name" value="<?php echo $customer_name; ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="profileEmail" class="form-label fw-bold">Email:</label>
                            <input type="email" class="form-control" id="profileEmail" name="email" value="<?php echo $customer_email; ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="profilePhone" class="form-label fw-bold">Phone:</label>
                            <input type="text" class="form-control" id="profilePhone" name="phone" value="<?php echo $customer_phone; ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="profileAddress" class="form-label fw-bold">Address:</label>
                            <textarea class="form-control" id="profileAddress" name="address" rows="3" readonly><?php echo $customer_address_plain; ?></textarea>
                        </div>

                        <div class="text-center">
                            <button type="button" class="btn btn-primary me-2" id="editBtn" onclick="toggleEdit()">Edit</button>
                            <button type="submit" class="btn btn-success d-none" id="saveBtn">Save Changes</button>
                        </div>

                        <hr>
                        <h4 class="mb-3">Account Sections</h4>
                        <div class="list-group">
                            <a href="<?php echo $base_url; ?>customer/my_orders.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                My Orders <i class="fas fa-chevron-right"></i>
                            </a>
                            <a href="<?php echo $base_url; ?>customer/customer_archived_orders.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                Archived Orders <i class="fas fa-chevron-right"></i>
                            </a>
                            <a href="<?php echo $base_url; ?>customer/view_feedback.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                My Feedback <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-footer text-center">
                        <a href="<?php echo $base_url; ?>index.php" class="btn btn-secondary"><i class="fas fa-home me-2"></i> Back to Home</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleEdit() {
    // Select all fields that you want to be editable, INCLUDING EMAIL
    const editableInputs = document.querySelectorAll('#profileName, #profileEmail, #profilePhone, #profileAddress');
    const editBtn = document.getElementById('editBtn');
    const saveBtn = document.getElementById('saveBtn');
    const profileNameInput = document.getElementById('profileName');

    // Remove readonly attribute for selected inputs
    editableInputs.forEach(input => input.removeAttribute('readonly'));

    editBtn.classList.add('d-none');
    saveBtn.classList.remove('d-none');

    // Focus on the name field
    profileNameInput.focus();
}
</script>

<?php include('../includes/footer.php'); ?>