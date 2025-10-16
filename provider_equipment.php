<?php
require 'config.php';

// Check if provider is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$provider_id = $_SESSION['user_id'];

// --- MODIFIED SQL QUERY ---
// This query now includes a subquery to check if there is an 'approved' booking
// for each piece of equipment.
$equipment_list = [];
$sql = "SELECT 
            e.*,
            EXISTS (
                SELECT 1 
                FROM bookings b 
                WHERE b.equipment_id = e.equipment_id AND b.status = 'approved'
            ) AS is_currently_booked
        FROM equipment e 
        WHERE e.provider_id = ? 
        ORDER BY e.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $equipment_list[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>My Equipment - AgriRent</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Poppins', sans-serif;
    }
    .main-content {
        margin-left: 250px;
        padding: 20px;
    }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: rgba(255, 255, 255, 0.8); text-decoration: none; display: flex; align-items: center; padding: 12px 20px; border-radius: 8px; margin: 5px 10px; transition: background 0.3s, color 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: #fff; color: #2d6a4f; font-weight: 500; }
    h2 {
      color: #2d6a4f;
      margin-bottom: 20px;
    }
    .equipment-card {
      background: white;
      border-radius: 10px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.07);
      margin-bottom: 20px;
      display: flex;
      flex-direction: column;
      height: 100%;
    }
    .equipment-card img {
      width: 100%;
      height: 180px;
      object-fit: cover;
      border-radius: 8px 8px 0 0;
    }
    .equipment-info {
      padding: 15px;
      flex-grow: 1;
      display: flex;
      flex-direction: column;
    }
    .equipment-actions {
        padding: 0 15px 15px 15px;
        border-top: 1px solid #eee;
        padding-top: 15px;
    }
    .status-badge {
      font-size: 0.85rem;
      font-weight: 500;
      padding: 0.35em 0.65em;
    }
    .status-available { background-color: #d1e7dd; color: #0f5132; }
    .status-unavailable { background-color: #e2e3e5; color: #41464b; }
    /* ADDED: New style for the "Booked" status */
    .status-booked { background-color: #cfe2ff; color: #084298; }
  </style>
</head>
<body>
  <div class="sidebar">
    <h4 class="text-center mb-4 ps-2">🚜 AgriRent Provider</h4>
    <a href="provider_dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="provider_equipment.php" class="active"><i class="bi bi-tools me-2"></i>My Equipment</a>
    <a href="provider_bookings.php"><i class="bi bi-calendar-check-fill me-2"></i>All Bookings</a>
    <a href="provider_reports.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>My Reports</a>
    <a href="provider_profile.php"><i class="bi bi-person-fill me-2"></i>Profile</a>
    <hr class="text-white-50 mx-3">
    <a href="logout.php" onclick="return confirm('Do you really want to logout?');"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>
  
  <div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Equipment</h2>
        <a href="add_equipment.html" class="btn btn-success"><i class="bi bi-plus-circle-fill me-2"></i>Add New Equipment</a>
    </div>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_message']['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>

    <?php if (count($equipment_list) > 0): ?>
      <div class="row">
        <?php foreach ($equipment_list as $eq): ?>
          <div class="col-md-6 col-lg-4 mb-4">
            <div class="equipment-card">
              <img src="<?php echo htmlspecialchars($eq['image'] ?: 'default.jpg'); ?>" alt="Equipment Image">
              <div class="equipment-info">
                <h5><?php echo htmlspecialchars($eq['title']); ?></h5>
                <p class="text-muted mb-2"><?php echo htmlspecialchars($eq['category']); ?></p>
                <p class="mb-2"><strong>Price:</strong> ₹<?php echo number_format($eq['price'], 2); ?>/day</p>
                <div class="mt-auto">
                    <strong>Status:</strong>
                    <?php
                        if ($eq['is_currently_booked']) {
                            echo '<span class="badge status-booked">Booked</span>';
                        } elseif ($eq['available']) {
                            echo '<span class="badge status-available">Available</span>';
                        } else {
                            echo '<span class="badge status-unavailable">Unavailable</span>';
                        }
                    ?>
                </div>
              </div>
              <div class="equipment-actions d-grid gap-2">
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="text-center p-5 bg-white rounded shadow-sm">
          <h4>No equipment found.</h4>
          <p>You haven't added any equipment to your inventory yet.</p>
          <a href="add_equipment.html" class="btn btn-success mt-2">Click here to add your first item</a>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>