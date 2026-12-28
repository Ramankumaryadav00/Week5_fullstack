
<?php
require_once 'auth_check.php';
require_once __DIR__ . '/connect.php';

$levels = ['Beginner', 'Intermediate', 'Advanced'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id || $id < 1) {
    exit('Invalid course ID.');
}

$stmt = $pdo->prepare(
    "SELECT * FROM Courses WHERE CourseID = ?"
);
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $level = $_POST['level'] ?? '';
    $description = trim($_POST['description'] ?? '');

    $length = filter_var(
        $_POST['length'] ?? '',
        FILTER_VALIDATE_INT
    );

    $image = $course['CourseImage'];
    $newImagePath = null;

    if ($name === '') {
        $errors[] = 'Course name is required.';
    }

    if (!in_array($level, $levels, true)) {
        $errors[] = 'Please select a valid level.';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    if ($length === false || $length < 1) {
        $errors[] = 'Length must be at least 1 week.';
    }

    $file = $_FILES['image'] ?? null;

    $types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';

        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be 2 MB or smaller.';

        } else {

            $info = @getimagesize($file['tmp_name']);
            $mime = $info['mime'] ?? '';

            if (!isset($types[$mime])) {
                $errors[] = 'Only JPG, PNG and WEBP are allowed.';

            } elseif (!$errors) {

                $filename = bin2hex(random_bytes(16))
                            . '.' . $types[$mime];

                $uploadDir = __DIR__ . '/uploads/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $newImagePath = $uploadDir . $filename;

                if (move_uploaded_file(
                    $file['tmp_name'],
                    $newImagePath
                )) {
                    $image = $filename;
                } else {
                    $errors[] = 'Image could not be saved.';
                    $newImagePath = null;
                }
            }
        }
    }

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "UPDATE Courses
                 SET CourseName = ?,
                     Level = ?,
                     Description = ?,
                     Length = ?,
                     CourseImage = ?
                 WHERE CourseID = ?"
            );

            $stmt->execute([
                $name,
                $level,
                $description,
                $length,
                $image,
                $id
            ]);

            header('Location: index.php#subjects');
            exit;

        } catch (PDOException $e) {

            if ($newImagePath && is_file($newImagePath)) {
                unlink($newImagePath);
            }

            error_log($e->getMessage());
            $errors[] = 'Course could not be updated.';
        }
    }

    $course['CourseName'] = $name;
    $course['Level'] = $level;
    $course['Description'] = $description;
    $course['Length'] = $_POST['length'] ?? '';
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

    <title>Edit Course | BicHub Nepal</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="header">
    <div class="container navbar">

        <a href="index.php" class="logo">
            BicHub <span>Nepal</span>
        </a>

        <a href="logout.php" class="btn">Logout</a>

    </div>
</header>

<section class="section-padding">

    <div class="container">

        <div class="edit-panel">

            <h2>Edit Course</h2>

            <?php foreach ($errors as $error): ?>

                <p style="color:red;">
                    <?= e($error) ?>
                </p>

            <?php endforeach; ?>

            <form class="edit-form"
                  method="post"
                  enctype="multipart/form-data">

                <input type="hidden"
                       name="id"
                       value="<?= (int) $id ?>">

                <label for="name">Course Name</label>

                <input type="text"
                       id="name"
                       name="name"
                       value="<?= e($course['CourseName']) ?>"
                       required>

                <label for="level">Level</label>

                <select id="level" name="level" required>

                    <option value="">Select Level</option>

                    <?php foreach ($levels as $level): ?>

                        <option value="<?= e($level) ?>"
                            <?= $course['Level'] === $level
                                ? 'selected' : '' ?>>

                            <?= e($level) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="description">Description</label>

                <textarea id="description"
                          name="description"
                          rows="4"
                          required><?= e($course['Description']) ?></textarea>

                <label for="length">Duration (weeks)</label>

                <input type="number"
                       id="length"
                       name="length"
                       min="1"
                       value="<?= e($course['Length']) ?>"
                       required>

                <label for="image">
                    New Image (optional, max 2 MB)
                </label>

                <input type="file"
                       id="image"
                       name="image"
                       accept="image/jpeg,image/png,image/webp">

                <button class="btn" type="submit">
                    Update Course
                </button>

                <a href="index.php#subjects">Cancel</a>

            </form>

        </div>

    </div>

</section>

</body>
</html>
