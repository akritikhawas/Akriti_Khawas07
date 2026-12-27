
<?php

require __DIR__ . '/connect.php';

$categoryStmt = $pdo->prepare(
    'SELECT CategoryID, CategoryName
     FROM Category
     ORDER BY CategoryID'
);

$categoryStmt->execute();
$categories = $categoryStmt->fetchAll();

$errors = [];

$courseTitle = '';
$description = '';
$imageAlt = '';
$level = '';
$length = '';
$categoryID = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get form values
    $courseTitle = trim($_POST['CourseTitle'] ?? '');
    $description = trim($_POST['Description'] ?? '');
    $categoryID = trim($_POST['CategoryID'] ?? '');
    $imageAlt = trim($_POST['ImageAlt'] ?? '');
    $level = trim($_POST['Level'] ?? '');
    $length = trim($_POST['Length'] ?? '');

    // Validate course title
    if ($courseTitle === '') {
        $errors[] = 'Course title is required.';
    }

    // Validate description
    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    // Validate category
    $validCategoryIDs = array_map(
        'strval',
        array_column($categories, 'CategoryID')
    );

    if (!in_array($categoryID, $validCategoryIDs, true)) {
        $errors[] = 'Please select a valid category.';
    }

    // Validate image description
    if ($imageAlt === '') {
        $errors[] = 'Image description is required.';
    }

    // Validate course level
    if (!in_array(
        $level,
        ['Beginner', 'Intermediate', 'Advanced'],
        true
    )) {
        $errors[] = 'Select a valid course level.';
    }

    // Validate duration
    if (
        filter_var($length, FILTER_VALIDATE_INT) === false ||
        (int)$length < 1
    ) {
        $errors[] = 'Enter a valid course duration.';
    }

    // Secure image upload
    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $imageURL = null;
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

                $imageURL = 'uploads/' . $imageFile;

            } else {

                $errors[] = 'The image could not be saved.';
                $imageFile = null;
                $imagePath = null;
            }
        }
    }

    // Insert course into database
    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                'INSERT INTO Course
                (
                    CategoryID,
                    CourseTitle,
                    Description,
                    ImageURL,
                    ImageAlt,
                    `Level`,
                    `Length`
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                (int)$categoryID,
                $courseTitle,
                $description,
                $imageURL,
                $imageAlt,
                $level,
                (int)$length
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            // Remove uploaded image if database insert fails
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());

            $errors[] = 'The course could not be saved. Please try again.';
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

    <title>Add Course | Learnora</title>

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

                <h2>Add a New Course</h2>

                <p>
                    Enter the details of your new learning course.
                </p>

            </div>

        </div>

        <?php if (!empty($errors)): ?>

            <div style="color: red; margin-bottom: 20px;">

                <?php foreach ($errors as $error): ?>

                    <p>
                        <?= htmlspecialchars($error) ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <form method="POST"
              action="add.php"
              enctype="multipart/form-data"
              style="max-width: 750px;">

            <!-- COURSE TITLE -->

            <label>Course Title</label>

            <input
                type="text"
                name="CourseTitle"
                value="<?= htmlspecialchars($courseTitle) ?>"
                placeholder="Enter course title"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

            <label>Description</label>

            <textarea
                name="Description"
                placeholder="Enter course description"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            ><?= htmlspecialchars($description) ?></textarea>

            <label>Choose Category</label>

            <select
                name="CategoryID"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

                <option value="">
                    Select a Category
                </option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= htmlspecialchars((string)$category['CategoryID']) ?>"
                        <?= $categoryID == $category['CategoryID'] ? 'selected' : '' ?>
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

            <label>Image Description</label>

            <input
                type="text"
                name="ImageAlt"
                value="<?= htmlspecialchars($imageAlt) ?>"
                placeholder="Describe the course image"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

            <label>Course Level</label>

            <select
                name="Level"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

                <option value="">
                    Select Level
                </option>

                <option
                    value="Beginner"
                    <?= $level === 'Beginner' ? 'selected' : '' ?>
                >
                    Beginner
                </option>

                <option
                    value="Intermediate"
                    <?= $level === 'Intermediate' ? 'selected' : '' ?>
                >
                    Intermediate
                </option>

                <option
                    value="Advanced"
                    <?= $level === 'Advanced' ? 'selected' : '' ?>
                >
                    Advanced
                </option>

            </select>

            <label>Duration (Weeks)</label>

            <input
                type="number"
                name="Length"
                min="1"
                value="<?= htmlspecialchars($length) ?>"
                placeholder="Enter duration in weeks"
                required
                style="width:100%; padding:12px; margin:10px 0;"
            >

            <button
                type="submit"
                class="primary-btn"
            >
                Add Course
            </button>

        </form>

    </main>

</body>

</html>


