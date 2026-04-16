<?php
session_start();
require_once '../connection/database.php';
$db = new Database();
$db = $db->conn;

// 1. Authentication Check
if (!isset($_SESSION['user_logged_in'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$user = $_SESSION['username'];

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}
$message = "";

// Buy Product Logic
if (isset($_POST['buy_product'])) {
    $product_id = $_POST['product_id'];

    // Fetch current stock to verify
    $stmt = $db->prepare("SELECT name, stock FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if ($product && $product['stock'] > 0) {
        // Update Stock
        $new_stock = $product['stock'] - 1;
        $update_stmt = $db->prepare("UPDATE products SET stock = ? WHERE id = ?");

        if ($update_stmt->execute([$new_stock, $product_id])) {
            // STORE MESSAGE IN SESSION BEFORE REDIRECTING
            $_SESSION['purchase_msg'] = "Successfully purchased " . htmlspecialchars($product['name']) . "!";
            
            // REDIRECT TO THE SAME PAGE TO CLEAR POST DATA
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    } else {
        $_SESSION['purchase_error'] = "Sorry, this item is out of stock.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Check if there are messages to display from a previous redirect
if (isset($_SESSION['purchase_msg'])) {
    $message = "<div class='alert success'>" . $_SESSION['purchase_msg'] . "</div>";
    unset($_SESSION['purchase_msg']); // Clear it so it doesn't show again on next refresh
}

if (isset($_SESSION['purchase_error'])) {
    $message = "<div class='alert error'>" . $_SESSION['purchase_error'] . "</div>";
    unset($_SESSION['purchase_error']);
}
// 4. Fetch Products (with optional search)
$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $db->prepare("SELECT * FROM products WHERE name LIKE ?");
    $stmt->execute(["%$search%"]);
} else {
    $stmt = $db->query("SELECT * FROM products");
}
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IM ComParts | User Dashboard</title>
    <style>
        :root {
            --primary: #2c3e50;
            --accent: #3498db;
            --success: #27ae60;
            --danger: #e74c3c;
            --light: #ecf0f1;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f7f6;
            margin: 0;
        }

        /* Header & Nav */
        header {
            background: var(--primary);
            color: white;
            padding: .5rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .logout-btn {
            background: var(--danger);
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 4px;
            font-size: 0.9rem;
        }

        /* Search Bar */
        .search-container {
            padding: 2rem 5%;
            text-align: center;
        }

        .search-container input {
            padding: 10px;
            width: 300px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .search-container button {
            padding: 10px 20px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        /* Grid Layout */
        .container {
            padding: 0 5% 5% 5%;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        /* Product Cards */
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
            border-top: 4px solid var(--accent);
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h3 {
            margin-top: 0;
            color: var(--primary);
        }

        .price {
            font-size: 1.25rem;
            font-weight: bold;
            color: #333;
        }

        .stock-info {
            font-size: 0.85rem;
            margin: 10px 0;
        }

        /* Status Colors */
        .status-in {
            color: var(--success);
            font-weight: bold;
        }

        .status-low {
            color: orange;
            font-weight: bold;
        }

        .status-out {
            color: var(--danger);
            font-weight: bold;
        }

        .buy-btn {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }

        .buy-btn:enabled {
            background: var(--accent);
            color: white;
        }

        .buy-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .buy-btn:hover:enabled {
            background: #2980b9;
        }

        /* Alerts */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>
    
    <header>
        <h2>HardwarePro Shop</h2>
        <div>
            <span>Welcome, <strong><?php echo $user ?></strong></span> |
            <!-- <a href="login.php" class="logout-btn">Logout</a> -->
            <button class="logout-btn" onclick="window.location.href='logout.php'">Logout</button>
            
        </div>
    </header>

    <div class="search-container">
        <form method="GET">
            <input type="text" name="search" placeholder="Search components..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">Search</button>
        </form>
    </div>

    <div class="container">
        <?= $message ?>

        <div class="product-grid">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $row): ?>
                    <?php
                    // Determine Status Logic
                    $status_class = 'status-in';
                    $status_text = 'In Stock';
                    if ($row['stock'] <= 0) {
                        $status_class = 'status-out';
                        $status_text = 'Out of Stock';
                    } elseif ($row['stock'] <= 5) {
                        $status_class = 'status-low';
                        $status_text = 'Low Stock';
                    }
                    ?>
                    <div class="card">
                        <h3><?= htmlspecialchars($row['name']) ?></h3>
                        <p class="price">₱<?= number_format($row['price'], 2) ?></p>
                        <p class="stock-info">
                            Availability: <span class="<?= $status_class ?>"><?= $status_text ?></span><br>
                            Remaining: <?= $row['stock'] ?> units
                        </p>

                        <form method="POST">
                            <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                            <button type="submit" name="buy_product" class="buy-btn"
                                <?= ($row['stock'] <= 0) ? 'disabled' : '' ?>>
                                <?= ($row['stock'] <= 0) ? 'Unavailable' : 'Buy Now' ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No products found matching your search.</p>
            <?php endif; ?>
        </div>
    </div>

</body>

</html>