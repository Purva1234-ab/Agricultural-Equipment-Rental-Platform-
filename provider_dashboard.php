<?php
require 'config.php';

// Redirect if not provider
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$provider_id = $_SESSION['user_id'];

// --- FETCH STATS ---
$stats_sql = "SELECT
    (SELECT COUNT(*) FROM equipment WHERE provider_id = ?) AS equipment_count,
    (SELECT COUNT(*) FROM bookings b JOIN equipment e ON b.equipment_id = e.equipment_id WHERE e.provider_id = ? AND b.status = 'pending') AS pending_count,
    (SELECT COUNT(*) FROM bookings b JOIN equipment e ON b.equipment_id = e.equipment_id WHERE e.provider_id = ? AND b.status = 'approved') AS approved_count";
    
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param("iii", $provider_id, $provider_id, $provider_id);
$stmt->execute();
$stats_result = $stmt->get_result()->fetch_assoc();
$stmt->close();

$equipment_count = $stats_result['equipment_count'];
$pending_count = $stats_result['pending_count'];
$approved_count = $stats_result['approved_count'];

// --- FETCH RECENT BOOKINGS ---
// MODIFIED: Removed start_date and end_date, added booking_date
$bookings = [];
$bookings_sql = "SELECT b.booking_id, u.fullname AS farmer_name, e.title, b.booking_date, b.status
                 FROM bookings b
                 JOIN users u ON b.farmer_id = u.user_id
                 JOIN equipment e ON b.equipment_id = e.equipment_id
                 WHERE e.provider_id = ?
                 ORDER BY b.booking_date DESC
                 LIMIT 5";
$stmt = $conn->prepare($bookings_sql);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>AgriRent - Provider Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background-color: #f8f9fa; font-family: 'Poppins', sans-serif; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: rgba(255, 255, 255, 0.8); text-decoration: none; display: flex; align-items: center; padding: 12px 20px; border-radius: 8px; margin: 5px 10px; transition: background 0.3s, color 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: #fff; color: #2d6a4f; font-weight: 500; }
    .main-content { margin-left: 250px; }
    .stats-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 25px rgba(0,0,0,0.07); border: 0; transition: transform 0.3s, box-shadow 0.3s; }
    .stats-card:hover { transform: translateY(-5px); box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
    .stats-card .icon { font-size: 2.5rem; color: #40916c; }
    .stats-card h3 { color: #2d6a4f; font-weight: 600; font-size: 2.5rem; }
    .section-title { color: #2d6a4f; margin-top: 2.5rem; margin-bottom: 1.5rem; font-weight: 600; }
    .list-group-item { border-radius: 10px !important; margin-bottom: 10px; border: 1px solid #e9ecef; }
  </style>
</head>
<body>

  <div class="sidebar">
    <h4 class="text-center mb-4 ps-2">🚜 AgriRent Provider</h4>
    <a href="provider_dashboard.php" class="active"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="provider_equipment.php"><i class="bi bi-tools me-2"></i>My Equipment</a>
    <a href="provider_booking.php"><i class="bi bi-calendar-check-fill me-2"></i>All Bookings</a>
    <a href="provider_reports.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>My Reports</a> <a href="provider_profile.php"><i class="bi bi-person-fill me-2"></i>Profile</a>
    <hr class="text-white-50 mx-3">
    <a href="logout.php" onclick="return confirm('Do you really want to logout?');"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>

  <div class="main-content p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Dashboard</h2>
        <a href="add_equipment.html" class="btn btn-success"><i class="bi bi-plus-circle-fill me-2"></i>Add New Equipment</a>
    </div>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_message']['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-4">
        <div class="stats-card d-flex align-items-center">
            <div class="icon me-4"><i class="bi bi-tools"></i></div>
            <div>
                <h3><?php echo $equipment_count; ?></h3>
                <p class="text-muted mb-0">Equipment Listed</p>
            </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="stats-card d-flex align-items-center">
            <div class="icon me-4"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <h3><?php echo $pending_count; ?></h3>
                <p class="text-muted mb-0">Pending Requests</p>
            </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="stats-card d-flex align-items-center">
            <div class="icon me-4"><i class="bi bi-patch-check-fill"></i></div>
            <div>
                <h3><?php echo $approved_count; ?></h3>
                <p class="text-muted mb-0">Confirmed Bookings</p>
            </div>
        </div>
      </div>
    </div>

    <h4 class="section-title">Recent Booking Requests</h4>
    <div class="list-group">
      <?php if (count($bookings) > 0): ?>
        <?php foreach ($bookings as $booking): ?>
          <div class="list-group-item p-3">
            <div class="d-flex w-100 justify-content-between align-items-center">
              <div>
                <h5 class="mb-1"><?php echo htmlspecialchars($booking['title']); ?></h5>
                <p class="mb-1">
                  Booked by <strong class="text-success"><?php echo htmlspecialchars($booking['farmer_name']); ?></strong>
                </p>
                <p class="mb-0 text-muted small">
                  Requested on: <?php echo date("d M Y, h:i A", strtotime($booking['booking_date'])); ?>
                </p>
              </div>
              <div class="d-flex align-items-center">
                <span class="badge bg-<?php echo $booking['status'] == 'pending' ? 'warning text-dark' : 'secondary'; ?> me-3 fs-6">
                    <?php echo ucfirst($booking['status']); ?>
                </span>
                <?php if ($booking['status'] == 'pending'): ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Actions
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <form action="update_booking.php" method="POST" class="d-inline">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="dropdown-item text-success">Approve</button>
                                </form>
                            </li>
                            <li>
                                <form action="update_booking.php" method="POST" class="d-inline">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                    <input type="hidden" name="status" value="rejected">
                                    <button type="submit" class="dropdown-item text-danger">Reject</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="list-group-item text-center p-4">No recent bookings found.</div>
      <?php endif; ?>
    </div>
    <div class="text-end mt-2">
    </div>
  </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>