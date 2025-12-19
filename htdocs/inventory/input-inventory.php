<?php
session_start();
include '../includes/db.php';
include '../includes/check_access.php';
require_role(['admin', 'manager', 'staff']);

$username = $_SESSION['username'] ?? '';
$role = $_SESSION['role'] ?? '';
$typeFilter = $_GET['type'] ?? 'all';
$itemFilter = $_GET['item'] ?? 'all';
$rangeFilter = $_GET['range'] ?? '30';

$dateLimit = date('Y-m-d', strtotime("-$rangeFilter days"));

$itemRes = $conn->query("SELECT id, item_name FROM inventory ORDER BY item_name ASC");
$items = $itemRes->fetch_all(MYSQLI_ASSOC);

$where = [];
if ($itemFilter !== 'all') $where[] = "inventory_id = '$itemFilter'";
if ($typeFilter !== 'all') $where[] = "type = '$typeFilter'";
$where[] = "date >= '$dateLimit'";
$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

$query = "
    SELECT inventory.item_name, logs.type, logs.quantity, logs.date, logs.updated_by
    FROM (
        SELECT 'incoming' as type, inventory_id, quantity, date, updated_by FROM incoming_logs
        UNION ALL
        SELECT 'outgoing' as type, inventory_id, quantity, date, updated_by FROM outgoing_logs
    ) as logs
    JOIN inventory ON logs.inventory_id = inventory.id
    $whereSql
    ORDER BY date DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Input Inventory Logs</title>
    <style>
        body {
            margin: 0;
            font-family: Arial;
            background: #f6f1ea;
            color: #32241c;
        }
        .sidebar {
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            width: 230px;
            background: #1c1c1c;
            color: white;
            padding-top: 20px;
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
            display: none;
            position: absolute;
            right: 0;
            top: 40px;
            background: white;
            border: 1px solid #ccc;
            box-shadow: 0px 4px 6px rgba(0,0,0,0.1);
            z-index: 999;
        }
        .dropdown-content a {
            padding: 10px 20px;
            display: block;
            text-decoration: none;
            color: black;
        }
        .dropdown-content a:hover {
            background: #eee;
        }
        .main {
            margin-left: 230px;
            padding: 30px;
        }
        select, input[type=date] {
            padding: 7px 10px;
            margin-right: 8px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
            padding: 8px 14px;
            background: #4d392f;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
        }
        .overlay form {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
            width: 300px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 10px;
            border: 1px solid #d3c7b8;
            text-align: center;
        }
        .badge {
            padding: 3px 10px;
            border-radius: 8px;
            font-size: 0.9em;
        }
        .incoming {
            background: #d3f7d4;
            color: #2a7b2f;
        }
        .outgoing {
            background: #fcdede;
            color: #a33a3a;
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
    <h3>Inventory Logs</h3>
    <div class="username-dropdown">
        <span onclick="toggleUserDropdown()">Welcome, <?= htmlspecialchars($username) ?> ▼</span>
        <div class="dropdown-content" id="userDropdown">
            <a href="../includes/logout.php">Logout</a>
        </div>
    </div>
</div>

<div class="main">
    <form method="GET">
        <select name="range">
            <option value="7" <?= $rangeFilter == 7 ? 'selected' : '' ?>>Last 7 Days</option>
            <option value="30" <?= $rangeFilter == 30 ? 'selected' : '' ?>>Last 30 Days</option>
            <option value="90" <?= $rangeFilter == 90 ? 'selected' : '' ?>>Last 90 Days</option>
        </select>

        <select name="item">
            <option value="all">All Items</option>
            <?php foreach ($items as $item): ?>
                <option value="<?= $item['id'] ?>" <?= $itemFilter == $item['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($item['item_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="type">
            <option value="all">All Types</option>
            <option value="incoming" <?= $typeFilter == 'incoming' ? 'selected' : '' ?>>Incoming</option>
            <option value="outgoing" <?= $typeFilter == 'outgoing' ? 'selected' : '' ?>>Outgoing</option>
        </select>

        <button type="submit">Filter</button>
        <button type="button" onclick="document.getElementById('logOverlay').style.display='flex'">+ Add Log</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>Date</th>
                <th>Staff</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['item_name']) ?></td>
                <td><span class="badge <?= $row['type'] ?>"><?= ucfirst($row['type']) ?></span></td>
                <td><?= $row['quantity'] ?></td>
                <td><?= $row['date'] ?></td>
                <td><?= $row['updated_by'] ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="overlay" id="logOverlay">
    <form method="POST" action="submit-log.php">
        <h3>Add Inventory Log</h3>
        <label>Item:</label><br>
        <select name="inventory_id" required>
            <?php foreach ($items as $item): ?>
                <option value="<?= $item['id'] ?>"><?= htmlspecialchars($item['item_name']) ?></option>
            <?php endforeach; ?>
        </select><br><br>

        <label>Type:</label><br>
        <select name="type" required>
            <option value="incoming">Incoming</option>
            <option value="outgoing">Outgoing</option>
        </select><br><br>

        <label>Quantity:</label><br>
        <input type="number" name="quantity" required><br><br>

        <label>Date:</label><br>
        <input type="date" name="date" required><br><br>

        <input type="hidden" name="staff" value="<?= $username ?>">

        <button type="submit">Save</button>
        <button type="button" onclick="document.getElementById('logOverlay').style.display='none'">Cancel</button>
    </form>
</div>

<script>
function toggleUserDropdown() {
    const dd = document.getElementById('userDropdown');
    dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
}

function toggleDropdown(el) {
    el.classList.toggle('dropdown-open');
}

window.onclick = function(e) {
    const overlay = document.getElementById('logOverlay');
    if (e.target === overlay) overlay.style.display = 'none';
}
</script>
</body>
</html>