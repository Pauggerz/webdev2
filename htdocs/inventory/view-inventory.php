<?php
session_start();
include '../includes/db.php';
include '../includes/check_access.php';
require_role(['admin', 'owner', 'manager', 'staff']);

$username = $_SESSION['username'] ?? '';
$role = $_SESSION['role'] ?? '';

$selectedMonth = $_GET['month'] ?? date('m');
$selectedYear = $_GET['year'] ?? date('Y');

$query = "SELECT * FROM inventory ORDER BY item_name ASC";
$result = $conn->query($query);

function getTotal($conn, $table, $inventory_id, $month, $year) {
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM $table WHERE inventory_id = ? AND MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->bind_param("iii", $inventory_id, $month, $year);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['total'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Inventory</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f1e9;
            padding: 20px;
            color: #2e1e0f;
        }
        h1 { font-size: 36px; }
        .controls {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 20px 0;
        }
        .controls input, .controls select, .controls button {
            padding: 8px 14px;
            border-radius: 5px;
            border: 1px solid #cbbfa0;
            background: #fffaf5;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fffaf5;
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }
        th { background-color: #e6d3ba; }
        tr:hover { background-color: #f5eee7; }
        .delete-btn { color: red; cursor: pointer; }
        .edit-btn { color: #5c3d2e; cursor: pointer; }
        .delete-col, .edit-col { display: table-cell; }

        /* Overlay */
        #newItemOverlay, #editItemOverlay {
            display: none;
            position: fixed;
            z-index: 999;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.4);
        }
        .overlay-content {
            background: #fffaf5;
            margin: 100px auto;
            padding: 30px;
            width: 400px;
            border-radius: 10px;
        }
        .overlay-content input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        .overlay-content button {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            background: #5c3d2e;
            color: white;
            border: none;
            border-radius: 6px;
        }
        .cancel { background: #aaa; }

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
        .sidebar li:hover { background: #333; }
        .dropdown-items { display: none; padding-left: 20px; }
        .dropdown-open .dropdown-items { display: block; }

        .topbar {
            position: fixed;
            top: 0;
            left: 230px;
            width: calc(100% - 230px);
            height: 60px;
            line-height: 60px;
            font-size: 16px;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            border-bottom: 1px solid #ddd;
            z-index: 998;
        }
        .topbar h3 { font-size: 22px; margin: 0; }

        .username-dropdown {
            max-width: 250px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }
        .username-dropdown span { cursor: pointer; }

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
        .dropdown-content a:hover { background: #eee; }

        .main {
            margin-left: 230px;
            padding: 30px;
            padding-top: 90px;
        }

        .selected {
    background-color: #e3dbd1 !important;
}
.overlay {
  position: fixed;
  top: 0; left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(0,0,0,0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.overlay-content {
  background: white;
  padding: 30px;
  border-radius: 15px;
  width: 90%;
  max-width: 400px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.3);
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
    <h3>Inventory</h3>
    <div class="username-dropdown">
        <span onclick="toggleUserDropdown()">Welcome, <?= htmlspecialchars($username) ?> ▼</span>
        <div class="dropdown-content" id="userDropdown">
            <a href="../includes/logout.php">Logout</a>
        </div>
    </div>
</div>

<div class="main">
<h1>Inventory</h1>

<form method="GET" class="controls">
    <select name="month">
        <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= str_pad($m, 2, '0', STR_PAD_LEFT) ?>" <?= $selectedMonth == str_pad($m, 2, '0', STR_PAD_LEFT) ? 'selected' : '' ?>>
                <?= date('F', mktime(0, 0, 0, $m, 10)) ?>
            </option>
        <?php endfor; ?>
    </select>
    <select name="year">
        <?php for ($y = 2023; $y <= date('Y'); $y++): ?>
            <option value="<?= $y ?>" <?= $selectedYear == $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
    </select>
    <button type="submit">Filter</button>
    <button type="button" onclick="showAddItemOverlay()">➕ Add Item</button>
    <button type="button" id="editSelected" disabled>✏️ Edit</button>
    <button type="button" id="deleteSelected" disabled>🗑️ Delete</button>
    <select id="sortOption" onchange="sortTable()">
        <option value="">Sort</option>
        <option value="asc">Item A-Z</option>
        <option value="desc">Item Z-A</option>
    </select>
    <input type="text" id="search" placeholder="Search..." onkeyup="liveSearch()" />
</form>

<table id="inventoryTable">
    <thead>
        <tr>
            <th>Item</th>
            <th>UOM</th>
            <th>Unit Price</th>
            <th>Beginning</th>
            <th>Incoming</th>
            <th>Outgoing</th>
            <th>Current Inventory</th>
            <th>Inventory Amount</th>
            <th>Outgoing Amount</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $result->fetch_assoc()):
            $incoming = getTotal($conn, 'incoming_logs', $row['id'], $selectedMonth, $selectedYear);
            $outgoing = getTotal($conn, 'outgoing_logs', $row['id'], $selectedMonth, $selectedYear);
            $current = $row['beginning_inventory'] + $incoming - $outgoing;
            $invAmt = $current * $row['unit_price'];
            $outAmt = $outgoing * $row['unit_price'];
        ?>
        <tr data-id="<?= $row['id'] ?>"
            data-item="<?= htmlspecialchars($row['item_name']) ?>"
            data-uom="<?= $row['uom'] ?>"
            data-price="<?= $row['unit_price'] ?>"
            data-beginning="<?= $row['beginning_inventory'] ?>">
            <td><?= htmlspecialchars($row['item_name']) ?></td>
            <td><?= $row['uom'] ?></td>
            <td><strong><?= number_format($row['unit_price'], 2) ?></strong></td>
            <td><?= $row['beginning_inventory'] ?></td>
            <td><?= $incoming ?></td>
            <td><?= $outgoing ?></td>
            <td><strong><?= $current ?></strong></td>
            <td>₱<?= number_format($invAmt, 2) ?></td>
            <td>₱<?= number_format($outAmt, 2) ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>


<script>
window.onload = function () {
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      const addOverlay = document.getElementById('addItemOverlay');
      if (addOverlay && addOverlay.style.display !== 'none') {
        addOverlay.style.display = 'none';
      }
    }
  });
  function showEditItemOverlay(btn) {
    const row = btn.closest('tr');
    document.getElementById('editId').value = row.dataset.id;
    document.getElementById('editName').value = row.dataset.item;
    document.getElementById('editUom').value = row.dataset.uom;
    document.getElementById('editPrice').value = row.dataset.price;
    document.getElementById('editBeginning').value = row.dataset.beginning;
    document.getElementById('editItemOverlay').style.display = 'block';
  }

  function hideEditItemOverlay() {
    document.getElementById('editItemOverlay').style.display = 'none';
  }

  window.toggleUserDropdown = function () {
    const dd = document.getElementById('userDropdown');
    dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
  }

  window.toggleDropdown = function (el) {
    el.classList.toggle('dropdown-open');
  }

  window.showEditItemOverlay = showEditItemOverlay;
  window.hideEditItemOverlay = hideEditItemOverlay;

  document.getElementById('editItemForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('../includes/update_inventory.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert('Item updated successfully!');
        location.reload();
      } else {
        alert('Update failed: ' + data.error);
      }
    })
    .catch(err => alert('Error: ' + err));
  });

  document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const id = this.getAttribute('data-id');
      if (!confirm('Are you sure you want to delete this item?')) return;

      fetch('../includes/delete_inventory.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + encodeURIComponent(id)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('Item deleted successfully!');
          location.reload();
        } else {
          alert('Delete failed: ' + data.error);
        }
      })
      .catch(err => alert('Error: ' + err));
    });
  });

  let selectedRow = null;

  document.querySelectorAll("#inventoryTable tbody tr").forEach(row => {
    row.addEventListener("click", () => {
      document.querySelectorAll("#inventoryTable tbody tr").forEach(r => r.classList.remove("selected"));
      row.classList.add("selected");
      selectedRow = row;

      document.getElementById("editSelected").disabled = false;
      document.getElementById("deleteSelected").disabled = false;
    });
  });

  // Edit button handler
  document.getElementById("editSelected").addEventListener("click", () => {
    if (!selectedRow) return;
    showEditItemOverlay(selectedRow.querySelector("td:last-child")); // Use dummy span reference
  });

  // Delete button handler
  document.getElementById("deleteSelected").addEventListener("click", () => {
    if (!selectedRow) return;
    const id = selectedRow.dataset.id;
    if (!confirm('Are you sure you want to delete this item?')) return;

    fetch('../includes/delete_inventory.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'id=' + encodeURIComponent(id)
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert('Item deleted successfully!');
        location.reload();
      } else {
        alert('Delete failed: ' + data.error);
      }
    })
    .catch(err => alert('Error: ' + err));
  });

  window.showAddItemOverlay = function() {
    document.getElementById('addItemOverlay').style.display = 'flex';
  }

  window.hideAddItemOverlay = function() {
    document.getElementById('addItemOverlay').style.display = 'none';
  }

  // Handle Add Item Form Submit
  const addItemForm = document.getElementById('addItemForm');
  if (addItemForm) {
    addItemForm.addEventListener('submit', function(e) {
      e.preventDefault();

      const formData = new FormData(this);

      fetch('../includes/add_inventory.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        console.log(data); // Added for debugging
        if (data.success) {
          alert('Item added successfully!');
          location.reload();
        } else {
          alert('Add failed: ' + data.error);
        }
      })
      .catch(err => alert('Error: ' + err));
    });
  }

  // Sort Table by Item Name A-Z or Z-A
  window.sortTable = function() {
    const table = document.getElementById('inventoryTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const sortOption = document.getElementById('sortOption').value;
    const colIndex = 0;

    if (!sortOption) return;

    rows.sort((a, b) => {
      const aText = a.cells[colIndex].innerText.toLowerCase();
      const bText = b.cells[colIndex].innerText.toLowerCase();
      return sortOption === 'asc' ? aText.localeCompare(bText) : bText.localeCompare(aText);
    });

    rows.forEach(row => tbody.appendChild(row));
  }

  // Live search filter by Item Name
  window.liveSearch = function() {
    const searchValue = document.getElementById('search').value.toLowerCase();
    const rows = document.querySelectorAll('#inventoryTable tbody tr');

    rows.forEach(row => {
      const itemText = row.cells[0].innerText.toLowerCase();
      row.style.display = itemText.includes(searchValue) ? '' : 'none';
    });
  }
}
</script>

<div id="editItemOverlay">
  <div class="overlay-content">
    <h3>Edit Item</h3>
    <form id="editItemForm">
      <input type="hidden" name="id" id="editId">
      <input type="text" name="item_name" id="editName" placeholder="Item Name" required>
      <input type="text" name="uom" id="editUom" placeholder="UOM" required>
      <input type="number" step="0.01" name="unit_price" id="editPrice" placeholder="Unit Price" required>
      <input type="number" step="0.01" name="beginning_inventory" id="editBeginning" placeholder="Beginning Inventory" required>
      <button type="submit">Save</button>
      <button type="button" class="cancel" onclick="hideEditItemOverlay()">Cancel</button>
    </form>
  </div>
</div>

<div id="addItemOverlay" class="overlay" style="display: none;">
  <div class="overlay-content">
    <h3>Add Inventory Item</h3>
<form id="addItemForm" method="POST">
  <input type="text" name="item_name" placeholder="Item" required>
  <input type="text" name="uom" placeholder="UOM" required>
  <input type="number" name="unit_price" placeholder="Unit Price" step="0.01" required>
  <input type="number" name="beginning_inventory" placeholder="Beginning Inventory" required>
  <button type="submit">Add Item</button>
</form>

  </div>
</div>
</body>
</html>
