<?php
require 'config.php';

// Security Check 1: Ensure only logged-in farmers can submit a report.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header("Location: login.html");
    exit();
}
$farmer_id = $_SESSION['user_id'];

// Check if the form was submitted with the required data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['report_text'])) {
    
    $booking_id = intval($_POST['booking_id']);
    $report_text = trim($_POST['report_text']);

    // Server-side validation: Make sure the report text is not empty
    if (empty($report_text)) {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Please describe the issue before submitting.'];
        header("Location: farmer_booking.php");
        exit();
    }

    // Security Check 2: Verify that the booking being reported actually belongs to the logged-in farmer.
    // This prevents a user from reporting an issue on someone else's booking.
    $check_sql = "SELECT booking_id FROM bookings WHERE booking_id = ? AND farmer_id = ?";
    $stmt_check = $conn->prepare($check_sql);
    $stmt_check->bind_param("ii", $booking_id, $farmer_id);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    
    if ($result->num_rows === 1) {
        // If ownership is confirmed, insert the report into the 'disputes' table.
        $insert_sql = "INSERT INTO disputes (booking_id, farmer_id, report_text) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($insert_sql);
        $stmt_insert->bind_param("iis", $booking_id, $farmer_id, $report_text);

        if ($stmt_insert->execute()) {
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Your report has been submitted successfully.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Error: Could not submit your report. Please try again.'];
        }
    } else {
        // If the booking doesn't belong to the user, deny the request.
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'You do not have permission to report an issue for this booking.'];
    }

    // Redirect back to the bookings page with a feedback message.
    header("Location: farmer_booking.php");
    exit();

} else {
    // If the page is accessed directly or without the correct data, just go back.
    header("Location: farmer_booking.php");
    exit();
}
?>