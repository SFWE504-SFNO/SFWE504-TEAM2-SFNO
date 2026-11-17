<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../services/AuthService.php';

if (isset($_SESSION['token'])) {

    header(
        'Location: ../../dashboard/dashboard.php'
    );

    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !validateCsrfToken(
            $_POST['csrf_token'] ?? ''
        )
    ) {

        $error = 'Invalid CSRF Token';

    } else {

        $auth = new AuthService();

        $response = $auth->login(
            $_POST['email'],
            $_POST['password']
        );

        if (
            isset($response['success']) &&
            $response['success']
        ) {

            $_SESSION['token'] =
                $response['data']['token'];

            $_SESSION['user'] =
                $response['data']['user'];

            header(
                'Location: ../../dashboard/dashboard.php'
            );

            exit;
        }

        $error =
            $response['message']
            ?? 'Login Failed';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>SFNO Login</title>

    <link
        rel="stylesheet"
        href="../../assets/css/style.css">

</head>

<body class="login-page">

<div class="login-box">

    <h2>SFNO Login</h2>

    <?php if ($error): ?>

        <div style="
            background:#fee2e2;
            padding:10px;
            margin-bottom:15px;
            border-radius:6px;">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= generateCsrfToken() ?>">

        <div class="form-group">

            <label>Email</label>

            <input
                id="email"
                type="email"
                name="email"
                required>

        </div>

        <div class="form-group">

            <label>Password</label>

            <input
                id="password"
                type="password"
                name="password"
                required>

        </div>

        <button type="submit">

            Login

        </button>

    </form>

    <br>

    <p style="text-align:center;">

        Don't have an account?

        <a href="register.php">

            Register Here

        </a>

    </p>

</div>

</body>

</html>
