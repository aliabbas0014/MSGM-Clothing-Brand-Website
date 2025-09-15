<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); // Include your database connection

$archived_feedback_entries = [];
$error_message = null;
$success_message = null;

// --- Handle Multiple Feedback Unarchiving ---
if (isset($_POST['unarchive_selected']) && !empty($_POST['selected_feedback'])) {
    $feedback_ids_to_unarchive = $_POST['selected_feedback'];
    $cleaned_ids = array_map(function($id) {
        return filter_var($id, FILTER_SANITIZE_NUMBER_INT);
    }, $feedback_ids_to_unarchive);
    $cleaned_ids = array_filter($cleaned_ids, 'is_numeric'); // Ensure only valid integers remain

    if (empty($cleaned_ids)) {
        $error_message = "No valid feedback entries selected for unarchiving.";
    } else {
        $placeholders = implode(',', array_fill(0, count($cleaned_ids), '?'));
        $sql_unarchive_feedback = "UPDATE feedback SET is_archived = FALSE WHERE feedback_id IN ($placeholders)";
        $stmt_unarchive = $conn->prepare($sql_unarchive_feedback);

        if ($stmt_unarchive) {
            $types = str_repeat('i', count($cleaned_ids));
            $stmt_unarchive->bind_param($types, ...$cleaned_ids);

            if ($stmt_unarchive->execute()) {
                $success_message = count($cleaned_ids) . " feedback entries successfully unarchived.";
                header("Location: archived_feedback.php?success=" . urlencode($success_message));
                exit();
            } else {
                $error_message = "Error unarchiving selected feedback entries: " . $stmt_unarchive->error;
            }
            $stmt_unarchive->close();
        } else {
            $error_message = "Database error preparing unarchive statement: " . $conn->error;
        }
    }
}
// --- Handle Single Feedback Unarchiving ---
elseif (isset($_GET['unarchive_id']) && !empty($_GET['unarchive_id'])) {
    $feedback_id_to_unarchive = filter_var($_GET['unarchive_id'], FILTER_SANITIZE_NUMBER_INT);

    $sql_unarchive_feedback = "UPDATE feedback SET is_archived = FALSE WHERE feedback_id = ?";
    $stmt_unarchive = $conn->prepare($sql_unarchive_feedback);

    if ($stmt_unarchive) {
        $stmt_unarchive->bind_param("i", $feedback_id_to_unarchive);
        if ($stmt_unarchive->execute()) {
            $success_message = "Feedback entry (ID: " . htmlspecialchars($feedback_id_to_unarchive) . ") successfully unarchived.";
            header("Location: archived_feedback.php?success=" . urlencode($success_message));
            exit();
        } else {
            $error_message = "Error unarchiving feedback entry (ID: " . htmlspecialchars($feedback_id_to_unarchive) . "): " . $stmt_unarchive->error;
        }
        $stmt_unarchive->close();
    } else {
        $error_message = "Database error preparing unarchive statement: " . $conn->error;
    }
}

// --- Display success/error messages after redirect ---
if (isset($_GET['success'])) {
    $success_message = htmlspecialchars($_GET['success']);
}
if (isset($_GET['error'])) {
    $error_message = htmlspecialchars($_GET['error']);
}

// Fetch all ARCHIVED feedback entries
$sql_fetch_archived_feedback = "
    SELECT
        f.feedback_id,
        f.FeedbackDate,
        f.Comment,
        f.Rating,
        c.Name AS customer_name,
        p.ProductName AS product_name,
        o.order_id
    FROM
        feedback f
    JOIN
        customer c ON f.customer_id = c.customer_id
    JOIN
        product p ON f.product_id = p.product_id
    LEFT JOIN
        orders o ON f.order_id = o.order_id
    WHERE
        f.is_archived = TRUE -- Only fetch feedback that IS archived
    ORDER BY
        f.FeedbackDate DESC";

