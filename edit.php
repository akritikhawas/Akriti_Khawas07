

<?php

require __DIR__ . '/connect.php';


$courseID = $_GET['id'] ?? $_POST['CourseID'] ?? '';

if (!filter_var($courseID, FILTER_VALIDATE_INT) || (int)$courseID < 1) {
    die('Invalid course ID.');
}

$courseID = (int)$courseID;

// Get categories
$categoryStmt = $pdo->prepare(
    'SELECT CategoryID, CategoryName FROM Category ORDER BY CategoryID'
);

$categoryStmt->execute();
$categories = $categoryStmt->fetchAll();

// Get existing course
$stmt = $pdo->prepare(
    'SELECT * FROM Course WHERE CourseID = ?'
);

$stmt->execute([$courseID]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die('Course not found.');
}


$courseTitle = $course['CourseTitle'];
$description = $course['Description'];
$categoryID = $course['CategoryID'];
$imageURL = $course['ImageURL'];
$imageAlt = $course['ImageAlt'];
$level = $course['Level'];
$length = $course['Length'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    
    $courseTitle = trim($_POST['CourseTitle'] ?? '');
    $description = trim($_POST['Description'] ?? '');
    $categoryID = trim($_POST['CategoryID'] ?? '');
    $imageAlt = trim($_POST['ImageAlt'] ?? '');
    $level = trim($_POST['Level'] ?? '');
    $length = trim($_POST['Length'] ?? '');

    if ($courseTitle === '') {
        $errors[] = 'Course title is required.';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    $validCategoryIDs = array_map(
        'strval',
        array_column($categories, 'CategoryID')
    );

    if (!in_array($categoryID, $validCategoryIDs, true)) {
        $errors[] = 'Select a valid category.';
    }

    if ($imageAlt === '') {
        $errors[] = 'Image description is required.';
    }

    if (!in_array(
        $level,
        ['Beginner', 'Intermediate', 'Advanced'],
        true
    )) {
        $errors[] = 'Select a valid course level.';
    }

    if (
        filter_var($length, FILTER_VALIDATE_INT) === false ||
        (int)$length < 1
    ) {
        $errors[] = 'Enter a valid duration.';
    }


    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'The upload failed. Please try again.';

        } elseif ($file['size'] > $maxSize) {

            $errors[] = 'File is too large (maximum 2 MB).';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }


    $newImageURL = null;

    if (!$errors && $mime !== null) {

        $uploadDirectory = __DIR__ . '/uploads/';

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }

        if (!is_writable($uploadDirectory)) {

            $errors[] = 'The uploads folder is not writable.';

        } else {

            $imageFile = bin2hex(random_bytes(16))
                . '.' . $allowed[$mime];

            $imagePath = $uploadDirectory . $imageFile;

            if (move_uploaded_file($file['tmp_name'], $imagePath)) {

                $newImageURL = 'uploads/' . $imageFile;

            } else {

                $errors[] = 'The image could not be saved.';
                $imageFile = null;
                $imagePath = null;
            }
        }
    }


    if (!$errors) {

        try {

            $updateStmt = $pdo->prepare(
                'UPDATE Course SET
                    CategoryID = ?,
                    CourseTitle = ?,
                    Description = ?,
                    ImageURL = COALESCE(?, ImageURL),
                    ImageAlt = ?,
                    `Level` = ?,
                    `Length` = ?
                WHERE CourseID = ?'
            );

            $updateStmt->execute([
                (int)$categoryID,
                $courseTitle,
                $description,
                $newImageURL,
                $imageAlt,
                $level,
                (int)$length,
                $courseID
            ]);

            // Delete old uploaded image after successful update
            if ($newImageURL !== null) {

                $oldImageURL = $course['ImageURL'] ?? '';

                if (strpos($oldImageURL, 'uploads/') === 0) {

                    $oldImagePath = __DIR__ . '/uploads/'
                        . basename($oldImageURL);

                    if (is_file($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());

            $errors[] = 'The course could not be updated. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Course | Learnora</title>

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
                    LEARN & IMPROVE
                </p>

                <h2>Edit Course</h2>

                <p>
                    Update the details of your learning course.
                </p>

            </div>

        </div>

        <?php if (!empty($errors)): ?>

            <div style="color:red; margin-bottom:20px;">

                <?php foreach ($errors as $error): ?>

                    <p>
                        <?= htmlspecialchars($error) ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <form method="POST"
              action="edit.php?id=<?= $courseID ?>"
              enctype="multipart/form-data"
              style="max-width:750px;">

            <input type="hidden"
                   name="CourseID"
                   value="<?= $courseID ?>">

            <!-- COURSE TITLE -->

            <label>Course Title</label>

            <input
                type="text"
                name="CourseTitle"
                value="<?= htmlspecialchars($courseTitle) ?>"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

            <!-- DESCRIPTION -->

            <label>Description</label>

            <textarea
                name="Description"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            ><?= htmlspecialchars($description) ?></textarea>

            <label>Choose Category</label>

            <select
                name="CategoryID"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

                <option value="">Select a Category</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= htmlspecialchars((string)$category['CategoryID']) ?>"
                        <?= (string)$categoryID === (string)$category['CategoryID'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['CategoryName']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <!-- IMAGE UPLOAD -->

            <label for="file">
                Image (JPG, PNG or WEBP, maximum 2 MB)
            </label>

            <input
                type="file"
                id="file"
                name="file"
                accept="image/jpeg,image/png,image/webp"
                style="width:100%; padding:12px; margin:10px 0;"
            >

            <p style="margin:5px 0 15px;">
                Leave this empty to keep the current image.
            </p>

            <label>Image Description</label>

            <input
                type="text"
                name="ImageAlt"
                value="<?= htmlspecialchars($imageAlt) ?>"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

            <label>Course Level</label>

            <select
                name="Level"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

                <option value="">Select Level</option>

                <option value="Beginner"
                    <?= $level === 'Beginner' ? 'selected' : '' ?>>
                    Beginner
                </option>

                <option value="Intermediate"
                    <?= $level === 'Intermediate' ? 'selected' : '' ?>>
                    Intermediate
                </option>

                <option value="Advanced"
                    <?= $level === 'Advanced' ? 'selected' : '' ?>>
                    Advanced
                </option>

            </select>

            <label>Duration (Weeks)</label>

            <input
                type="number"
                name="Length"
                min="1"
                value="<?= htmlspecialchars((string)$length) ?>"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

            <button type="submit" class="primary-btn">
                Update Course
            </button>

            <a href="index.php" style="margin-left:15px;">
                Cancel
            </a>

        </form>

    </main>

</body>

</html>
