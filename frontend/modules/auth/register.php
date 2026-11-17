<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../services/authservice.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !validateCsrfToken(
            $_POST['csrf_token'] ?? ''
        )
    ) {

        $error = 'Invalid CSRF Token';

    } else {

        $auth = new AuthService();

    $response = $auth->register([
    'first_name' => trim($_POST['first_name']),
    'last_name'  => trim($_POST['last_name']),
    'email'      => trim($_POST['email']),
    'password'   => $_POST['password'],
    'role_id'    => (int) $_POST['role_id']
]);

echo '<pre>';
var_dump($response);
echo '</pre>';
exit;
        if (
            isset($response['success']) &&
            $response['success']
        ) {

            $success =
                'Registration successful. Please login.';

        } else {

            $error =
                $response['message']
                ?? 'Registration failed.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<title>SFNO Register</title>

<link rel="stylesheet"
href="../../assets/css/style.css">

</head>

<body class="login-page">

<div class="login-box">

<h2>
SFNO Register
</h2>

<?php if($error): ?>

<div
style="
background:#fee2e2;
padding:10px;
border-radius:6px;
margin-bottom:15px;">

<?= htmlspecialchars($error) ?>

</div>

<?php endif; ?>

<?php if($success): ?>

<div
style="
background:#dcfce7;
padding:10px;
border-radius:6px;
margin-bottom:15px;">

<?= htmlspecialchars($success) ?>

</div>

<?php endif; ?>

<form method="POST">

<input
type="hidden"
name="csrf_token"
value="<?= generateCsrfToken() ?>">

<div class="form-group">

<label>First Name</label>

<input type="text"name="first_name"
required>

</div>

<div class="form-group">

<label>Last Name</label>

<input accept=""type="text"name="last_name"required>

</div>

<div class="form-group">

<label>Email</label>

<input type="email"name="email"required>

</div>

<div class="form-group">

<label>Password</label>

<input accept=""type="password"name="password"required>

</div>

<div class="form-group">

<label>Role</label>

<select name="role_id" required>

<option value="1">AG Network Operator</option>

<option value="2">Field Technician</option>

<option value="3">Ag Researcher</option>

</select>

</div>

<button type="submit">

Register

</button>

</form>

<br>

<p>Already have an account? <a href="login.php">Login Here</a></p>

</div>

</body>

</html>
