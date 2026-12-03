
<?php
session_start();

require_once __DIR__ . '/db_connect.php';

$errors = [];
$email = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Generate CAPTCHA question
if (
    !isset($_SESSION['captcha_answer']) ||
    !isset($_SESSION['captcha_question'])
) {
    $num1 = random_int(1, 9);
    $num2 = random_int(1, 9);

    $_SESSION['captcha_answer'] = $num1 + $num2;
    $_SESSION['captcha_question'] = "$num1 + $num2";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha = $_POST['captcha'] ?? '';

    // Check CSRF token
    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        $errors[] = "Invalid form submission. Please try again.";
    }

    // Validate CAPTCHA
    if (
        !isset($_SESSION['captcha_answer']) ||
        !is_scalar($captcha) ||
        !preg_match('/^\d+$/', (string)$captcha) ||
        (int)$captcha !== (int)$_SESSION['captcha_answer']
    ) {
        $errors[] = "Incorrect CAPTCHA answer. Please try again.";

        // Generate a new CAPTCHA after an incorrect answer
        $num1 = random_int(1, 9);
        $num2 = random_int(1, 9);

        $_SESSION['captcha_answer'] = $num1 + $num2;
        $_SESSION['captcha_question'] = "$num1 + $num2";

    } else {
        // CAPTCHA passed; prevent reuse
        unset($_SESSION['captcha_answer']);
        unset($_SESSION['captcha_question']);
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if ($password === '') {
        $errors[] = "Please enter your password.";
    }

    if (empty($errors)) {

        try {

            // Find registered user
            $stmt = $pdo->prepare(
                "SELECT id, full_name, email, password
                 FROM users
                 WHERE email = ?"
            );

            $stmt->execute([$email]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify password
            if ($user && password_verify(
                $password,
                $user['password']
            )) {

                // Prevent session fixation
                session_regenerate_id(true);

                // Store user details in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];

                // Generate a fresh CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Redirect to dashboard
                header("Location: dashboard.php");
                exit();

            } else {

                $errors[] = "Incorrect email address or password.";

                // Generate a new CAPTCHA after failed login
                $num1 = random_int(1, 9);
                $num2 = random_int(1, 9);

                $_SESSION['captcha_answer'] = $num1 + $num2;
                $_SESSION['captcha_question'] = "$num1 + $num2";
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] = "Login could not be completed. Please try again.";

            // Generate a new CAPTCHA
            $num1 = random_int(1, 9);
            $num2 = random_int(1, 9);

            $_SESSION['captcha_answer'] = $num1 + $num2;
            $_SESSION['captcha_question'] = "$num1 + $num2";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Beauty Inventory</title>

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

        .captcha-box {
            background: #fff0f5;
            border: 1px solid #f3b6cc;
            padding: 15px;
            margin-top: 20px;
            border-radius: 6px;
        }

        .captcha-question {
            color: #d63384;
            font-size: 18px;
            font-weight: bold;
            text-align: left;
            margin: 5px 0;
        }

        a {
            color: #d63384;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Beauty Inventory</h1>

    <p>Welcome back! Please log in.</p>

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

        <label for="email">Email Address</label>

        <input
            type="email"
            id="email"
            name="email"
            maxlength="150"
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            required
        >

        <!-- CAPTCHA SECTION -->
        <div class="captcha-box">

            <label for="captcha">Security Check</label>

            <p class="captcha-question">
                What is <?= htmlspecialchars($_SESSION['captcha_question'], ENT_QUOTES, 'UTF-8') ?>?
            </p>

            <input
                type="number"
                id="captcha"
                name="captcha"
                placeholder="Enter your answer"
                required
            >

        </div>

        <button type="submit">Login</button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register here</a>
    </p>

</div>

</body>
</html>

