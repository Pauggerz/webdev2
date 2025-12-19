<?php
session_start();
include '../includes/check_access.php';
include '../includes/db.php';
require_role(['admin', 'owner', 'manager', 'staff']);

$username = $_SESSION['username'];
$role = $_SESSION['role'];

$graphView = $_GET['graph'] ?? 'daily';
if ($graphView === 'monthly') {
  $salesQuery = "SELECT SUM(total_qty) AS qty, SUM(total_revenue) AS revenue FROM daily_sales_summary WHERE DATE_FORMAT(date_submitted, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
} elseif ($graphView === 'weekly') {
  $salesQuery = "SELECT SUM(total_qty) AS qty, SUM(total_revenue) AS revenue FROM daily_sales_summary WHERE YEARWEEK(date_submitted, 1) = YEARWEEK(CURDATE(), 1)";
} else {
  $salesQuery = "SELECT SUM(total_qty) AS qty, SUM(total_revenue) AS revenue FROM daily_sales_summary WHERE DATE(date_submitted) = CURDATE()";
}
$totalSales = $conn->query($salesQuery)->fetch_assoc();
$qty = $totalSales['qty'] ?? 0;
$revenue = $totalSales['revenue'] ?? 0;

// Outgoing COGS
$cogs = $conn->query("
  SELECT SUM(o.quantity * i.unit_price) AS total
  FROM outgoing_logs o
  JOIN inventory i ON o.inventory_id = i.id
")->fetch_assoc()['total'] ?? 0;

// Remaining COGS = current inventory * unit_price
$inventoryValue = $conn->query("
  SELECT SUM((beginning_inventory + (
    SELECT IFNULL(SUM(quantity),0) FROM incoming_logs WHERE inventory_id = i.id
  ) - (
    SELECT IFNULL(SUM(quantity),0) FROM outgoing_logs WHERE inventory_id = i.id
  )) * unit_price) AS value
  FROM inventory i
")->fetch_assoc()['value'] ?? 0;

// Inventory Summary
$inHand = $conn->query("SELECT SUM(beginning_inventory) AS in_hand FROM inventory")->fetch_assoc()['in_hand'] ?? 0;
$totalInventory = $conn->query("
  SELECT SUM((beginning_inventory + (
    SELECT IFNULL(SUM(quantity),0) FROM incoming_logs WHERE inventory_id = i.id
  ) - (
    SELECT IFNULL(SUM(quantity),0) FROM outgoing_logs WHERE inventory_id = i.id
  ))) AS current_total
  FROM inventory i
")->fetch_assoc()['current_total'] ?? 0;

$willBeReceived = $conn->query("SELECT SUM(quantity) AS incoming FROM incoming_logs")->fetch_assoc()['incoming'] ?? 0;

$incomingQty = $conn->query("SELECT SUM(quantity) AS total FROM incoming_logs")->fetch_assoc()['total'] ?? 0;
$outgoingQty = $conn->query("SELECT SUM(quantity) AS total FROM outgoing_logs")->fetch_assoc()['total'] ?? 0;

// Calculate Profit
$profit = $revenue - $cogs;

// Line graph data (default: daily)
if ($graphView === 'monthly') {
  $chartQuery = "SELECT DATE_FORMAT(date_submitted, '%Y-%m') AS label, SUM(total_revenue) AS value FROM daily_sales_summary GROUP BY label ORDER BY label";
} elseif ($graphView === 'weekly') {
  $chartQuery = "SELECT CONCAT(YEAR(date_submitted), '-W', WEEK(date_submitted, 1)) AS label, SUM(total_revenue) AS value FROM daily_sales_summary GROUP BY label ORDER BY label";
} else {
  $chartQuery = "SELECT DATE(date_submitted) AS label, SUM(total_revenue) AS value FROM daily_sales_summary GROUP BY label ORDER BY label";
}
$chartData = $conn->query($chartQuery);
$labels = []; $values = [];
while ($row = $chartData->fetch_assoc()) {
  $labels[] = $row['label'];
  $values[] = $row['value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>5G Dashboard</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background: #f7f2ec;
      color: #333;
    }
    .sidebar {
      position: fixed;
      top: 0; left: 0;
      height: 100vh;
      width: 230px;
      background: #1c1c1c;
      color: white;
      padding-top: 20px;
      transition: width 0.3s;
    }
    .sidebar h2 {
      text-align: center;
      margin-bottom: 30px;
      font-size: 20px;
      letter-spacing: 2px;
    }
    .sidebar ul {
      list-style: none;
      padding: 0;
    }
    .sidebar li {
      padding: 12px 20px;
      cursor: pointer;
    }
    .sidebar li:hover {
      background: #333;
    }
    .dropdown-items {
      display: none;
      padding-left: 20px;
    }
    .dropdown-open .dropdown-items {
      display: block;
    }
    .topbar {
      margin-left: 230px;
      height: 60px;
      background: #fff;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 20px;
      border-bottom: 1px solid #ddd;
    }
    .username-dropdown {
      position: relative;
    }
    .username-dropdown span {
      cursor: pointer;
    }
    .dropdown-content {
      position: absolute;
      top: 30px;
      right: 0;
      background: white;
      border: 1px solid #ccc;
      display: none;
    }
    .dropdown-content a {
      display: block;
      padding: 10px;
      text-decoration: none;
      color: black;
    }
    .dropdown-content a:hover {
      background: #eee;
    }
    .main {
      margin-left: 230px;
      padding: 20px;
    }
    .card-container {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
    }
    .card {
      background: white;
      padding: 20px;
      border-radius: 10px;
      flex: 1;
      min-width: 200px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    canvas {
      margin-top: 20px;
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    form#graphForm {
      margin-top: 20px;
      margin-bottom: 10px;
    }
    form#graphForm select {
      padding: 5px 10px;
      font-size: 14px;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h2>5G COFFEEHOUSE</h2>
    <ul>
      <li onclick="location.href='dashboard.php'">Dashboard</li>
      <li onclick="toggleDropdown(this)">Inventory Management
        <ul class="dropdown-items">
          <li onclick="location.href='../inventory/view-inventory.php'">View Inventory</li>
          <li onclick="location.href='../inventory/input-inventory.php'">Input Inventory Log</li>
        </ul>
      </li>
    <li onclick="toggleDropdown(this)">Sales
      <ul class="dropdown-items">
        <li onclick="location.href='../sales/sales.php'">View Sales</li>
        <li onclick="location.href='../sales/sales-logs.php'">Sales History</li>
      </ul>
    </li>
      <?php if ($role === 'admin' || $role === 'owner'): ?>
        <li onclick="location.href='../register.php'">Create Account</li>
      <?php endif; ?>
    </ul>
  </div>

  <div class="topbar">
    <h3>Dashboard</h3>
    <div class="username-dropdown">
      <span onclick="toggleUserDropdown()">Welcome, <?= htmlspecialchars($username) ?> ▼</span>
      <div class="dropdown-content" id="userDropdown">
        <a href="../includes/logout.php">Logout</a>
      </div>
    </div>
  </div>

  <div class="main">
    <form id="graphForm" method="get" action="dashboard.php">
      <label for="graphSelect">View Dashboard by:</label>
      <select id="graphSelect" name="graph" onchange="this.form.submit()">
        <option value="daily" <?= $graphView === 'daily' ? 'selected' : '' ?>>Daily</option>
        <option value="weekly" <?= $graphView === 'weekly' ? 'selected' : '' ?>>Weekly</option>
        <option value="monthly" <?= $graphView === 'monthly' ? 'selected' : '' ?>>Monthly</option>
      </select>
    </form>
    <div class="card-container">
      <div class="card">
        <h4>Total Sales</h4>
        <p><?= number_format($qty) ?></p>
      </div>
      <div class="card">
        <h4>Revenue</h4>
        <p>₱<?= number_format($revenue, 2) ?></p>
      </div>
      <div class="card">
        <h4>Incoming</h4>
        <p><?= number_format($incomingQty) ?></p>
      </div>
      <div class="card">
        <h4>Outgoing</h4>
        <p><?= number_format($outgoingQty) ?></p>
      </div>
    </div>
    <div class="card-container">
      <div class="card">
        <h4>Inventory Summary</h4>
        <p>In Hand: <?= number_format($inHand) ?></p>
        <p>Total Inventory: <?= number_format($totalInventory) ?></p>
      </div>
    </div>

    <canvas id="salesChart" width="600" height="300"></canvas>
  </div>

  <script>
    function toggleDropdown(el) {
      el.classList.toggle('dropdown-open');
    }
    function toggleUserDropdown() {
      const dd = document.getElementById('userDropdown');
      dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
    }

    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
          label: 'Revenue',
          data: <?= json_encode($values) ?>,
          borderColor: '#5c3d2e',
          backgroundColor: 'rgba(92, 61, 46, 0.2)',
          fill: true,
          tension: 0.1
        }]
      },
      options: {
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: function(value) {
                return '₱' + value.toLocaleString();
              }
            }
          }
        },
        plugins: {
          legend: {
            display: true,
            position: 'top'
          },
          tooltip: {
            callbacks: {
              label: function(context) {
                return '₱' + context.parsed.y.toLocaleString();
              }
            }
          }
        }
      }
    });
  </script>
</body>
</html>