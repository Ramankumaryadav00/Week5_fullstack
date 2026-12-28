
<?php
require_once 'auth_check.php';
require_once __DIR__ . '/connect.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id || $id < 1) {
    exit('Invalid course ID.');
}

$stmt = $pdo->prepare(
    "SELECT CourseName FROM Courses WHERE CourseID = ?"
);

$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM Courses WHERE CourseID = ?"
        );

        $stmt->execute([$id]);

        header('Location: index.php#subjects');
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $error = 'Course could not be deleted. Please try again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Delete Course | BicHub Nepal</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header class="header">

    <div class="container navbar">

        <a href="index.php" class="logo">
            BicHub <span>Nepal</span>
        </a>

        <a href="logout.php" class="btn">
            Logout
        </a>

    </div>

</header>

<section class="section-padding">

    <div class="container">

        <div class="edit-panel">

            <h2>Delete Course</h2>

            <p>
                Are you sure you want to delete this course?
            </p>

            <h3>
                <?= htmlspecialchars(
                    $course['CourseName'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h3>

            <?php if ($error): ?>

                <p style="color:red;">
                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

            <?php endif; ?>

            <form method="post" class="edit-form">

                <input type="hidden"
                       name="id"
                       value="<?= (int) $id ?>">

                <button type="submit"
                        class="btn"
                        style="background:#c0392b; color:white;">

                    Yes, Delete Course

                </button>

                <a href="index.php#subjects">
                    Cancel
                </a>

            </form>

        </div>

    </div>

</section>

</body>
</html>
