<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); // Include database connection

$feedback_entries = [];
$error_message = null;
$success_message = null;
$highlight_feedback_id = null; // Variable to store the ID of the feedback to highlight

// --- Mark feedback notifications as read and handle highlighting ---
if (isset($_SESSION['admin_id'])) {
    $admin_id_for_marking = $_SESSION['admin_id'];

    // Mark unread feedback notifications as 'read'
    $sql_mark_feedback_as_read = "UPDATE notifications_admin SET status = 'read' WHERE admin_id = ? AND status = 'unread' AND is_feedback_notification = TRUE";
    $stmt_mark_feedback_as_read = $conn->prepare($sql_mark_feedback_as_read);
    if ($stmt_mark_feedback_as_read) {
        $stmt_mark_feedback_as_read->bind_param("i", $admin_id_for_marking);
        if (!$stmt_mark_feedback_as_read->execute()) {
            error_log("Error marking feedback notifications as read: " . $stmt_mark_feedback_as_read->error);
        }
        $stmt_mark_feedback_as_read->close();
    } else {
        error_log("Failed to prepare statement for marking feedback notifications as read: " . $conn->error);
    }

    // Check if there's a specific feedback ID to highlight from the notification
    if (isset($_GET['highlight_id'])) {
        $highlight_feedback_id = filter_var($_GET['highlight_id'], FILTER_SANITIZE_NUMBER_INT);

        // Additionally, mark the specific feedback entry as not new (is_new = FALSE)
        $sql_mark_feedback_viewed = "UPDATE feedback SET is_new = FALSE WHERE feedback_id = ? AND is_new = TRUE";
        $stmt_mark_feedback_viewed = $conn->prepare($sql_mark_feedback_viewed);
        if ($stmt_mark_feedback_viewed) {
            $stmt_mark_feedback_viewed->bind_param("i", $highlight_feedback_id);
            if (!$stmt_mark_feedback_viewed->execute()) {
                error_log("Error marking feedback (ID: {$highlight_feedback_id}) as viewed: " . $stmt_mark_feedback_viewed->error);
            }
            $stmt_mark_feedback_viewed->close();
        } else {
            error_log("Failed to prepare statement for marking feedback as viewed: " . $conn->error);
        }
    }
}



// --- Handle Multiple Feedback Archiving ---
if (isset($_POST['archive_selected']) && !empty($_POST['selected_feedback'])) {
    $feedback_ids_to_archive = $_POST['selected_feedback'];
    $cleaned_ids = array_map(function($id) {
        return filter_var($id, FILTER_SANITIZE_NUMBER_INT);
    }, $feedback_ids_to_archive);
    $cleaned_ids = array_filter($cleaned_ids, 'is_numeric'); // Ensure only valid integers remain

    if (empty($cleaned_ids)) {
        $error_message = "No valid feedback entries selected for archiving.";
    } else {
        $placeholders = implode(',', array_fill(0, count($cleaned_ids), '?'));
        $sql_archive_feedback = "UPDATE feedback SET is_archived = TRUE, is_new = FALSE WHERE feedback_id IN ($placeholders)";
        $stmt_archive = $conn->prepare($sql_archive_feedback);

        if ($stmt_archive) {
            $types = str_repeat('i', count($cleaned_ids));
            $stmt_archive->bind_param($types, ...$cleaned_ids);

            if ($stmt_archive->execute()) {
                $success_message = count($cleaned_ids) . " feedback entries successfully archived.";
                header("Location: manage_feedback.php?success=" . urlencode($success_message));
                exit();
            } else {
                $error_message = "Error archiving selected feedback entries: " . $stmt_archive->error;
            }
            $stmt_archive->close();
        } else {
            $error_message = "Database error preparing archive statement: " . $conn->error;
        }
    }
}
// --- Handle Single Feedback Archiving ---
elseif (isset($_GET['archive_id']) && !empty($_GET['archive_id'])) {
    $feedback_id_to_archive = filter_var($_GET['archive_id'], FILTER_SANITIZE_NUMBER_INT);

    $sql_archive_feedback = "UPDATE feedback SET is_archived = TRUE, is_new = FALSE WHERE feedback_id = ?";
    $stmt_archive = $conn->prepare($sql_archive_feedback);

    if ($stmt_archive) {
        $stmt_archive->bind_param("i", $feedback_id_to_archive);
        if ($stmt_archive->execute()) {
            $success_message = "Feedback entry (ID: " . htmlspecialchars($feedback_id_to_archive) . ") successfully archived.";
            header("Location: manage_feedback.php?success=" . urlencode($success_message));
            exit();
        } else {
            $error_message = "Error archiving feedback entry (ID: " . htmlspecialchars($feedback_id_to_archive) . "): " . $stmt_archive->error;
        }
        $stmt_archive->close();
    } else {
        $error_message = "Database error preparing archive statement: " . $conn->error;
    }
}

