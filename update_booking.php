<?php
require 'config.php';

// Security Check 1: User must be a logged-in provider.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$provider_id = $_SESSION['user_id'];

// Check if the form was submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['booking_id'], $_POST['status'])) {
    
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['status'];

    // Validate the new status to ensure it's an allowed value
    $allowed_statuses = ['approved', 'rejected'];
    if (in_array($new_status, $allowed_statuses)) {

        // Security Check 2: This is the corrected, secure query.
        // It JOINS with the equipment table. The WHERE clause checks the booking_id
        // AND confirms that the equipment's provider_id matches the logged-in provider.
        // This is the only way to safely verify ownership.
        $sql = "UPDATE bookings b
                JOIN equipment e ON b.equipment_id = e.equipment_id
                SET b.status = ?
                WHERE b.booking_id = ? AND e.provider_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $new_status, $booking_id, $provider_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Booking status has been updated.'];
            } else {
                $_SESSION['flash_message'] = ['type' => 'warning', 'message' => 'No changes made. You may not have permission for this booking.'];
            }
        } else {
            $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'An error occurred while updating the booking.'];
        }
        $stmt->close();
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Invalid status provided.'];
    }

    // Redirect back to the dashboard to show the result
    header("Location: provider_dashboard.php");
    exit();

} else {
    // If not a POST request, go back to the dashboard.
    header("Location: provider_dashboard.php");
    exit();
}
?>