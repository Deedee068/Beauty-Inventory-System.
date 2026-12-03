


<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/db_connect.php';

// Load all products when the page first opens
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Beauty Inventory</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fce4ec;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: #fff8fb;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(180, 80, 120, 0.15);
        }

        h1 {
            color: #c2185b;
            text-align: center;
        }

        h2 {
            color: #ad1457;
        }

        .top-links {
            margin-bottom: 20px;
        }

        .top-links a {
            display: inline-block;
            background: #d81b60;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 6px;
            margin-right: 8px;
        }

        .search-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 15px 0 25px;
        }

        .search-form input {
            padding: 11px;
            border: 1px solid #e8a3bd;
            border-radius: 6px;
            flex: 1;
            min-width: 160px;
            box-sizing: border-box;
        }

        .search-form button {
            background: #d81b60;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 6px;
            cursor: pointer;
        }

        .search-form a {
            background: #f8bbd0;
            color: #880e4f;
            padding: 11px 15px;
            border-radius: 6px;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #f3b6cc;
            text-align: left;
        }

        th {
            background: #ec407a;
            color: white;
        }

        tr:nth-child(even) {
            background: #fce4ec;
        }

        tr:hover {
            background: #f8bbd0;
        }

        .edit-link {
            background: #ad1457;
            color: white;
            padding: 7px 10px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin-bottom: 4px;
        }

        .delete-button {
            background: #e53935;
            color: white;
            padding: 7px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .message {
            background: #f8bbd0;
            color: #880e4f;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .low-stock {
            color: #d50000;
            font-weight: bold;
        }

        .empty-message {
            padding: 20px;
            text-align: center;
            color: #ad1457;
        }

        .result-count {
            color: #880e4f;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Beauty Inventory</h1>

    <div class="top-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="add_product.php">Add New Product</a>
    </div>

    <?php if (isset($_GET['updated'])): ?>
        <div class="message">Product updated successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="message">Product deleted successfully!</div>
    <?php endif; ?>

    <h2>Search Products</h2>

    <form id="searchForm" class="search-form">

        <input type="text"
               id="product_name"
               placeholder="Search by product name">

        <input type="text"
               id="brand"
               placeholder="Search by brand">

        <input type="text"
               id="category"
               placeholder="Search by category">

        <button type="submit">Search</button>

        <a href="products.php" id="clearSearch">Clear Search</a>

    </form>

    <h2>Product List</h2>

    <p class="result-count">
        Number of products found:
        <span id="resultCount"><?= count($products) ?></span>
    </p>

    <div style="overflow-x:auto;">
        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Brand</th>
                    <th>Category</th>
                    <th>Price (£)</th>
                    <th>Quantity</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody id="productTable">

            <?php foreach ($products as $product): ?>

                <tr>
                    <td><?= (int)$product['id'] ?></td>

                    <td><?= htmlspecialchars($product['product_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

                    <td><?= htmlspecialchars($product['brand'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

                    <td><?= htmlspecialchars($product['category'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

                    <td><?= number_format((float)$product['price'], 2) ?></td>

                    <td class="<?= (int)$product['quantity'] <= 5 ? 'low-stock' : '' ?>">
                        <?= (int)$product['quantity'] ?>
                    </td>

                    <td><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

                    <td>
                        <a class="edit-link"
                           href="edit_product.php?id=<?= (int)$product['id'] ?>">
                            Edit
                        </a>

                        <form action="delete_product.php"
                              method="POST"
                              style="display:inline;"
                              onsubmit="return confirm('Are you sure you want to delete this product?');">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int)$product['id'] ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                            <button type="submit" class="delete-button">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>
    </div>

    <div id="emptyMessage" class="empty-message" style="display:none;">
        No products found. Try another search.
    </div>

</div>

<script>
// AJAX product search
const searchForm = document.getElementById('searchForm');
const productTable = document.getElementById('productTable');
const resultCount = document.getElementById('resultCount');
const emptyMessage = document.getElementById('emptyMessage');

async function searchProducts() {

    const name = document.getElementById('product_name').value;
    const brand = document.getElementById('brand').value;
    const category = document.getElementById('category').value;

    const params = new URLSearchParams({
        product_name: name,
        brand: brand,
        category: category
    });

    try {
        const response = await fetch('search_products.php?' + params.toString());

        if (!response.ok) {
            throw new Error('Search request failed.');
        }

        const products = await response.json();

        productTable.replaceChildren();

        resultCount.textContent = products.length;

        if (products.length === 0) {
            emptyMessage.style.display = 'block';
            return;
        }

        emptyMessage.style.display = 'none';

        products.forEach(product => {

            const row = document.createElement('tr');

            const values = [
                product.id,
                product.product_name,
                product.brand,
                product.category,
                Number(product.price).toFixed(2),
                product.quantity,
                product.description || ''
            ];

            values.forEach((value, index) => {
                const cell = document.createElement('td');
                cell.textContent = value ?? '';

                if (index === 5 && Number(product.quantity) <= 5) {
                    cell.classList.add('low-stock');
                }

                row.appendChild(cell);
            });

            const actions = document.createElement('td');

            const editLink = document.createElement('a');
            editLink.className = 'edit-link';
            editLink.textContent = 'Edit';
            editLink.href = 'edit_product.php?id=' +
                encodeURIComponent(product.id);

            actions.appendChild(editLink);

            const deleteForm = document.createElement('form');
            deleteForm.action = 'delete_product.php';
            deleteForm.method = 'POST';
            deleteForm.style.display = 'inline';
            deleteForm.onsubmit = function() {
                return confirm('Are you sure you want to delete this product?');
            };

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = product.id;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = <?= json_encode($_SESSION['csrf_token']) ?>;

            const deleteButton = document.createElement('button');
            deleteButton.type = 'submit';
            deleteButton.className = 'delete-button';
            deleteButton.textContent = 'Delete';

            deleteForm.appendChild(idInput);
            deleteForm.appendChild(csrfInput);
            deleteForm.appendChild(deleteButton);

            actions.appendChild(deleteForm);
            row.appendChild(actions);

            productTable.appendChild(row);
        });

    } catch (error) {
        emptyMessage.textContent =
            'Unable to load products. Please try again.';
        emptyMessage.style.display = 'block';
        console.error(error);
    }
}


// Live AJAX search as the user types
let searchTimer;

document.getElementById('product_name').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(searchProducts, 300);
});

document.getElementById('brand').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(searchProducts, 300);
});

document.getElementById('category').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(searchProducts, 300);
});

searchForm.addEventListener('submit', function(event) {
    event.preventDefault();
    searchProducts();
});


document.getElementById('clearSearch').addEventListener('click', function(event) {
    event.preventDefault();

    document.getElementById('product_name').value = '';
    document.getElementById('brand').value = '';
    document.getElementById('category').value = '';

    searchProducts();
});
</script>

</body>
</html>
