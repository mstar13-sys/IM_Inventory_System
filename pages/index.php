<?php
session_start();
require_once '../connection/database.php';

$db = new Database();

// user Check
if (isset($_SESSION['user_logged_in']) || !isset($_SESSION['admin_logged_in'])) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

//HLogout
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

//earch State
if (isset($_POST['page'])) {
    $_SESSION['current_page'] = $_POST['page'];
}
$page = $_SESSION['current_page'] ?? 'dashboard';
$query = $_POST['query'] ?? '';

// Stock Status
function getStockBadge($stock) {
    if ($stock <= 0) return '<span class="badge outstock">Out of Stock</span>';
    if ($stock <= 5) return '<span class="badge lowstock">Low Stock</span>';
    return '<span class="badge instock">In Stock</span>';
}

// Password Change Logic subject to change if included ba jud
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $username = $_SESSION['username'] ?? '';

    $stmt = $db->conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && $current == $user['password']) {
        $upd = $db->conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $upd->execute([$new, $username]);
        $password_message = 'Password updated successfully!';
    } else {
        $password_error = 'Current password is incorrect';
    }
}

// Data Fetching (Products Only)
$searchParam = "%$query%";
$prodStmt = $db->conn->prepare("SELECT * FROM products WHERE name LIKE ? OR id LIKE ?");
$prodStmt->execute([$searchParam, $searchParam]);
$products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>IM ComParts | Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            display: flex;
            min-height: 100vh;
        }
        .add-product {
            margin-top: 20px;
            margin-left: 40%;
        }
        form .add {
            background: var(--accent);
            color: white;
            border: none;
            padding: .5rem 1rem;
            cursor: pointer;
            background-color: #2ecc71;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>IM ComParts Admin</h2>
        <nav>
            <form method="POST">
                <button type="submit" name="page" value="dashboard" class="menu-btn <?= ($page == 'dashboard') ? 'active' : '' ?>">Dashboard</button>
                <button type="submit" name="page" value="inventory" class="menu-btn <?= ($page == 'inventory') ? 'active' : '' ?>">Product Stock</button>
                <button type="submit" name="page" value="suppliers" class="menu-btn <?= ($page == 'suppliers') ? 'active' : '' ?>">Suppliers</button>
                <button type="submit" name="page" value="password" class="menu-btn <?= ($page == 'password') ? 'active' : '' ?>">Account Settings</button>
                <button type="submit" name="logout" class="logout-btn">Logout</button>
            </form>
        </nav>
    </div>

    <div class="main-content">
        <header>
            <h1>
                <?php
                    if ($page == 'dashboard') echo 'Sales Analysis';
                    elseif ($page == 'inventory') echo 'Product Inventory';
                    elseif ($page == 'suppliers') echo 'Suppliers';
                    elseif ($page == 'password') echo 'Account Settings';
                ?>
            </h1>
            <div class="user-profile">Admin: <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Root_User') ?></strong></div>
        </header>

        <div class="container">
            <?php if ($page == 'dashboard'): ?>
                <div class="stats-grid">
                    <div class="card"><h3>Daily Sales</h3><p>₱0.00</p></div>
                    <div class="card" style="border-left-color:#2ecc71;"><h3>Weekly Sales</h3><p>₱0.00</p></div>
                    <div class="card" style="border-left-color:#f1c40f;"><h3>Monthly Sales</h3><p>₱0.00</p></div>
                </div>

                <div class="section-header">
                    <h2>Recent Products</h2>
                    <form method="POST">
                        <input type="hidden" name="page" value="dashboard">
                        <input type="text" name="query" class="search-box" placeholder="Search..." value="<?= htmlspecialchars($query) ?>">
                    </form>
                </div>

                <table>
                    <thead>
                        <tr><th>ID</th><th>Product Name</th><th>Stock</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if (count($products) > 0): ?>
                            <?php foreach (array_slice($products, 0, 5) as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['id']) ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= $row['stock'] ?></td>
                                <td><?= getStockBadge($row['stock']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4">No products found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <div class="container">
                <canvas id="myChart" width="400" height="200"></canvas>

                    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                    <script>
                        async function loadChart() {
                            const response = await fetch('get_stock.php');
                            const result = await response.json();
                            const ctx = document.getElementById('myChart');

                            new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: result.labels,
                                    datasets: [{
                                        label: '# of Stock',
                                        data: result.data,
                                        borderWidth: 2,
                                        backgroundColor: 'rgba(75, 192, 192, 0.5)'
                                    }]
                                },
                                options: {
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            ticks: {
                                                stepSize: 1,
                                                precision: 0
                                            }
                                        }
                                    }
                                }
                            });
                        }

                        loadChart();
                    </script>
            </div>

            <?php elseif ($page == 'inventory'): ?>
                <div class="section-header">
                    <h2>Full Inventory</h2>
                    <form method="POST">
                        <input type="hidden" name="page" value="inventory">
                        <input type="text" name="query" class="search-box" placeholder="Search inventory..." value="<?= htmlspecialchars($query) ?>">
                    </form>
                </div>
                <table>
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id']) ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td>₱<?= number_format($row['price'], 2) ?></td>
                            <td><?= $row['stock'] ?></td>
                            <td><?= getStockBadge($row['stock']) ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                    <button type="submit" name="edit_product" class="btn">Edit</button>
                                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                    <button type="submit" name="delete_product" class="btn delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <div class="add-product">
                <form action="POST">
                <button type="submit" name="add_product" class="add">Add New Product</button>
            </form>
            </div>

            <?php elseif ($page == 'suppliers'): ?>
                <div class="section-header"><h2>Suppliers</h2></div>
                <table>
                    <thead>
                        <tr><th>Supplier ID</th><th>Supplier Name</th><th>Contact</th><th>Products Supplied</th></tr>
                    </thead>
                    <tbody>
                        <!-- <tr><td>SUP-001</td><td>Intel Direct</td><td>contact@intel.ph</td><td>CPUs</td></tr>
                        <tr><td>SUP-002</td><td>TechSource PH</td><td>info@techsource.ph</td><td>GPUs</td></tr>
                        <tr><td>SUP-003</td><td>Memory World</td><td>support@memoryworld.ph</td><td>RAM</td></tr> -->
                    </tbody>
                </table>

            <?php elseif ($page == 'password'): ?>
                <div class="form-section">
                    <h3>Update Admin Password</h3>
                    <?php if (isset($password_message)) echo "<p style='color:green'>$password_message</p>"; ?>
                    <?php if (isset($password_error)) echo "<p style='color:red'>$password_error</p>"; ?>
                    <form method="POST">
                        <input type="hidden" name="page" value="password">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn">Update Password</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>