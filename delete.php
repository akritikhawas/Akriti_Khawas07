
<?php

require __DIR__ . '/connect.php';

$courseID = $_GET['id'] ?? '';

if (!filter_var($courseID, FILTER_VALIDATE_INT) || (int)$courseID < 1) {
    die('Invalid course ID.');
}

$courseID = (int)$courseID;


$stmt = $pdo->prepare(
    'SELECT * FROM Course WHERE CourseID = ?'
);

$stmt->execute([$courseID]);

$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die('Course not found.');
}

// Delete course
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $deleteStmt = $pdo->prepare(
            'DELETE FROM Course WHERE CourseID = ?'
        );

        $deleteStmt->execute([$courseID]);

    
        $imageURL = $course['ImageURL'] ?? '';

        if (strpos($imageURL, 'uploads/') === 0) {

            $imagePath = __DIR__ . '/uploads/'
                . basename($imageURL);

            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }

        
        header('Location: index.php');
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $error = 'Unable to delete this course. It may be linked to existing learning resources.';

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Delete Course | Learnora</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

    <header class="header">

        <div class="logo">
            Learn<span>ora.</span>
        </div>

        <nav class="navigation">

            <a href="index.php">Home</a>

            <a href="index.php#courses">Courses</a>

        </nav>

        <a href="index.php" class="header-btn">
            Back to Home
        </a>

    </header>

    <main class="section">

        <div class="section-heading">

            <div>

                <p class="small-title">
                    MANAGE YOUR COURSES
                </p>

                <h2>Delete Course</h2>

                <p>
                    Are you sure you want to delete this course?
                </p>

            </div>

        </div>

        <?php if (isset($error)): ?>

            <p style="color:red;">
                <?= htmlspecialchars($error) ?>
            </p>

        <?php endif; ?>

        <div style="max-width:750px; padding:25px; border:1px solid #334155; border-radius:12px;">

            <h3>
                <?= htmlspecialchars($course['CourseTitle']) ?>
            </h3>

            <p>
                <?= htmlspecialchars($course['Description']) ?>
            </p>

            <?php if (!empty($course['ImageURL'])): ?>

                <img
                    src="<?= htmlspecialchars($course['ImageURL']) ?>"
                    alt="<?= htmlspecialchars($course['ImageAlt'] ?? '') ?>"
                    style="width:250px; max-width:100%; border-radius:10px;"
                >

            <?php endif; ?>

            <p>
                <strong>Level:</strong>
                <?= htmlspecialchars($course['Level'] ?? '') ?>
            </p>

            <p>
                <strong>Duration:</strong>
                <?= htmlspecialchars((string)$course['Length']) ?>
                weeks
            </p>

            <form method="POST"
                  action="delete.php?id=<?= $courseID ?>"
                  onsubmit="return confirm('Are you sure you want to permanently delete this course?');">

                <button
                    type="submit"
                    class="primary-btn"
                    style="background:#dc2626; color:white;"
                >
                    Yes, Delete Course
                </button>

                <a href="index.php" style="margin-left:15px;">
                    Cancel
                </a>

            </form>

        </div>

    </main>

</body>

</html>