$stmt_archived_feedback = $conn->prepare($sql_fetch_archived_feedback);
if ($stmt_archived_feedback) {
    $stmt_archived_feedback->execute();
    $result_archived_feedback = $stmt_archived_feedback->get_result();
    while ($row = $result_archived_feedback->fetch_assoc()) {
        $archived_feedback_entries[] = $row;
    }
    $stmt_archived_feedback->close();
} else {
    $error_message = "Database error fetching archived feedback: " . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Feedback - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 70px;
        }

        .feedback-table th,
        .feedback-table td {
            vertical-align: middle;
        }

        .feedback-comment {
            max-width: 300px;
            white-space: normal;
            word-wrap: break-word;
        }

        .star-rating .fas {
            color: #ffc107;
        }
    </style>
</head>

<body>
    <?php include 'includes/admin_navbar.php'; ?>

    <div class="container mt-5">
        <h2 class="mb-4">Archived Customer Feedback</h2>

        <?php if ($error_message): ?>
            <div class="alert alert-danger mt-3 alert-dismissible fade show" role="alert" id="alertMessage">
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="alert alert-success mt-3 alert-dismissible fade show" role="alert" id="alertMessage">
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($archived_feedback_entries)): ?>
            <p class="alert alert-info text-center">No archived customer feedback.</p>
        <?php else: ?>
            <form action="archived_feedback.php" method="POST" id="archived_feedback_form">
                <div class="text-end mb-3"> <div class="mb-2"> <a href="manage_feedback.php" class="btn btn-outline-primary">
            <i class="fas fa-comments me-2"></i> Back to Active Feedback
        </a>
    </div>
    <div> <button type="submit" name="unarchive_selected" class="btn btn-info" id="unarchiveSelectedBtn" disabled>
            <i class="fas fa-box-open me-2"></i> Unarchive Selected
        </button>
    </div>
</div>

                <div class="table-responsive">
                    <table class="table table-striped table-hover feedback-table">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAllArchived"></th>
                                <th>ID</th>
                                <th>Order ID</th>
                                <th>Customer Name</th>
                                <th>Product</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Date</th>
                                
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($archived_feedback_entries as $feedback): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_feedback[]" value="<?php echo htmlspecialchars($feedback['feedback_id']); ?>" class="feedback-checkbox">
                                    </td>
                                    <td><?php echo htmlspecialchars($feedback['feedback_id']); ?></td>
                                    <td>
                                        <?php if ($feedback['order_id']): ?>
                                            <a href="order_details.php?order_id=<?php echo htmlspecialchars($feedback['order_id']); ?>">
                                                #<?php echo htmlspecialchars($feedback['order_id']); ?>
                                            </a>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($feedback['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($feedback['product_name']); ?></td>
                                    <td>
                                        <span class="star-rating">
                                            <?php
                                            $rating = (int)$feedback['Rating'];
                                            for ($i = 0; $i < 5; $i++) {
                                                if ($i < $rating) {
                                                    echo '<i class="fas fa-star"></i>';
                                                } else {
                                                    echo '<i class="far fa-star"></i>'; // Empty star
                                                }
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td class="feedback-comment"><?php echo nl2br(htmlspecialchars($feedback['Comment'])); ?></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($feedback['FeedbackDate']))); ?></td>
                                   
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('selectAllArchived');
            const feedbackCheckboxes = document.querySelectorAll('.feedback-checkbox');
            const unarchiveSelectedBtn = document.getElementById('unarchiveSelectedBtn');
            const alertMessage = document.getElementById('alertMessage');

            function updateUnarchiveButtonState() {
                const checkedCount = document.querySelectorAll('.feedback-checkbox:checked').length;
                if (unarchiveSelectedBtn) {
                    unarchiveSelectedBtn.disabled = checkedCount === 0;
                }
            }

            feedbackCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateUnarchiveButtonState);
            });

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    feedbackCheckboxes.forEach(checkbox => {
                        checkbox.checked = selectAllCheckbox.checked;
                    });
                    updateUnarchiveButtonState();
                });
            }

            updateUnarchiveButtonState(); // Initial state check

            // Automatic dismissal for alerts
            if (alertMessage) {
                setTimeout(function() {
                    const bsAlert = bootstrap.Alert.getInstance(alertMessage) || new bootstrap.Alert(alertMessage);
                    bsAlert.close();
                }, 3000); // 3 seconds
            }
        });
    </script>
</body>

</html>