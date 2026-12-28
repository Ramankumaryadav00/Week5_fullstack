
<?php
require_once 'auth_check.php';
require_once __DIR__ . '/connect.php';

$errors = [];

$name = '';
$level = '';
$description = '';
$length = '';

$levels = ['Beginner', 'Intermediate', 'Advanced'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $level = $_POST['level'] ?? '';
    $description = trim($_POST['description'] ?? '');

    $length = filter_var(
        $_POST['length'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($name === '') {
        $errors[] = 'Course name is required.';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    if (!in_array($level, $levels, true)) {
        $errors[] = 'Please select a valid level.';
    }

    if ($length === false || $length < 1) {
        $errors[] = 'Length must be at least 1 week.';
    }

    $imageName = null;
    $imagePath = null;
    $file = $_FILES['image'] ?? null;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $mime = '';

    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {

        $errors[] = 'Please select an image.';

    } elseif ($file['error'] !== UPLOAD_ERR_OK) {

        $errors[] = 'Image upload failed.';

    } elseif ($file['size'] > 2 * 1024 * 1024) {

        $errors[] = 'Image must be 2 MB or smaller.';

    } else {

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset($allowed[$mime])) {
            $errors[] = 'Only JPG, PNG and WEBP are allowed.';
        }
    }

    if (!$errors) {

        $uploadDir = __DIR__ . '/uploads/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $imageName = bin2hex(random_bytes(16))
                     . '.' . $allowed[$mime];

        $imagePath = $uploadDir . $imageName;

        if (!move_uploaded_file(
            $file['tmp_name'],
            $imagePath
        )) {
            $errors[] = 'Image could not be saved.';
            $imagePath = null;
        }
    }

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO Courses
                (CourseName, Level, Description, Length, CourseImage)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $level,
                $description,
                $length,
                $imageName
            ]);

            header('Location: index.php#subjects');
            exit;

        } catch (PDOException $e) {

            if ($imagePath && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());
            $errors[] = 'Course could not be saved.';
        }
    }
}

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Course | BicHub Nepal</title>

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

<main style="max-width:600px; margin:40px auto; padding:20px;">

    <div class="resource-list">

        <h2>Add Course</h2>

        <?php foreach ($errors as $error): ?>

            <p style="color:red;">
                <?= e($error) ?>
            </p>

        <?php endforeach; ?>

        <form method="post"
              enctype="multipart/form-data"
              style="display:grid; gap:12px;">

            <label for="name">Course Name</label>

            <input
                type="text"
                id="name"
                name="name"
                required
                value="<?= e($name) ?>">

            <label for="level">Level</label>

            <select id="level" name="level" required>

                <option value="">Select Level</option>

                <?php foreach ($levels as $l): ?>

                    <option
                        value="<?= e($l) ?>"
                        <?= $level === $l ? 'selected' : '' ?>>

                        <?= e($l) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label for="description">Description</label>

            <textarea
                id="description"
                name="description"
                required><?= e($description) ?></textarea>

            <label for="length">Length (Weeks)</label>

            <input
                type="number"
                id="length"
                name="length"
                min="1"
                required
                value="<?= e($length) ?>">

            <label for="image">
                Course Image (JPG, PNG, WEBP — max 2 MB)
            </label>

            <input
                type="file"
                id="image"
                name="image"
                accept="image/jpeg,image/png,image/webp"
                required>

            <button type="submit" class="btn">
                Add Course
            </button>

            <a href="index.php#subjects">
                Back to Subjects
            </a>

        </form>

    </div>

</main>

</body>
</html>
