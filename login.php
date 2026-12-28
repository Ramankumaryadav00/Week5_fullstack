
<?php
require_once 'session_config.php';
require_once 'connect.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        'SELECT * FROM users WHERE username = ?'
    );

    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        header('Location: index.php');
        exit;

    } else {
        $error = 'Incorrect username or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | BicHub Nepal</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="header">
    <div class="container navbar">

        <a href="index.php" class="logo">
            BicHub <span>Nepal</span>
        </a>

        <a href="index.php" class="btn">Back to Home</a>

    </div>
</header>

<main style="max-width:600px; margin:40px auto; padding:20px;">

    <div class="resource-list">

        <h2>Login to Your Account</h2>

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

            <button type="submit" class="btn">
                Login
            </button>

        </form>

        <p>
            Don't have an account?
            <a href="register.php">Register Here</a>
        </p>

    </div>

</main>

</body>
</html>
