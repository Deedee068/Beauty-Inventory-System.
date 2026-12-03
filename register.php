<?php
session_start();

require_once __DIR__ . '/db_connect.php';

$errors = [];
$success = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Check CSRF token
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $errors[] = "Invalid form submission. Please try again.";
    }

    // Validate full name
    if ($full_name === '' || strlen($full_name) > 150) {
        $errors[] = "Please enter a valid full name.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (strlen($password) < 12) {
        $errors[] = "Password must contain at least 12 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {

        try {

            // Check whether email already exists
            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ?"
            );

            $check->execute([$email]);

            if ($check->fetch()) {

                $errors[] = "This email address is already registered.";

            } else {

                // Hash password securely
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Save user into database
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $hashed_password
                ]);

                $success = "Registration successful! You can now log in.";

                $full_name = '';
                $email = '';

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] = "Registration could not be completed. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | Beauty Inventory</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fff0f5;
            margin: 0;
            padding: 40px 15px;
        }

        .container {
            background: white;
            max-width: 420px;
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

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            box-sizing: border-box;
            border: 1px solid #ddd;
            border-radius: 6px;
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

        .success {
            background: #e0f5e5;
            color: #176b32;
            padding: 10px;
            border-radius: 5px;
        }

        a {
            color: #d63384;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Beauty Inventory</h1>

    <p>Create your account</p>

    <?php foreach ($errors as $error): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <label>Full Name</label>
        <input type="text"
               name="full_name"
               maxlength="150"
               value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>"
               required>

        <label>Email Address</label>
        <input type="email"
               name="email"
               maxlength="150"
               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
               required>

        <label>Password</label>
        <input type="password"
               name="password"
               minlength="12"
               required>

        <label>Confirm Password</label>
        <input type="password"
               name="confirm_password"
               minlength="12"
               required>

        <button type="submit">Create Account</button>

    </form>

    <p>Already have an account?
        <a href="login.php">Login here</a>
    </p>

</div>

</body>
</html>
