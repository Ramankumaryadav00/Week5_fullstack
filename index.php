
<?php

require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/connect.php';

// Check login status
$isLoggedIn = isset($_SESSION['user_id']);

// Get search and filter values
$search = trim($_GET['search'] ?? '');
$level = $_GET['level'] ?? '';

// Available course levels
$levels = ['Beginner', 'Intermediate', 'Advanced'];

// Validate selected level
if (!in_array($level, $levels, true)) {
    $level = '';
}

// PAGINATION
$limit = 6;
$page = max(1, (int)($_GET['page'] ?? 1));

// Build course query
$where = " WHERE 1=1";
$params = [];

// Search by course name
if ($search !== '') {
    $where .= " AND CourseName LIKE ?";
    $params[] = '%' . $search . '%';
}

// Filter by level
if ($level !== '') {
    $where .= " AND Level = ?";
    $params[] = $level;
}

// Count total matching courses
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM Courses" . $where
);

$countStmt->execute($params);
$totalCourses = (int)$countStmt->fetchColumn();

// Calculate total pages
$totalPages = max(1, (int)ceil($totalCourses / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Get courses for current page
$sql = "SELECT CourseID, CourseName, Level,
               Description, Length, CourseImage
        FROM Courses" . $where . "
        ORDER BY CourseID DESC
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$databaseCourses = $stmt->fetchAll();

// Convert database records into website format
$featuredCourses = [];

foreach ($databaseCourses as $row) {
    $featuredCourses[] = [
        "id" => $row["CourseID"],
        "title" => $row["CourseName"],
        "description" => $row["Description"] ?? "",
        "image" => !empty($row["CourseImage"])
            ? "uploads/" . rawurlencode(basename($row["CourseImage"]))
            : "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800",
        "alt" => $row["CourseName"],
        "category" => [
            "Level" => $row["Level"],
            "Length" => $row["Length"]
        ]
    ];
}

$courseSummaries = getCourseSummaries($featuredCourses);
$totalWeeks = getTotalWeeks($featuredCourses);

// Generate pagination links
function paginationUrl($page, $search, $level) {
    return 'index.php?' . http_build_query([
        'search' => $search,
        'level' => $level,
        'page' => $page
    ]) . '#subjects';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="BicHub Nepal - Student Learning Platform">

    <title>BicHub Nepal | Student Learning Platform</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="header" id="home">
    <div class="container navbar">

        <a href="#home" class="logo">
            BicHub <span>Nepal</span>
        </a>

        <nav aria-label="Main navigation">
            <ul class="nav-links">

                <li><a href="#home">Home</a></li>
                <li><a href="#subjects">Subjects</a></li>
                <li><a href="#course-summary">Course Summary</a></li>
                <li><a href="#resources">Resources</a></li>
                <li><a href="#gallery">Gallery</a></li>
                <li><a href="#media">Media</a></li>
                <li><a href="#about">About</a></li>

                <?php if ($isLoggedIn): ?>

                    <li>
                        <span>
                            Welcome,
                            <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </li>

                    <li><a href="logout.php">Logout</a></li>

                <?php else: ?>

                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>

                <?php endif; ?>

            </ul>
        </nav>

    </div>
</header>

<main>

    <!-- HERO SECTION -->

    <section class="hero">
        <div class="container hero-content">

            <div class="hero-text">

                <p class="small-heading">WELCOME TO BICHUB NEPAL</p>

                <h1>
                    Learn Today, <span>Lead Tomorrow.</span>
                </h1>

                <p>
                    Discover useful learning resources, improve your skills
                    and explore new opportunities with BicHub Nepal.
                </p>

                <a href="#subjects" class="btn">
                    Explore Subjects
                </a>

            </div>

            <figure class="hero-image">

                <img
                    src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=1000"
                    alt="Students studying and working together">

                <figcaption>
                    Learn, grow and achieve together.
                </figcaption>

            </figure>

        </div>
    </section>

    <!-- INTRO SECTION -->

    <section class="intro section-padding">
        <div class="container intro-content">

            <p class="small-heading">ABOUT OUR PLATFORM</p>

            <h2>Your Learning Journey Starts Here</h2>

            <p>
                BicHub Nepal is a student-focused learning platform designed
                to make education more accessible and interesting. Explore
                different subjects, discover helpful resources and develop
                your knowledge at your own pace.
            </p>

        </div>
    </section>

    <!-- SUBJECTS SECTION -->

    <section class="subjects section-padding" id="subjects">
        <div class="container">

            <div class="section-heading">

                <p class="small-heading">WHAT YOU CAN LEARN</p>

                <h2>Explore Our Subjects</h2>

                <p>
                    Explore all our courses from beginner to advanced level.
                </p>

                <?php if ($isLoggedIn): ?>

                    <a href="add.php" class="btn">
                        + Add Course
                    </a>

                <?php endif; ?>

            </div>

            <!-- SEARCH AND FILTER -->

            <form method="GET"
                  action="index.php#subjects"
                  class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search course by name..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Search course by name">

                <select name="level"
                        class="level-filter"
                        aria-label="Filter by course level">

                    <option value="">All Levels</option>

                    <?php foreach ($levels as $option): ?>

                        <option
                            value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $level === $option ? 'selected' : '' ?>>

                            <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="btn">
                    Search
                </button>

                <a href="index.php#subjects" class="clear-btn">
                    Clear
                </a>

            </form>

            <!-- SEARCH RESULT -->

            <?php if ($search !== '' || $level !== ''): ?>

                <p class="search-result">

                    <?php if ($search !== ''): ?>

                        Search results for:
                        <strong>
                            <?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>
                        </strong>

                    <?php endif; ?>

                    <?php if ($level !== ''): ?>

                        Level:
                        <strong>
                            <?= htmlspecialchars($level, ENT_QUOTES, 'UTF-8') ?>
                        </strong>

                    <?php endif; ?>

                </p>

            <?php endif; ?>

            <!-- COURSE CARDS -->

            <div class="subject-grid">

                <?php if (empty($featuredCourses)): ?>

                    <?php if ($search !== '' || $level !== ''): ?>

                        <p>No matching courses found.</p>

                    <?php else: ?>

                        <p>No courses available. Add a new course.</p>

                    <?php endif; ?>

                <?php endif; ?>

                <?php foreach ($featuredCourses as $course): ?>

                    <article class="subject-card">

                        <img
                            src="<?= htmlspecialchars($course["image"], ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($course["alt"], ENT_QUOTES, 'UTF-8') ?>">

                        <div class="card-content">

                            <h3>
                                <?= htmlspecialchars($course["title"], ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($course["description"], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p>
                                <strong>Level:</strong>
                                <?= htmlspecialchars($course["category"]["Level"], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p>
                                <strong>Duration:</strong>
                                <?= formatDuration((int)$course["category"]["Length"]) ?>
                            </p>

                            <a href="#resources">
                                Explore Resources →
                            </a>

                            <?php if ($isLoggedIn): ?>

                                <div class="course-actions">

                                    <a
                                        class="edit-btn"
                                        href="edit.php?id=<?= (int)$course["id"] ?>">
                                        Edit
                                    </a>

                                    <a
                                        class="delete-btn"
                                        href="delete.php?id=<?= (int)$course["id"] ?>">
                                        Delete
                                    </a>

                                </div>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- PAGINATION -->

            <?php if ($totalPages > 1): ?>

                <nav class="pagination" aria-label="Course pagination">

                    <?php if ($page > 1): ?>

                        <a href="<?= htmlspecialchars(
                            paginationUrl($page - 1, $search, $level),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">
                            Previous
                        </a>

                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <a
                            href="<?= htmlspecialchars(
                                paginationUrl($i, $search, $level),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            class="<?= $i === $page ? 'active' : '' ?>">

                            <?= $i ?>

                        </a>

                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>

                        <a href="<?= htmlspecialchars(
                            paginationUrl($page + 1, $search, $level),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">
                            Next
                        </a>

                    <?php endif; ?>

                </nav>

            <?php endif; ?>

        </div>
    </section>

    <!-- COURSE SUMMARY -->

    <section class="resources section-padding" id="course-summary">
        <div class="container">

            <div class="section-heading">

                <p class="small-heading">COURSE OVERVIEW</p>

                <h2>Course at a Glance</h2>

                <p>
                    A quick overview of courses and their duration.
                </p>

            </div>

            <div class="resource-list">

                <ul>

                    <?php foreach ($courseSummaries as $summary): ?>

                        <li>
                            <?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

            <p class="total-study-time">
                Total study time:
                <strong><?= (int)$totalWeeks ?> weeks</strong>
            </p>

        </div>
    </section>

    <!-- LEARNING RESOURCES -->

    <section class="resources section-padding" id="resources">
        <div class="container">

            <div class="section-heading">

                <p class="small-heading">KEEP IMPROVING</p>

                <h2>Learning Resources</h2>

                <p>
                    Useful websites to support your learning journey.
                </p>

            </div>

            <div class="resource-layout">

                <div class="resource-list">

                    <article class="resource-item">

                        <div class="resource-icon">01</div>

                        <div>
                            <h3>W3Schools</h3>

                            <p>
                                Learn web development with simple tutorials.
                            </p>

                            <a href="https://www.w3schools.com/"
                               target="_blank"
                               rel="noopener noreferrer">
                                Visit W3Schools →
                            </a>
                        </div>

                    </article>

                    <article class="resource-item">

                        <div class="resource-icon">02</div>

                        <div>
                            <h3>Khan Academy</h3>

                            <p>
                                Explore mathematics, science and more.
                            </p>

                            <a href="https://www.khanacademy.org/"
                               target="_blank"
                               rel="noopener noreferrer">
                                Visit Khan Academy →
                            </a>
                        </div>

                    </article>

                    <article class="resource-item">

                        <div class="resource-icon">03</div>

                        <div>
                            <h3>freeCodeCamp</h3>

                            <p>
                                Practice coding and develop programming skills.
                            </p>

                            <a href="https://www.freecodecamp.org/"
                               target="_blank"
                               rel="noopener noreferrer">
                                Visit freeCodeCamp →
                            </a>
                        </div>

                    </article>

                </div>

                <aside class="study-tip">

                    <figure>

                        <img
                            src="https://images.unsplash.com/photo-1456324504439-367cee3b3c32?w=800"
                            alt="Notebook and study materials on a desk">

                        <figcaption>
                            A calm space can help you focus.
                        </figcaption>

                    </figure>

                    <div class="tip-content">

                        <p class="small-heading">STUDY TIP</p>

                        <h3>Make Learning a Daily Habit</h3>

                        <p>
                            Spend a little time every day learning something
                            new. Small steps can lead to big achievements.
                        </p>

                    </div>

                </aside>

            </div>

        </div>
    </section>

    <!-- GALLERY -->

    <section class="gallery section-padding" id="gallery">
        <div class="container">

            <div class="section-heading">

                <p class="small-heading">OUR LEARNING WORLD</p>

                <h2>Learning Gallery</h2>

                <p>
                    A glimpse of learning, creativity and technology.
                </p>

            </div>

            <div class="gallery-grid">

                <figure class="gallery-item">
                    <img
                        src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=800"
                        alt="Students learning together">
                    <figcaption>Team Learning</figcaption>
                </figure>

                <figure class="gallery-item">
                    <img
                        src="https://images.unsplash.com/photo-1515879218367-8466d910aaa4?w=800"
                        alt="Programming code on a computer">
                    <figcaption>Programming</figcaption>
                </figure>

                <figure class="gallery-item">
                    <img
                        src="https://images.unsplash.com/photo-1635070041078-e363dbe005cb?w=800"
                        alt="Mathematics and equations">
                    <figcaption>Mathematics</figcaption>
                </figure>

                <figure class="gallery-item">
                    <img
                        src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800"
                        alt="Computer and digital learning">
                    <figcaption>Technology</figcaption>
                </figure>

                <figure class="gallery-item">
                    <img
                        src="https://images.unsplash.com/photo-1456324504439-367cee3b3c32?w=800"
                        alt="Study notebook and desk">
                    <figcaption>Study Time</figcaption>
                </figure>

                <figure class="gallery-item">
                    <img
                        src="https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=800"
                        alt="Laptop and workspace">
                    <figcaption>Creative Workspace</figcaption>
                </figure>

            </div>

        </div>
    </section>

    <!-- MEDIA -->

    <section class="media-section section-padding" id="media">
        <div class="container">

            <div class="section-heading">

                <p class="small-heading">LEARN WITH MULTIMEDIA</p>

                <h2>Video and Audio Resources</h2>

                <p>
                    Watch educational videos and listen to audio resources
                    to improve your learning experience.
                </p>

            </div>

            <div class="media-grid">

                <article class="media-card">

                    <div class="media-icon">▶</div>

                    <h3>Educational Video</h3>

                    <p>Watch this sample video.</p>

                    <video controls preload="metadata">

                        <source
                            src="https://www.w3schools.com/html/mov_bbb.mp4"
                            type="video/mp4">

                        Your browser does not support video playback.

                    </video>

                </article>

                <article class="media-card">

                    <div class="media-icon">♫</div>

                    <h3>Audio Track</h3>

                    <p>
                        Listen to this audio track while studying.
                    </p>

                    <audio controls preload="none">

                        <source
                            src="https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3"
                            type="audio/mpeg">

                        Your browser does not support audio playback.

                    </audio>

                    <p class="audio-note">
                        Press the play button to listen.
                    </p>

                </article>

            </div>

        </div>
    </section>

    <!-- ABOUT -->

    <section class="about section-padding" id="about">
        <div class="container about-content">

            <div>

                <p class="small-heading">ABOUT BICHUB NEPAL</p>

                <h2>Knowledge Creates Opportunities</h2>

                <p>
                    Our goal is to encourage students to explore technology,
                    improve their skills and become lifelong learners.
                    BicHub Nepal brings useful learning content together
                    in one simple platform.
                </p>

                <a href="#home" class="btn">
                    Back to Home
                </a>

            </div>

            <div class="about-highlight">
                <span>Learn</span>
                <span>Practice</span>
                <span>Grow</span>
                <span>Succeed</span>
            </div>

        </div>
    </section>

</main>

<footer class="footer">
    <div class="container footer-content">

        <div>

            <a href="#home" class="logo footer-logo">
                BicHub <span>Nepal</span>
            </a>

            <p>Your learning journey starts here.</p>

        </div>

        <p class="copyright">
            &copy; 2026 BicHub Nepal. All Rights Reserved.
        </p>

    </div>
</footer>

</body>
</html>
