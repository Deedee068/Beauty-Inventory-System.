
<?php
session_start();

// Protect the dashboard
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/db_connect.php';

try {
    // Total number of products
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $total_products = $stmt->fetchColumn();

    // Total stock quantity
    $stmt = $pdo->query("SELECT COALESCE(SUM(quantity), 0) FROM products");
    $total_stock = $stmt->fetchColumn();

    // Products running low on stock
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM products WHERE quantity <= 5"
    );
    $low_stock = $stmt->fetchColumn();

    // Total inventory value
    $stmt = $pdo->query(
        "SELECT COALESCE(SUM(quantity * price), 0) FROM products"
    );
    $inventory_value = $stmt->fetchColumn();

    // Latest five products
    $stmt = $pdo->query(
        "SELECT id, product_name, brand, category, quantity, price
         FROM products
         ORDER BY id DESC
         LIMIT 5"
    );

    $recent_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Unable to load dashboard information. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Beauty Inventory</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #fff0f5;
            color: #444;
        }

        header {
            background: #d63384;
            color: white;
            padding: 20px 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            margin: 0;
        }

        header a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            max-width: 1100px;
            margin: 35px auto;
            padding: 20px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h2 {
            color: #d63384;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .card h3 {
            color: #888;
            font-size: 15px;
        }

        .card p {
            font-size: 28px;
            font-weight: bold;
            color: #d63384;
        }

        .section {
            background: white;
            margin-top: 30px;
            padding: 25px;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #ffe4ef;
            color: #b8256c;
        }

        .low {
            color: #d63384;
            font-weight: bold;
        }

        .actions {
            margin-top: 25px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .actions a {
            background: #d63384;
            color: white;
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
        }

        .actions a:hover {
            background: #b8256c;
        }

        @media (max-width: 600px) {
            .container {
                padding: 12px;
            }

            header {
                padding: 18px;
            }

            .section {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Beauty Inventory</h1>
    <a href="logout.php">Logout</a>
</header>

<div class="container">

    <div class="welcome">
        <h2>
            Welcome,
            <?= htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8') ?>!
        </h2>
        <p>Here's an overview of your beauty inventory.</p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Products</h3>
            <p><?= (int)$total_products ?></p>
        </div>

        <div class="card">
            <h3>Total Stock Units</h3>
            <p><?= (int)$total_stock ?></p>
        </div>

        <div class="card">
            <h3>Low Stock Products</h3>
            <p><?= (int)$low_stock ?></p>
        </div>

        <div class="card">
            <h3>Inventory Value</h3>
            <p>£<?= number_format((float)$inventory_value, 2) ?></p>
        </div>

    </div>

    <div class="section">

        <h2>Recently Added Products</h2>

        <table>

            <thead>
                <tr>
                    <th>Product</th>
                    <th>Brand</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Price</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($recent_products)): ?>

                    <tr>
                        <td colspan="5">No products have been added yet.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($recent_products as $product): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($product['brand'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td class="<?= $product['quantity'] <= 5 ? 'low' : '' ?>">
                                <?= (int)$product['quantity'] ?>
                            </td>

                            <td>
                                £<?= number_format((float)$product['price'], 2) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="actions">
        <a href="products.php">View Products</a>
        <a href="add_product.php">Add New Product</a>
    </div>

</div>

</body>
</html>
