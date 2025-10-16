<?php
require 'config.php';

// Ensure provider is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$provider_id = $_SESSION['user_id'];

// --- FILTERING & PAGINATION LOGIC ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$allowed_filters = ['all', 'pending', 'approved', 'completed', 'rejected', 'canceled'];
if (!in_array($filter, $allowed_filters)) {
    $filter = 'all';
}

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// --- TOTAL COUNT QUERY (for pagination) ---
$count_sql = "SELECT COUNT(*) FROM bookings b JOIN equipment e ON b.equipment_id = e.equipment_id WHERE e.provider_id = ?";
$params_count = [$provider_id];
$types_count = "i";
if ($filter !== 'all') {
    $count_sql .= " AND b.status = ?";
    $params_count[] = $filter;
    $types_count .= "s";
}
$stmt_count = $conn->prepare($count_sql);
$stmt_count->bind_param($types_count, ...$params_count);
$stmt_count->execute();
$total_items = $stmt_count->get_result()->fetch_row()[0];
$total_pages = ceil($total_items / $items_per_page);
$stmt_count->close();

// --- FETCH ALL BOOKINGS (with filter and pagination) ---
$bookings = [];
$bookings_sql = "SELECT b.booking_id, u.fullname AS farmer_name, e.title, b.booking_date, b.status
                 FROM bookings b
                 JOIN users u ON b.farmer_id = u.user_id
                 JOIN equipment e ON b.equipment_id = e.equipment_id
                 WHERE e.provider_id = ?";
$params = [$provider_id];
$types = "i";
if ($filter !== 'all') {
    $bookings_sql .= " AND b.status = ?";
    $params[] = $filter;
    $types .= "s";
}
$bookings_sql .= " ORDER BY b.booking_date DESC LIMIT ? OFFSET ?";
$params[] = $items_per_page;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($bookings_sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}
$stmt->close();

// Helper function for status badge colors
function get_status_badge($status) {
    switch (strtolower($status)) {
        case 'approved': return 'bg-success';
        case 'pending': return 'bg-warning text-dark';
        case 'rejected': return 'bg-danger';
        case 'completed': return 'bg-info';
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
  <title>All Bookings - Provider Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background-color: #f8f9fa; font-family: 'Poppins', sans-serif; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: rgba(255, 255, 255, 0.8); text-decoration: none; display: flex; align-items: center; padding: 12px 20px; border-radius: 8px; margin: 5px 10px; transition: background 0.3s, color 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: #fff; color: #2d6a4f; font-weight: 500; }
    .main-content { margin-left: 250px; }
    .filter-nav .btn { font-size: 0.9rem; }
    .table thead { background-color: #2d6a4f; color: white; }
    .table td, .table th { vertical-align: middle; }
  </style>
</head>
<body>

  <div class="sidebar">
    <h4 class="text-center mb-4 ps-2">🚜 AgriRent Provider</h4>
    <a href="provider_dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="provider_equipment.php"><i class="bi bi-tools me-2"></i>My Equipment</a>
    <a href="provider_bookings.php" class="active"><i class="bi bi-calendar-check-fill me-2"></i>All Bookings</a>
    <a href="provider_profile.php"><i class="bi bi-person-fill me-2"></i>Profile</a>
    <a href="provider_reports.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>My Reports</a> <a href="provider_profile.php"><i class="bi bi-person-fill me-2"></i>Profile</a>
    <hr class="text-white-50 mx-3">
    <a href="logout.php" onclick="return confirm('Do you really want to logout?');"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>

  <div class="main-content p-4">
    <h2 class="mb-4">All Bookings</h2>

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
        </div>
    </div>
    
    <div class="table-responsive bg-white rounded shadow-sm">
      <table class="table table-hover table-borderless mb-0">
        <thead>
          <tr>
            <th>Farmer Name</th>
            <th>Equipment</th>
            <th>Requested On</th>
            <th>Status</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($bookings) > 0): ?>
            <?php foreach ($bookings as $booking): ?>
              <tr>
                <td><?php echo htmlspecialchars($booking['farmer_name']); ?></td>
                <td><?php echo htmlspecialchars($booking['title']); ?></td>
                <td><?php echo date("d M Y, h:i A", strtotime($booking['booking_date'])); ?></td>
                <td><span class="badge <?php echo get_status_badge($booking['status']); ?>"><?php echo ucfirst($booking['status']); ?></span></td>
                <td class="text-center">
                  <?php if ($booking['status'] == 'pending'): ?>
                    <form action="update_booking.php" method="POST" class="d-inline">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <input type="hidden" name="status" value="approved">
                        <button type="submit" class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form action="update_booking.php" method="POST" class="d-inline">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted">No Action</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" class="text-center p-4">No bookings found for this filter.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
          <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
              <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                <a class="page-link" href="?filter=<?php echo htmlspecialchars($filter); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
  </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>