<?php
session_start();
include '../includes/db.php';
include '../includes/check_access.php';
require_role(['admin', 'owner', 'manager', 'staff']);

$username = $_SESSION['username'] ?? '';
$role = $_SESSION['role'] ?? '';
$view = $_GET['view'] ?? 'daily'; // Options: daily, weekly, monthly
$selectedYear = $_GET['year'] ?? date('Y');
$selectedMonth = $_GET['month'] ?? date('n');

function getSalesLogs($conn, $view, $year, $month) {
    if ($view === 'monthly') {
        $sql = "SELECT DATE_FORMAT(date_submitted, '%Y-%m') AS label, SUM(quantity) AS total_qty, SUM(revenue) AS total_revenue 
                FROM sales_logs 
                WHERE YEAR(date_submitted) = $year 
                GROUP BY label 
                ORDER BY label DESC";
    } elseif ($view === 'weekly') {
        $sql = "SELECT WEEK(date_submitted, 1) AS week_number, MONTH(date_submitted) AS month, 
                       SUM(quantity) AS total_qty, SUM(revenue) AS total_revenue 
                FROM sales_logs 
                WHERE MONTH(date_submitted) = $month AND YEAR(date_submitted) = $year 
                GROUP BY week_number 
                ORDER BY week_number ASC";
    } else {
        $sql = "SELECT DATE(date_submitted) AS label, SUM(quantity) AS total_qty, SUM(revenue) AS total_revenue 
                FROM sales_logs 
                WHERE MONTH(date_submitted) = $month AND YEAR(date_submitted) = $year 
                GROUP BY label 
                ORDER BY date_submitted DESC";
    }
    return $conn->query($sql);
}

