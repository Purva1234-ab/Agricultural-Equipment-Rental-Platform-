<?php
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header("Location: login.html");
    exit();
}

$farmer_id = $_SESSION['user_id'];

// --- REMOVED: All PHP logic for handling date-based booking from the modal is gone. ---


// --- FETCH DASHBOARD STATS ---
$sql_stats = "SELECT 
    (SELECT COUNT(*) FROM bookings WHERE farmer_id = ? AND status = 'approved') AS active_bookings,
    (SELECT COUNT(*) FROM bookings WHERE farmer_id = ? AND status = 'pending') AS pending_requests,
    (SELECT COUNT(*) FROM equipment WHERE available = 1) AS available_equipment";

$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->bind_param("ii", $farmer_id, $farmer_id);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

$activeBookings = $stats['active_bookings'] ?? 0;
$pendingRequests = $stats['pending_requests'] ?? 0;
$availableEquip = $stats['available_equipment'] ?? 0;


// --- PAGINATION & SEARCH LOGIC ---
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 6;
$offset = ($page - 1) * $items_per_page;

$count_sql = "SELECT COUNT(*) FROM equipment e WHERE e.available = 1";
if (!empty($search)) {
    $count_sql .= " AND (e.title LIKE ? OR e.description LIKE ?)";
}
$stmt_count = $conn->prepare($count_sql);
if (!empty($search)) {
    $searchTerm = "%{$search}%";
    $stmt_count->bind_param("ss", $searchTerm, $searchTerm);
}
$stmt_count->execute();
$total_items = $stmt_count->get_result()->fetch_row()[0];
$total_pages = ceil($total_items / $items_per_page);


// --- MODIFIED MAIN EQUIPMENT QUERY ---
$sql = "SELECT 
            e.*, 
            u.fullname AS provider_name,
            -- Check #1: Get the personal booking status for the logged-in user
            (
                SELECT b.status
                FROM bookings b
                WHERE b.equipment_id = e.equipment_id
                  AND b.farmer_id = ?
                  AND b.status IN ('pending', 'approved')
                ORDER BY b.booking_date DESC
                LIMIT 1
            ) AS personal_booking_status,
            -- Check #2: Check if the equipment is booked by ANYONE (public status)
            EXISTS (
                SELECT 1
                FROM bookings b
                WHERE b.equipment_id = e.equipment_id
                  AND b.status = 'approved'
            ) AS is_booked
        FROM equipment e
        JOIN users u ON e.provider_id = u.user_id
        WHERE e.available = 1";

$params = [$farmer_id];
$types = "i";

if (!empty($search)) {
    $sql .= " AND (e.title LIKE ? OR e.description LIKE ?)";
    $searchTerm = "%{$search}%";
    array_push($params, $searchTerm, $searchTerm);
    $types .= "ss";
}

$sql .= " ORDER BY e.equipment_id DESC LIMIT ? OFFSET ?";
array_push($params, $items_per_page, $offset);
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>AgriRent Farmer Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body { font-family: 'Poppins', sans-serif; background-color: #f3f8f3; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: white; text-decoration: none; display: block; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; transition: background 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: rgba(255,255,255,0.15); }
    .main-content { margin-left: 250px; }
    .header { background-color: white; padding: 15px 25px; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: space-between; }
    .logo { font-weight: bold; font-size: 20px; color: #2d6a4f; }
    .stat-card { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); text-align: center; }
    .equip-card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.3s; height: 100%; display: flex; flex-direction: column; }
    .equip-card:hover { transform: translateY(-5px); }
    .equip-card img { width: 100%; height: 180px; object-fit: cover; }
    .equip-card .card-body { padding: 15px; flex-grow: 1; display: flex; flex-direction: column; }
    .equip-card .price { font-weight: bold; color: #40916c; font-size: 1.2rem; }
    .equip-card .card-footer { background-color: #fff; border-top: 1px solid #eee; padding: 10px 15px; }
  </style>
</head>
<body>
  
  <div class="sidebar">
    <h4 class="text-center mb-4">🌾 AgriRent</h4>
    <a href="farmer_dashboard.php" class="active"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="farmer_profile.php"><i class="bi bi-person-fill me-2"></i>My Profile</a>
    <a href="farmer_booking.php"><i class="bi bi-calendar-check-fill me-2"></i>My Bookings</a>
  </div>

  <div class="main-content">
    <div class="header">
      <div class="logo">
        Welcome, <?php echo htmlspecialchars($_SESSION['fullname'] ?? $_SESSION['username']); ?>!
      </div>
      <div>
        <a href="logout.php" onclick="return confirm('Do you really want to logout?');" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
        </a>
      </div>
    </div>

    <div class="container-fluid p-4">
      
      <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_message']['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
      <?php endif; ?>

      <form method="GET" action="farmer_dashboard.php" class="input-group mb-4 shadow-sm">
        <input type="text" name="search" class="form-control" placeholder="Search equipment..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-success"><i class="bi bi-search"></i> Search</button>
      </form>

      <div class="row g-4 mb-4">
        <div class="col-md-4"><div class="stat-card"><h3><?php echo $activeBookings; ?></h3><p>Your Active Bookings</p></div></div>
        <div class="col-md-4"><div class="stat-card"><h3><?php echo $availableEquip; ?></h3><p>Total Available Equipment</p></div></div>
        <div class="col-md-4"><div class="stat-card"><h3><?php echo $pendingRequests; ?></h3><p>Your Pending Requests</p></div></div>
      </div>

      <h5 class="mb-3">Available Equipment</h5>
      <div class="row g-4">
        <?php if ($result && $result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
              <div class="equip-card">
                <img src="<?php echo htmlspecialchars($row['image'] ?: 'path/to/default.jpg'); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                <div class="card-body">
                    <h5><?php echo htmlspecialchars($row['title']); ?></h5>
                    <p class="text-muted small"><?php echo htmlspecialchars(substr($row['description'], 0, 80)) . '...'; ?></p>
                    <p class="price mt-auto">₹<?php echo number_format($row['price'], 2); ?> / day</p>
                    <p class="mb-0"><small>Provider: <?php echo htmlspecialchars($row['provider_name']); ?></small></p>
                </div>
                <div class="card-footer">
                  <div class="d-grid gap-2">
                      <a href="view_equipment.php?id=<?php echo $row['equipment_id']; ?>" class="btn btn-sm btn-outline-secondary">View Details</a>
                      
                      <?php
                        $personalStatus = $row['personal_booking_status'];
                        $isBooked = $row['is_booked'];

                        if ($personalStatus === 'pending') {
                            echo '<button class="btn btn-warning w-100" disabled>Pending for Approval</button>';
                        } elseif ($personalStatus === 'approved') {
                            echo '<button class="btn btn-info w-100" disabled>You\'ve Booked This</button>';
                        } elseif ($isBooked) {
                            echo '<button class="btn btn-secondary w-100" disabled>Currently Booked</button>';
                        } else {
                            echo '
                            <form method="POST" action="book_equipment.php" onsubmit="return confirm(\'Send a booking request for this item?\');">
                                <input type="hidden" name="equipment_id" value="' . $row['equipment_id'] . '">
                                <button type="submit" class="btn btn-success w-100">Book Now</button>
                            </form>';
                        }
                      ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="col-12"><div class="alert alert-info">No equipment found matching your criteria.</div></div>
        <?php endif; ?>
      </div>

      <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-5">
          <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
              <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo htmlspecialchars($search); ?>"><?php echo $i; ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>