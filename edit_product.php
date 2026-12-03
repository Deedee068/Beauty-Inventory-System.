
<?php
session_start();

// Protect the page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/db_connect.php';

$errors = [];

// Get product ID from URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid product ID.");
}

// Retrieve existing product
try {
    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        die("Product not found.");
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Unable to retrieve product.");
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process update form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_name = trim($_POST['product_name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Check CSRF token
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $errors[] = "Invalid form submission.";
    }

    // Validate product name
    if ($product_name === '' || strlen($product_name) > 150) {
        $errors[] = "Enter a valid product name.";
    }

    // Validate brand
    if ($brand === '' || strlen($brand) > 100) {
        $errors[] = "Enter a valid brand.";
    }

    // Validate category
    if ($category === '' || strlen($category) > 100) {
        $errors[] = "Enter a valid category.";
    }

    // Validate price
    if (
        !is_numeric($price) ||
        !is_finite((float)$price) ||
        (float)$price < 0
    ) {
        $errors[] = "Enter a valid price.";
    }

    // Validate quantity
    if (
        filter_var($quantity, FILTER_VALIDATE_INT) === false ||
        (int)$quantity < 0
    ) {
        $errors[] = "Enter a valid quantity.";
    }

    // Validate description
    if (strlen($description) > 2000) {
        $errors[] = "Description is too long.";
    }

    // Update product
    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                "UPDATE products
                 SET product_name = ?,
                     brand = ?,
                     category = ?,
                     price = ?,
                     quantity = ?,
                     description = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $product_name,
                $brand,
                $category,
                $price,
                $quantity,
                $description,
                $id
            ]);

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header("Location: products.php?updated=1");
            exit();

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] = "Product could not be updated.";

        }
    }

    // Keep submitted values if validation fails
    $product['product_name'] = $product_name;
    $product['brand'] = $brand;
    $product['category'] = $category;
    $product['price'] = $price;
    $product['quantity'] = $quantity;
    $product['description'] = $description;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Product | Beauty Inventory</title>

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
            text-align: center;
            color: #d63384;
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

        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #d63384;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Edit Beauty Product</h1>

    <?php foreach ($errors as $error): ?>

        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endforeach; ?>

    <form method="POST">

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
            value="<?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label>Brand</label>

        <input
            type="text"
            name="brand"
            maxlength="100"
            value="<?= htmlspecialchars($product['brand'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label>Category</label>

        <select name="category" required>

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
                    <?= $product['category'] === $cat ? 'selected' : '' ?>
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
            value="<?= htmlspecialchars((string)$product['price'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label>Stock Quantity</label>

        <input
            type="number"
            name="quantity"
            min="0"
            step="1"
            value="<?= htmlspecialchars((string)$product['quantity'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label>Description</label>

        <textarea name="description" maxlength="2000"><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

        <button type="submit">Save Changes</button>

    </form>

    <a href="products.php">Back to Products</a>

</div>

</body>
</html>
