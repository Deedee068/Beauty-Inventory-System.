
<?php
session_start();

// Protect the page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/db_connect.php';

$errors = [];
$success = '';

$product_name = '';
$brand = '';
$category = '';
$price = '';
$quantity = '';
$description = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect and filter input
    $product_name = trim($_POST['product_name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Validate CSRF token
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $errors[] = "Invalid form submission. Please try again.";
    }

    // Validate product name
    if ($product_name === '' || strlen($product_name) > 150) {
        $errors[] = "Please enter a valid product name.";
    }

    // Validate brand
    if ($brand === '' || strlen($brand) > 100) {
        $errors[] = "Please enter a valid brand.";
    }

    // Validate category
    if ($category === '' || strlen($category) > 100) {
        $errors[] = "Please select a valid category.";
    }

    // Validate price
    if (!is_numeric($price) || $price < 0) {
        $errors[] = "Please enter a valid price.";
    }

    // Validate quantity
    if (
        filter_var($quantity, FILTER_VALIDATE_INT) === false
        || $quantity < 0
    ) {
        $errors[] = "Please enter a valid stock quantity.";
    }

    // Validate description
    if (strlen($description) > 2000) {
        $errors[] = "Description must not exceed 2000 characters.";
    }

    // Insert product into database
    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO products
                (product_name, brand, category, price, quantity, description)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $product_name,
                $brand,
                $category,
                $price,
                $quantity,
                $description
            ]);

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header("Location: dashboard.php?added=1");
            exit();

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] = "Product could not be added. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Product | Beauty Inventory</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #fff0f5;
            margin: 0;
            padding: 40px 15px;
            color: #444;
        }

        .container {
            background: white;
            max-width: 550px;
            margin: auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h1 {
            color: #d63384;
            text-align: center;
        }

        p {
            text-align: center;
            color: #666;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            box-sizing: border-box;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            background: #d63384;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #b8256c;
        }

        .error {
            background: #ffe0e0;
            color: #a00000;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #d63384;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Beauty Inventory</h1>

    <p>Add a new beauty product</p>

    <?php foreach ($errors as $error): ?>

        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endforeach; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label>Product Name</label>

        <input
            type="text"
            name="product_name"
            maxlength="150"
            value="<?= htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="e.g. Vitamin C Face Serum"
            required
        >

        <label>Brand</label>

        <input
            type="text"
            name="brand"
            maxlength="100"
            value="<?= htmlspecialchars($brand, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="e.g. The Ordinary"
            required
        >

        <label>Category</label>

        <select name="category" required>

            <option value="">Select category</option>

            <?php
            $categories = [
                'Skincare',
                'Makeup',
                'Haircare',
                'Bodycare',
                'Fragrance',
                'Nailcare',
                'Other'
            ];

            foreach ($categories as $cat):
            ?>

                <option
                    value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $category === $cat ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Price (£)</label>

        <input
            type="number"
            name="price"
            min="0"
            step="0.01"
            value="<?= htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="e.g. 12.99"
            required
        >

        <label>Stock Quantity</label>

        <input
            type="number"
            name="quantity"
            min="0"
            step="1"
            value="<?= htmlspecialchars($quantity, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="e.g. 25"
            required
        >

        <label>Description</label>

        <textarea
            name="description"
            maxlength="2000"
            placeholder="Enter product description..."
        ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>

        <button type="submit">Add Product</button>

    </form>

    <a class="back" href="dashboard.php">
        Back to Dashboard
    </a>

</div>

</body>
</html>
