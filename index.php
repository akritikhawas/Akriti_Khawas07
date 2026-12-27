<?php

require __DIR__ . '/connect.php';


$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');


$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;


$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

if (!in_array($filter, $allowedLevels, true)) {
    $filter = '';
}

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'CourseTitle LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = '`Level` = :filter';
    $params['filter'] = $filter;
}

$whereSQL = '';

if (!empty($where)) {
    $whereSQL = ' WHERE ' . implode(' AND ', $where);
}


$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM Course' . $whereSQL
);

foreach ($params as $key => $value) {
    $countStmt->bindValue(':' . $key, $value);
}

$countStmt->execute();

$totalRecords = (int)$countStmt->fetchColumn();

// CALCULATE TOTAL PAGES
$totalPages = max(1, (int)ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// FETCH COURSES
$sql = 'SELECT CourseID, CategoryID, CourseTitle, Description,
               ImageURL, ImageAlt, `Level`, `Length`
        FROM Course'
        . $whereSQL .
        ' ORDER BY CourseID DESC
          LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$courses = $stmt->fetchAll();


$queryParams = [
    'q' => $search,
    'filter' => $filter
];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learnora | Student Learning Hub</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    
    <header class="header">

        <div class="logo">Learn<span>ora.</span></div>

        <nav class="navigation">
            <a href="#home">Home</a>
            <a href="#courses">Courses</a>
            <a href="#resources">Resources</a>
            <a href="#media">Media</a>
            <a href="#about">About</a>
        </nav>

        <a href="#courses" class="header-btn">Start Learning</a>

    </header>

    <main>

    
        <section class="hero" id="home">

            <div class="hero-text">

                <p class="small-title">
                    YOUR LEARNING JOURNEY STARTS HERE
                </p>

                <h1>
                    Learn something<br>
                    <span>new every day.</span>
                </h1>

                <p class="hero-description">
                    Explore useful study materials, discover new skills,
                    and make learning easier with your personal learning hub.
                </p>

                <div class="hero-buttons">

                    <a href="#courses" class="primary-btn">
                        Explore Courses
                    </a>

                    <a href="#resources" class="secondary-btn">
                        Browse Resources
                    </a>

                </div>

                <div class="hero-info">

                    <div>
                        <h3>Courses</h3>
                        <p>Available to Learn</p>
                    </div>

                    <div>
                        <h3>Free</h3>
                        <p>Learning Materials</p>
                    </div>

                    <div>
                        <h3>24/7</h3>
                        <p>Learn Anytime</p>
                    </div>

                </div>

            </div>

            <div class="hero-image">

                <img
                    src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1000&q=85"
                    alt="Students studying together around a table with laptops and books">

            </div>

        </section>

    
        <section class="courses section" id="courses">

            <div class="section-heading">

                <div>
                    <p class="small-title">LEARN & IMPROVE</p>
                    <h2>Explore Learning Categories</h2>
                    <p>Choose a subject and start building your knowledge.</p>
                </div>

                <a href="add.php" class="view-link">+ Add Course</a>

            </div>

            
            <form
                method="GET"
                action="index.php#courses"
                class="search-form"
                style="display:flex; gap:12px; flex-wrap:wrap; margin:25px 0;"
            >

                <input
                    type="search"
                    name="q"
                    placeholder="Search courses..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    style="padding:12px; flex:1; min-width:180px;"
                >

                <select name="filter" style="padding:12px;">

                    <option value="">All Levels</option>

                    <option value="Beginner"
                        <?= $filter === 'Beginner' ? 'selected' : '' ?>>
                        Beginner
                    </option>

                    <option value="Intermediate"
                        <?= $filter === 'Intermediate' ? 'selected' : '' ?>>
                        Intermediate
                    </option>

                    <option value="Advanced"
                        <?= $filter === 'Advanced' ? 'selected' : '' ?>>
                        Advanced
                    </option>

                </select>

                <button type="submit" class="primary-btn">
                    Search
                </button>

                <a href="index.php#courses" class="secondary-btn">
                    Reset
                </a>

            </form>

    
            <p>
                Showing <?= count($courses) ?> of <?= $totalRecords ?> courses.
            </p>

            
            <div class="course-grid">

                <?php if (empty($courses)): ?>

                    <p>No courses found. Try another search.</p>

                <?php else: ?>

                    <?php foreach ($courses as $course): ?>

                        <article class="course-card">

                            
                            <?php if (!empty($course['ImageURL'])): ?>

                                <img
                                    src="<?= htmlspecialchars($course['ImageURL'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($course['ImageAlt'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                >

                            <?php endif; ?>

                            <div class="course-content">

                                <span class="course-tag">
                                    <?= htmlspecialchars($course['Level'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($course['CourseTitle'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <p>
                                    <?= htmlspecialchars($course['Description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <p class="course-meta">

                                    <?= htmlspecialchars($course['Level'] ?? '', ENT_QUOTES, 'UTF-8') ?>

                                    ·

                                    <?= htmlspecialchars((string)$course['Length'], ENT_QUOTES, 'UTF-8') ?>

                                    weeks

                                </p>

                                <div class="course-actions">

                                    <a href="edit.php?id=<?= (int)$course['CourseID'] ?>">
                                        Edit
                                    </a>

                                    <a href="delete.php?id=<?= (int)$course['CourseID'] ?>">
                                        Delete
                                    </a>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            
            <?php if ($totalPages > 1): ?>

                <div
                    class="pagination"
                    style="display:flex; justify-content:center; align-items:center; gap:12px; margin:30px 0;"
                >

                    <?php if ($page > 1): ?>

                        <a href="index.php?<?= htmlspecialchars(http_build_query(array_merge($queryParams, ['page' => $page - 1])), ENT_QUOTES, 'UTF-8') ?>#courses">
                            ← Previous
                        </a>

                    <?php endif; ?>

                    <span>
                        Page <?= $page ?> of <?= $totalPages ?>
                    </span>

                    <?php if ($page < $totalPages): ?>

                        <a href="index.php?<?= htmlspecialchars(http_build_query(array_merge($queryParams, ['page' => $page + 1])), ENT_QUOTES, 'UTF-8') ?>#courses">
                            Next →
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

        
        <section class="learning-layout section" id="resources">

            <div class="resources-main">

                <div class="section-heading">

                    <div>
                        <p class="small-title">STUDY LIBRARY</p>

                        <h2>Learning Resources</h2>

                        <p>
                            Useful materials to support your academic journey.
                        </p>
                    </div>

                </div>

                <article class="resource-item">

                    <div class="resource-icon">📘</div>

                    <div class="resource-description">
                        <h3>Study Notes</h3>

                        <p>
                            Quick notes, summaries, and important concepts.
                        </p>
                    </div>

                    <a href="https://www.w3schools.com/" target="_blank" rel="noopener noreferrer">
                        Read →
                    </a>

                </article>

                <article class="resource-item">

                    <div class="resource-icon">💻</div>

                    <div class="resource-description">
                        <h3>Online Tutorials</h3>

                        <p>
                            Step-by-step tutorials for beginners and students.
                        </p>
                    </div>

                    <a href="https://developer.mozilla.org/en-US/" target="_blank" rel="noopener noreferrer">
                        Learn →
                    </a>

                </article>

                <article class="resource-item">

                    <div class="resource-icon">📝</div>

                    <div class="resource-description">
                        <h3>Practice & Exercises</h3>

                        <p>
                            Test your understanding through practice activities.
                        </p>
                    </div>

                    <a href="https://www.freecodecamp.org/" target="_blank" rel="noopener noreferrer">
                        Practice →
                    </a>

                </article>

                <article class="resource-item">

                    <div class="resource-icon">🎓</div>

                    <div class="resource-description">
                        <h3>Career Guidance</h3>

                        <p>
                            Discover skills, career paths, and opportunities.
                        </p>
                    </div>

                    <a href="https://roadmap.sh/" target="_blank" rel="noopener noreferrer">
                        Explore →
                    </a>

                </article>

                
                <figure class="study-figure">

                    <img
                        src="https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1000&q=85"
                        alt="A laptop showing a programming project on a desk"
                    >

                    <figcaption>
                        Consistent practice and curiosity are important parts
                        of learning new skills.
                    </figcaption>

                </figure>

            </div>

            
            <aside class="sidebar">

                <div class="announcement">

                    <p class="small-title">NOTICE BOARD</p>

                    <h3>Learning Tip of the Week</h3>

                    <p>
                        Study for 25 minutes, then take a 5-minute break.
                        Repeat to stay focused.
                    </p>

                </div>

                <div class="sidebar-box">

                    <h3>Weekly Study Goals</h3>

                    <ul>
                        <li>Read one new topic</li>
                        <li>Practice coding</li>
                        <li>Review class notes</li>
                        <li>Learn one new skill</li>
                    </ul>

                </div>

                <div class="sidebar-box">

                    <h3>Useful Websites</h3>

                    <ul class="website-list">

                        <li>
                            <a href="https://www.w3schools.com/" target="_blank" rel="noopener noreferrer">
                                W3Schools
                            </a>
                        </li>

                        <li>
                            <a href="https://developer.mozilla.org/" target="_blank" rel="noopener noreferrer">
                                MDN Web Docs
                            </a>
                        </li>

                        <li>
                            <a href="https://www.khanacademy.org/" target="_blank" rel="noopener noreferrer">
                                Khan Academy
                            </a>
                        </li>

                        <li>
                            <a href="https://www.coursera.org/" target="_blank" rel="noopener noreferrer">
                                Coursera
                            </a>
                        </li>

                    </ul>

                </div>

            </aside>

        </section>

        <section class="media-section section" id="media">

            <div class="section-heading">

                <div>
                    <p class="small-title">WATCH & LISTEN</p>

                    <h2>Multimedia Learning</h2>

                    <p>
                        Learn through video and audio content.
                    </p>
                </div>

            </div>

            <div class="media-grid">

                <article class="media-card">

                    <h3>Video Learning</h3>

                    <p>
                        Watch a video to understand how websites are created.
                    </p>

                    <video
                        controls
                        poster="https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=900&q=80"
                    >

                        <source
                            src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4"
                            type="video/mp4"
                        >

                        Your browser does not support the video element.

                    </video>

                    <p class="media-caption">
                        Video demonstration using the HTML5 video element.
                    </p>

                </article>

                <article class="media-card audio-card">

                    <h3>Audio Learning</h3>

                    <p>
                        Listen to audio content while relaxing or reviewing.
                    </p>

                    <audio controls>

                        <source
                            src="https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3"
                            type="audio/mpeg"
                        >

                        Your browser does not support the audio element.

                    </audio>

                    <div class="audio-note">

                        <span class="audio-symbol">♫</span>

                        <div>
                            <h4>Study Audio</h4>

                            <p>
                                Audio resource · Listen and learn
                            </p>
                        </div>

                    </div>

                </article>

            </div>

        </section>

        <section class="about-section section" id="about">

            <div class="about-content">

                <p class="small-title">ABOUT LEARNORA</p>

                <h2>Knowledge grows when it is shared.</h2>

                <p>
                    Learnora is a student-focused learning platform designed
                    to make educational resources easy to discover and access.
                    It brings together useful learning materials, tutorials,
                    study tips, and multimedia content in one place.
                </p>

                <a href="#home" class="primary-btn">
                    Back to Top ↑
                </a>

            </div>

        </section>

    </main>

    <!-- FOOTER -->
    <footer class="footer">

        <div class="footer-top">

            <div>

                <h2 class="logo footer-logo">
                    Learn<span>ora.</span>
                </h2>

                <p>
                    Your space to learn, explore, and grow.
                </p>

            </div>

            <div class="footer-links">

                <a href="#home">Home</a>
                <a href="#courses">Courses</a>
                <a href="#resources">Resources</a>
                <a href="#media">Media</a>
                <a href="#about">About</a>

            </div>

        </div>

        <div class="footer-bottom">

            <p>
                © 2026 Learnora Student Learning Hub. All rights reserved.
            </p>

            <p>
                Designed for students, built for learning.
            </p>

        </div>

    </footer>

</body>

</html>