// --- Display success/error messages after redirect ---
if (isset($_GET['success'])) {
    $success_message = htmlspecialchars($_GET['success']);
}
if (isset($_GET['error'])) {
    $error_message = htmlspecialchars($_GET['error']);
}

// Fetch all NON-ARCHIVED feedback entries
// --- MODIFIED ORDER BY CLAUSE HERE ---
$sql_fetch_feedback = "
    SELECT
        f.feedback_id,
        f.FeedbackDate,
        f.Comment,
        f.Rating,
        f.is_new,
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
        f.is_archived = FALSE
    ORDER BY
        f.FeedbackDate DESC, f.feedback_id DESC"; // Changed to prioritize FeedbackDate, then feedback_id for ties

$stmt_feedback = $conn->prepare($sql_fetch_feedback);
if ($stmt_feedback) {
    $stmt_feedback->execute();
    $result_feedback = $stmt_feedback->get_result();
    while ($row = $result_feedback->fetch_assoc()) {
        $feedback_entries[] = $row;
    }
    $stmt_feedback->close();
} else {
    $error_message = "Database error fetching feedback: " . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback - Admin</title>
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

        .highlight-row {
            background-color: #fff3cd !important; /* Light yellow, Bootstrap 'warning' light */
            transition: background-color 1s ease-out;
        }
        .highlight-row.fade-out {
            background-color: transparent; /* Or original background color */
        }
    </style>
</head>

<body>
    <?php include 'includes/admin_navbar.php'; ?>

    <div class="container mt-5">
        <h2 class="mb-4">Manage Customer Feedback</h2>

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

        <?php if (empty($feedback_entries)): ?>
            <p class="alert alert-info text-center">No active customer feedback available yet.</p>
        <?php else: ?>
            <form action="manage_feedback.php" method="POST" id="feedback_form">
                <div class="text-end mb-3">
                    <div class="mb-2">
                        <a href="archived_feedback.php" class="btn btn-outline-secondary">
                            <i class="fas fa-box-archive me-2"></i> Go to Archived Feedback
                        </a>
                    </div>
                    <div>
                        <button type="submit" name="archive_selected" class="btn btn-warning" id="archiveSelectedBtn" disabled>
                            <i class="fas fa-box-archive me-2"></i> Archive Selected
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-hover feedback-table">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAll"></th>
                                <th>ID</th>
                                <th>Order ID</th>
                                <th>Customer Name</th>
                                <th>Product</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($feedback_entries as $feedback): ?>
                                <tr id="feedback-<?php echo htmlspecialchars($feedback['feedback_id']); ?>"
                                    class="<?php echo ($feedback['is_new'] || ($highlight_feedback_id == $feedback['feedback_id'])) ? 'highlight-row' : ''; ?>">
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
                                    <td>
                                        <a href="?archive_id=<?php echo htmlspecialchars($feedback['feedback_id']); ?>" class="btn btn-sm btn-outline-warning"
                                           onclick="return confirm('Are you sure you want to archive this feedback (ID: <?php echo htmlspecialchars($feedback['feedback_id']); ?>)?');">
                                            <i class="fas fa-archive"></i> Archive
                                        </a>
                                    </td>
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
            const selectAllCheckbox = document.getElementById('selectAll');
            const feedbackCheckboxes = document.querySelectorAll('.feedback-checkbox');
            const archiveSelectedBtn = document.getElementById('archiveSelectedBtn');
            const alertMessage = document.getElementById('alertMessage');

            function updateArchiveButtonState() {
                const checkedCount = document.querySelectorAll('.feedback-checkbox:checked').length;
                if (archiveSelectedBtn) {
                    archiveSelectedBtn.disabled = checkedCount === 0;
                }
            }

            feedbackCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateArchiveButtonState);
            });

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    feedbackCheckboxes.forEach(checkbox => {
                        checkbox.checked = selectAllCheckbox.checked;
                    });
                    updateArchiveButtonState();
                });
            }

            updateArchiveButtonState(); // Initial state check

            // Automatic dismissal for alerts
            if (alertMessage) {
                setTimeout(function() {
                    const bsAlert = bootstrap.Alert.getInstance(alertMessage) || new bootstrap.Alert(alertMessage);
                    bsAlert.close();
                }, 3000); // 3 seconds
            }

            // NEW JAVASCRIPT FOR HIGHLIGHTING
            const urlParams = new URLSearchParams(window.location.search);
            const highlightId = urlParams.get('highlight_id');

            if (highlightId) {
                const rowToHighlight = document.getElementById('feedback-' + highlightId);
                if (rowToHighlight) {
                    setTimeout(() => {
                        rowToHighlight.classList.remove('highlight-row');
                    }, 5000); // Remove highlight after 5 seconds
                }
            }
        });
    </script>
</body>

</html>