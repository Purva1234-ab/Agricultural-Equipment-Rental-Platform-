<?php
require 'config.php';

// 1. --- AUTHENTICATION & AUTHORIZATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header("Location: login.html");
    exit();
}
$farmer_id = $_SESSION['user_id'];

// 2. --- HANDLE CANCEL BOOKING ACTION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancel_booking'])) {
    $booking_id_to_cancel = $_POST['booking_id'];

    $cancel_sql = "UPDATE bookings SET status = 'canceled' WHERE booking_id = ? AND farmer_id = ? AND status = 'pending'";
    $stmt_cancel = $conn->prepare($cancel_sql);
    $stmt_cancel->bind_param("ii", $booking_id_to_cancel, $farmer_id);

    if ($stmt_cancel->execute() && $stmt_cancel->affected_rows > 0) {
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Booking has been canceled.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Could not cancel booking.'];
    }
    header("Location: farmer_booking.php");
    exit();
}

// 3. --- FETCH BOOKINGS WITH FILTERING ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$allowed_filters = ['all', 'pending', 'approved', 'completed', 'rejected', 'canceled'];
if (!in_array($filter, $allowed_filters)) {
    $filter = 'all';
}

// Added 'rating' to the SELECT query to check if a review has been submitted
$sql = "SELECT b.booking_id, b.booking_date, b.status,
               e.title AS equipment_title, e.image AS equipment_image,
               u.fullname AS provider_name
        FROM bookings b
        JOIN equipment e ON b.equipment_id = e.equipment_id
        JOIN users u ON e.provider_id = u.user_id 
        WHERE b.farmer_id = ?";

$params = [$farmer_id];
$types = "i";

if ($filter !== 'all') {
    $sql .= " AND b.status = ?";
    $params[] = $filter;
    $types .= "s";
}

$sql .= " ORDER BY b.booking_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

function get_status_badge($status) {
    switch (strtolower($status)) {
        case 'approved': return 'bg-success';
        case 'pending': return 'bg-warning text-dark';
        case 'rejected': return 'bg-danger';
        case 'completed': return 'bg-info text-dark';
        case 'canceled': return 'bg-secondary';
        default: return 'bg-light text-dark';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>My Bookings - AgriRent</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { font-family: 'Poppins', sans-serif; background-color: #f3f8f3; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: white; text-decoration: none; display: block; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; transition: background 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: rgba(255, 255, 255, 0.15); }
    .main-content { margin-left: 250px; }
    .header { background-color: white; padding: 15px 25px; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: space-between; }
    .logo { font-weight: bold; font-size: 20px; color: #2d6a4f; }
    .booking-card { background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .booking-card img { width: 100%; height: 180px; object-fit: cover; border-radius: 15px 15px 0 0; }
    .filter-nav .btn { font-size: 0.9rem; }
  </style>
</head>
<body>

  <div class="sidebar">
    <h4 class="text-center mb-4">🌾 AgriRent</h4>
    <a href="farmer_dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="farmer_profile.php"><i class="bi bi-person-fill me-2"></i>My Profile</a>
    <a href="farmer_booking.php" class="active"><i class="bi bi-calendar-check-fill me-2"></i>My Bookings</a>
  </div>

  <div class="main-content">
    <div class="header">
      <div class="logo">My Bookings</div>
      <div><a href="logout.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right me-1"></i>Logout</a></div>
    </div>

    <div class="container-fluid p-4">

      <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_message']['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
      <?php endif; ?>

      <div class="d-flex justify-content-center mb-4 filter-nav">
          <div class="btn-group shadow-sm" role="group">
              <a href="?filter=all" class="btn <?php echo $filter == 'all' ? 'btn-success' : 'btn-light'; ?>">All</a>
              <a href="?filter=pending" class="btn <?php echo $filter == 'pending' ? 'btn-success' : 'btn-light'; ?>">Pending</a>
              <a href="?filter=approved" class="btn <?php echo $filter == 'approved' ? 'btn-success' : 'btn-light'; ?>">Approved</a>
              <a href="?filter=completed" class="btn <?php echo $filter == 'completed' ? 'btn-success' : 'btn-light'; ?>">Completed</a>
              <a href="?filter=canceled" class="btn <?php echo $filter == 'canceled' ? 'btn-success' : 'btn-light'; ?>">Canceled/Rejected</a>
          </div>
      </div>

      <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        <?php if ($result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <div class="col">
              <div class="booking-card h-100 d-flex flex-column">
                <img src="<?php echo htmlspecialchars($row['equipment_image'] ?: 'path/to/default.jpg'); ?>" alt="Equipment Image" />
                <div class="card-body d-flex flex-column flex-grow-1">
                    <h5 class="card-title"><?php echo htmlspecialchars($row['equipment_title']); ?></h5>
                    <p class="card-text text-muted mb-2">Provider: <?php echo htmlspecialchars($row['provider_name']); ?></p>
                    <p class="card-text small">
                        <strong>Requested On:</strong> <?php echo date("d M, Y", strtotime($row['booking_date'])); ?>
                    </p>
                    <div class="mt-auto">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                           <strong>Status:</strong>
                           <span class="badge <?php echo get_status_badge($row['status']); ?>">
                               <?php echo ucfirst(htmlspecialchars($row['status'])); ?>
                           </span>
                        </div>
                        <div class="d-grid gap-2">
                            <?php if ($row['status'] == 'pending'): ?>
                                <form method="POST" action="farmer_booking.php" onsubmit="return confirm('Are you sure you want to cancel this booking request?');" class="d-inline">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                    <button type="submit" name="cancel_booking" class="btn btn-danger btn-sm w-100">Cancel Request</button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($row['status'] == 'approved' || $row['status'] == 'completed'): ?>
                                <button class="btn btn-sm btn-outline-danger report-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#reportModal" 
                                        data-booking-id="<?php echo $row['booking_id']; ?>">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Report Issue
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="col-12">
            <div class="text-center p-5 bg-white rounded shadow-sm">
                <i class="bi bi-emoji-frown fs-1 text-muted"></i>
                <h5 class="mt-3">No bookings found.</h5>
                <p>You haven't made any bookings yet or none match this filter.</p>
                <a href="farmer_dashboard.php" class="btn btn-success mt-2">Find Equipment</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  
  <div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Report an Issue</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="report_issue.php" method="POST">
          <div class="modal-body">
            <input type="hidden" name="booking_id" id="modalBookingId">
            <p>You are reporting an issue for booking #<strong id="modalBookingIdText"></strong>.</p>
            <div class="mb-3">
                <label for="report_text" class="form-label">Please describe the issue:</label>
                <textarea name="report_text" id="report_text" class="form-control" rows="5" placeholder="e.g., The equipment was not as described, it was broken upon arrival..." required></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">Submit Report</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // ADDED: JavaScript for the Report Issue Modal
    const reportModal = document.getElementById('reportModal');
    if (reportModal) {
        reportModal.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            const bookingId = button.getAttribute('data-booking-id');
            reportModal.querySelector('#modalBookingId').value = bookingId;
            reportModal.querySelector('#modalBookingIdText').textContent = bookingId;
        });
    }
  </script>
</body>
</html>