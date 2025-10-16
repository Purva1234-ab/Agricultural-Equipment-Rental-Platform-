<?php
require 'config.php';

// Security: Ensure only providers can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}
$provider_id = $_SESSION['user_id'];

// This query securely fetches only the reports related to the provider's equipment
$sql = "SELECT
            d.dispute_id, d.report_text, d.report_date, d.status,
            b.booking_id,
            e.title AS equipment_title,
            farmer.fullname AS farmer_name
        FROM disputes d
        JOIN bookings b ON d.booking_id = b.booking_id
        JOIN users farmer ON d.farmer_id = farmer.user_id
        JOIN equipment e ON b.equipment_id = e.equipment_id
        WHERE e.provider_id = ? -- This is the key security filter
        ORDER BY d.report_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>My Reports - Provider Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background-color: #f8f9fa; font-family: 'Poppins', sans-serif; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: rgba(255, 255, 255, 0.8); text-decoration: none; display: flex; align-items: center; padding: 12px 20px; border-radius: 8px; margin: 5px 10px; transition: background 0.3s, color 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: #fff; color: #2d6a4f; font-weight: 500; }
    .main-content { margin-left: 250px; }
    .table thead { background-color: #2d6a4f; color: white; }
    .table td, .table th { vertical-align: middle; }
  </style>
</head>
<body>

  <div class="sidebar">
    <h4 class="text-center mb-4 ps-2">🚜 AgriRent Provider</h4>
    <a href="provider_dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="provider_equipment.php"><i class="bi bi-tools me-2"></i>My Equipment</a>
    <a href="provider_bookings.php"><i class="bi bi-calendar-check-fill me-2"></i>All Bookings</a>
    <a href="provider_reports.php" class="active"><i class="bi bi-exclamation-triangle-fill me-2"></i>My Reports</a>
    <a href="provider_profile.php"><i class="bi bi-person-fill me-2"></i>Profile</a>
    <hr class="text-white-50 mx-3">
    <a href="logout.php" onclick="return confirm('Do you really want to logout?');"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>

  <div class="main-content p-4">
    <h2 class="mb-4">Reports on My Equipment</h2>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_message']['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>

    <div class="table-responsive bg-white rounded shadow-sm">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Date</th>
            <th>Farmer</th>
            <th>Equipment</th>
            <th>Issue Reported</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($reports) > 0): ?>
            <?php foreach ($reports as $report): ?>
              <tr>
                <td><?php echo date('d M Y', strtotime($report['report_date'])); ?></td>
                <td><?php echo htmlspecialchars($report['farmer_name']); ?></td>
                <td><?php echo htmlspecialchars($report['equipment_title']); ?></td>
                <td><?php echo htmlspecialchars($report['report_text']); ?></td>
                <td>
                    <span class="badge <?php echo $report['status'] == 'open' ? 'bg-danger' : 'bg-success'; ?>">
                        <?php echo ucfirst($report['status']); ?>
                    </span>
                </td>
                <td>
                  <?php if ($report['status'] == 'open'): ?>
                    <form action="update_dispute_status.php" method="POST">
                      <input type="hidden" name="dispute_id" value="<?php echo $report['dispute_id']; ?>">
                      <button type="submit" name="status" value="resolved" class="btn btn-success btn-sm">Mark Resolved</button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted">-</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="6" class="text-center p-4">No reports found for your equipment.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>