$logs = getSalesLogs($conn, $view, $selectedYear, $selectedMonth);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Sales Logs</title>
  <style>
    body { margin: 0; font-family: Arial; background: #f6f1ea; color: #32241c; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 230px; background: #1c1c1c; color: white; padding-top: 20px; }
    .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 20px; letter-spacing: 2px; }
    .sidebar ul { list-style: none; padding: 0; }
    .sidebar li { padding: 12px 20px; cursor: pointer; }
    .sidebar li:hover { background: #333; }
    .dropdown-items { display: none; padding-left: 20px; }
    .dropdown-open .dropdown-items { display: block; }
    .topbar { margin-left: 230px; height: 60px; background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; border-bottom: 1px solid #ddd; }
    .main { margin-left: 230px; padding: 30px; padding-top: 90px; }
    .username-dropdown { position: relative; }
    .username-dropdown span { cursor: pointer; }
    .dropdown-content { display: none; position: absolute; right: 0; top: 40px; background: white; border: 1px solid #ccc; box-shadow: 0px 4px 6px rgba(0,0,0,0.1); z-index: 999; }
    .dropdown-content a { padding: 10px 20px; display: block; text-decoration: none; color: black; }
    .dropdown-content a:hover { background: #eee; }
    select { padding: 8px 14px; border-radius: 5px; border: 1px solid #cbbfa0; background: #fffaf5; font-size: 14px; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; background-color: #fffaf5; border-radius: 10px; }
    th, td { padding: 12px; text-align: center; border-bottom: 1px solid #ddd; }
    th { background-color: #e6d3ba; }
    tr:hover { background-color: #f5eee7; }
    #salesOverlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.6);
      z-index: 1000;
      overflow-y: auto;
      padding: 30px 0;
    }
  </style>
</head>
<body>
<div class="sidebar">
  <h2>5G COFFEEHOUSE</h2>
  <ul>
    <li onclick="location.href='../dashboard/dashboard.php'">Dashboard</li>
    <li onclick="toggleDropdown(this)">Inventory Management
      <ul class="dropdown-items">
        <li onclick="event.stopPropagation(); location.href='../inventory/view-inventory.php'">View Inventory</li>
        <li onclick="event.stopPropagation(); location.href='../inventory/input-inventory.php'">Input Inventory Log</li>
      </ul>
    </li>
    <li onclick="toggleDropdown(this)">Sales
      <ul class="dropdown-items">
        <li onclick="event.stopPropagation(); location.href='sales.php'">Daily Sales</li>
        <li onclick="event.stopPropagation(); location.href='sales-logs.php'">Sales Logs</li>
      </ul>
    </li>
    <?php if ($role === 'admin' || $role === 'owner'): ?>
      <li onclick="location.href='../register.php'">Create Account</li>
    <?php endif; ?>
  </ul>
</div>
<div class="topbar">
  <h3>Sales Logs</h3>
  <div class="username-dropdown">
    <span onclick="toggleUserDropdown()">Welcome, <?= htmlspecialchars($username) ?> ▼</span>
    <div class="dropdown-content" id="userDropdown">
      <a href="../includes/logout.php">Logout</a>
    </div>
  </div>
</div>
<div class="main">
  <form method="GET">
    <select name="view" onchange="this.form.submit()">
      <option value="daily" <?= $view === 'daily' ? 'selected' : '' ?>>Daily</option>
      <option value="weekly" <?= $view === 'weekly' ? 'selected' : '' ?>>Weekly</option>
      <option value="monthly" <?= $view === 'monthly' ? 'selected' : '' ?>>Monthly</option>
    </select>

    <?php if ($view !== 'monthly'): ?>
      <select name="month" onchange="this.form.submit()">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m == $selectedMonth ? 'selected' : '' ?>>
            <?= date('F', mktime(0, 0, 0, $m, 10)) ?>
          </option>
        <?php endfor; ?>
      </select>
    <?php endif; ?>

    <select name="year" onchange="this.form.submit()">
      <?php for ($y = 2023; $y <= date('Y'); $y++): ?>
        <option value="<?= $y ?>" <?= $y == $selectedYear ? 'selected' : '' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
  </form>

  <?php if ($view === 'monthly'): ?>
    <h2><?= $selectedYear ?></h2>
    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
      <?php while ($row = $logs->fetch_assoc()): 
        $monthName = date('F', strtotime($row['label'] . '-01'));
      ?>
        <div style="flex: 1 0 22%; padding: 20px; background: #fff; border-radius: 10px; box-shadow: 1px 1px 6px #ccc;">
          <h3><?= $monthName ?></h3>
          <p><strong>Qty:</strong> <?= number_format($row['total_qty']) ?></p>
          <p><strong>Revenue:</strong> ₱<?= number_format($row['total_revenue'], 2) ?></p>
        </div>
      <?php endwhile; ?>
    </div>

  <?php elseif ($view === 'weekly'): ?>
    <h2><?= date('F', mktime(0, 0, 0, $selectedMonth, 1)) . " $selectedYear" ?></h2>
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;">
      <?php 
        $weekCount = 1;
        while ($row = $logs->fetch_assoc()):
      ?>
        <div style="padding: 15px; background: #fff; border-radius: 10px; box-shadow: 1px 1px 6px #ccc;">
          <h4>Week <?= $weekCount++ ?></h4>
          <p><strong>Qty:</strong> <?= $row['total_qty'] ?></p>
          <p><strong>Revenue:</strong> ₱<?= number_format($row['total_revenue'], 2) ?></p>
        </div>
      <?php endwhile; ?>
    </div>

  <?php elseif ($view === 'daily'): ?>
    <h2><?= date('F', mktime(0, 0, 0, $selectedMonth, 1)) . " $selectedYear" ?></h2>
    <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px;">
      <?php
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $selectedYear);
        $salesMap = [];
        while ($row = $logs->fetch_assoc()) {
          $day = date('j', strtotime($row['label']));
          $salesMap[$day] = $row;
        }

        for ($i = 1; $i <= $daysInMonth; $i++):
          $data = $salesMap[$i] ?? ['total_qty' => 0, 'total_revenue' => 0];
          $fullDate = sprintf('%04d-%02d-%02d', $selectedYear, $selectedMonth, $i);
      ?>
        <div onclick="showOverlay('<?= $fullDate ?>')" style="cursor:pointer; padding: 15px; background: #fff; border-radius: 10px; box-shadow: 1px 1px 6px #ccc;">
          <h4><?= $i ?></h4>
          <p><strong>Qty:</strong> <?= $data['total_qty'] ?></p>
          <p><strong>Revenue:</strong> ₱<?= number_format($data['total_revenue'], 2) ?></p>
        </div>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <div id="salesOverlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.6); z-index:1000;">
    <div id="overlayContent" style="background:#fff; margin:50px auto; padding:20px; width:80%; max-width:600px; border-radius:10px;"></div>
  </div>
</div>

<script>
function toggleUserDropdown() {
  const dd = document.getElementById('userDropdown');
  dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
}
function toggleDropdown(el) {
  el.classList.toggle('dropdown-open');
}
function showOverlay(date) {
  fetch('../includes/get_sales_by_date.php?date=' + encodeURIComponent(date))
    .then(res => {
      if (!res.ok) throw new Error('Network response was not ok');
      return res.json();
    })
    .then(data => {
      if (!Array.isArray(data) || data.length === 0) {
        alert("No sales data available for this date.");
        return;
      }

      let totalQty = 0;
      let totalRevenue = 0;
      const rowsHtml = data.map(row => {
        const qty = parseInt(row.quantity);
        const revenue = parseFloat(row.revenue);
        totalQty += qty;
        totalRevenue += revenue;
        return `<tr><td>${row.product_name}</td><td>${qty}</td><td>₱${revenue.toFixed(2)}</td></tr>`;
      }).join('');

      const container = document.getElementById('overlayContent');
      container.innerHTML = `
        <h3>Sales for ${date}</h3>
        <table>
          <tr><th>Product</th><th>Qty</th><th>Revenue</th></tr>
          ${rowsHtml}
          <tr><th>Total</th><th>${totalQty}</th><th>₱${totalRevenue.toFixed(2)}</th></tr>
        </table>
        <div style="text-align: right;">
          <button onclick="hideOverlay()" style="background:none;border:none;font-size:18px;cursor:pointer;">✕</button>
        </div>
      `;
      document.getElementById('salesOverlay').style.display = 'block';
      console.log('Sales data fetched:', data);
    })
    .catch(error => {
      console.error('Error fetching sales data:', error);
      alert("Failed to fetch sales data.");
    });
}

function hideOverlay() {
  document.getElementById('salesOverlay').style.display = 'none';
}

document.addEventListener('keydown', function(event) {
  if (event.key === 'Escape') {
    hideOverlay();
  }
});
</script>
</body>
</html>