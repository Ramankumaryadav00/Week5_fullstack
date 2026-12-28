
<?php
require_once 'session_config.php';
require_once 'connect.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif (strlen($username) > 50) {
        $error = 'Username must not exceed 50 characters.';
    } else {

        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = ?'
        );

        $stmt->execute([$username]);

        if ($stmt->fetch()) {
            $error = 'Username already exists.';
        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, password) VALUES (?, ?)'
                );

                $stmt->execute([$username, $hash]);

                header('Location: login.php');
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | BicHub Nepal</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="header">
    <div class="container navbar">
        <a href="index.php" class="logo">BicHub <span>Nepal</span></a>
        <a href="index.php" class="btn">Back to Home</a>
    </div>
</header>

<main style="max-width:600px; margin:40px auto; padding:20px;">

    <div class="resource-list">

        <h2>Create Your Account</h2>

        <?php if ($error): ?>
            <p style="color:red;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form method="post" style="display:grid; gap:12px;">

            <label for="username">Username</label>

            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                placeholder="Enter Username"
                value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter Password"
                required
            >

            <button type="submit" class="btn">Register</button>

        </form>

        <p>
            Already have an account?
            <a href="login.php">Login Here</a>
        </p>

    </div>

</main>

</body>
</html>
