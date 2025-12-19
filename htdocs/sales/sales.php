<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/check_access.php';
require_role(['admin', 'owner', 'manager', 'staff']);

$username = $_SESSION['username'] ?? '';
$role     = $_SESSION['role'] ?? '';
$category = $_GET['type'] ?? 'all';

$sql = "SELECT * FROM sales";
$params = [];
$types = "";

if ($category !== 'all') {
    $sql .= " WHERE category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY product_name ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL prepare failed: " . htmlspecialchars($conn->error));
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Sales</title>
  <style>
    body { margin: 0; font-family: Arial; background: #f6f1ea; color: #32241c; }
    .sidebar {
        position: fixed; top: 0; left: 0; height: 100vh; width: 230px;
        background: #1c1c1c; color: white; padding-top: 20px;
    }
    .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 20px; letter-spacing: 2px; }
    .sidebar ul { list-style: none; padding: 0; }
    .sidebar li { padding: 12px 20px; cursor: pointer; }
    .sidebar li:hover { background: #333; }
    .dropdown-items { display: none; padding-left: 20px; }
    .dropdown-open .dropdown-items { display: block; }
    .topbar {
        margin-left: 230px; height: 60px; background: #fff;
        display: flex; justify-content: space-between; align-items: center;
        padding: 0 20px; border-bottom: 1px solid #ddd;
    }
    .main { margin-left: 230px; padding: 30px; padding-top: 90px; }
    .username-dropdown { position: relative; }
    .username-dropdown span { cursor: pointer; }
    .dropdown-content {
        display: none; position: absolute; right: 0; top: 40px;
        background: white; border: 1px solid #ccc;
        box-shadow: 0px 4px 6px rgba(0,0,0,0.1); z-index: 999;
    }
    .dropdown-content a {
        padding: 10px 20px; display: block; text-decoration: none; color: black;
    }
    .dropdown-content a:hover { background: #eee; }
    select, input[type=search], button {
        padding: 8px 14px; border-radius: 5px;
        border: 1px solid #cbbfa0; background: #fffaf5; font-size: 14px;
    }
    table {
        width: 100%; border-collapse: collapse;
        background-color: #fffaf5; border-radius: 10px;
    }
    th, td {
        padding: 12px; text-align: center; border-bottom: 1px solid #ddd;
    }
    th { background-color: #e6d3ba; }
    tr:hover { background-color: #f5eee7; }
    .qty-box { display: flex; align-items: center; justify-content: center; gap: 5px; }
    .qty-box input {
        width: 50px; text-align: center;
        padding: 5px; border-radius: 4px;
        border: 1px solid #aaa;
    }
    .qty-box button {
        padding: 5px 10px; font-size: 16px; background: #5c3d2e; color: white;
        border: none; border-radius: 4px; cursor: pointer;
    }
    #endDayModal {
      display: none;
      position: fixed; top: 0; left: 0; width: 100%; height: 100%;
      background: rgba(0,0,0,0.4); justify-content: center; align-items: center;
    }
    #endDayModal .modal-content {
      background: white; padding: 30px; border-radius: 10px; text-align: center;
    }
    #endDayModal button {
      margin: 10px; width: 100px;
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
  <h3>Sales</h3>
  <div class="username-dropdown">
    <span onclick="toggleUserDropdown()">Welcome, <?= htmlspecialchars($username) ?> ▼</span>
    <div class="dropdown-content" id="userDropdown">
      <a href="../includes/logout.php">Logout</a>
    </div>
  </div>
</div>

<div class="main">
  <form method="GET">
    <select name="range" onchange="this.form.submit()">
      <option value="30" <?= $range == 30 ? 'selected' : '' ?>>Last 30 Days</option>
      <option value="90" <?= $range == 90 ? 'selected' : '' ?>>Last 90 Days</option>
    </select>
    <select name="type" onchange="this.form.submit()">
      <option value="all">All</option>
      <option value="Beverage" <?= $category == 'Beverage' ? 'selected' : '' ?>>Beverage</option>
      <option value="Food" <?= $category == 'Food' ? 'selected' : '' ?>>Food</option>
    </select>
    <input type="search" id="search" placeholder="Search..." onkeyup="liveSearch()">
    <button type="button" onclick="showEndDayModal()">Submit Day</button>
  </form>
  <br>
  <table id="salesTable">
    <thead>
      <tr>
        <th>Product Name</th>
        <th>Qty</th>
        <th>Price</th>
        <th>Revenue</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr data-id="<?= $row['id'] ?>">
          <td><?= htmlspecialchars($row['product_name']) ?></td>
          <td>
            <div class="qty-box">
              <button onclick="adjustQty(this, -1)">-</button>
              <input type="number" value="<?= $row['quantity'] ?>" onchange="updateRevenue(this)">
              <button onclick="adjustQty(this, 1)">+</button>
            </div>
          </td>
          <td>₱<?= number_format($row['price'], 2) ?></td>
          <td class="revenue">₱<?= number_format($row['quantity'] * $row['price'], 2) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<!-- Modal -->
<div id="endDayModal">
  <div class="modal-content">
    <p>Done for the day? This will save today's sales and reset all quantities to 0.</p>
    <button onclick="confirmEndDay()">Yes</button>
    <button onclick="hideEndDayModal()">Cancel</button>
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
function adjustQty(btn, change) {
  const input = btn.parentElement.querySelector('input');
  let qty = parseInt(input.value) || 0;
  qty = Math.max(0, qty + change);
  input.value = qty;
  updateRevenue(input);
}
function updateRevenue(input) {
  const row = input.closest('tr');
  const qty = parseInt(input.value) || 0;
  const price = parseFloat(row.cells[2].innerText.replace('₱', ''));
  const revenueCell = row.querySelector('.revenue');
  const id = row.dataset.id;

  revenueCell.innerText = '₱' + (qty * price).toFixed(2);

  fetch('../includes/update_sales.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ id, quantity: qty })
  })
  .then(res => res.json())
  .then(data => {
    if (!data.success) alert("Failed to update.");
  });
}
function liveSearch() {
  const filter = document.getElementById("search").value.toUpperCase();
  const rows = document.querySelector("#salesTable tbody").rows;
  for (let row of rows) {
    const cell = row.cells[0];
    row.style.display = cell.textContent.toUpperCase().includes(filter) ? "" : "none";
  }
}
function showEndDayModal() {
  document.getElementById('endDayModal').style.display = 'flex';
}
function hideEndDayModal() {
  document.getElementById('endDayModal').style.display = 'none';
}
function confirmEndDay() {
  fetch('../includes/end_day.php', {
    method: 'POST'
  }).then(res => res.json()).then(data => {
    if (data.success) {
      alert("Sales saved and reset for today.");
      location.reload();
    } else {
      alert("Something went wrong.");
    }
  });
}
</script>
</body>
</html>