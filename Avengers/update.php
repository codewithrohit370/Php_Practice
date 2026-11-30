
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/connection.php';

// 1. Check login
if (empty($_SESSION['user_id'])) {
    header("Location: Avengers.php");
    exit();
}

// 2. Verify admin role from database
$userId = (int) $_SESSION['user_id'];

$stmt = mysqli_prepare(
    $check,
    "SELECT account_role FROM authentication WHERE user_id = ? LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit("Database error.");
}

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Only admin allowed
if (!$user || $user['account_role'] !== 'admin') {
    header("Location: member-dashboard.php");
    exit();
}

// 3. Validate member ID
if (
    !isset($_GET['id']) ||
    !ctype_digit($_GET['id']) ||
    (int)$_GET['id'] < 1
) {
    exit("Invalid member ID.");
}

$memberId = (int) $_GET['id'];

// 4. CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// 5. Fetch member using prepared statement
$stmt = mysqli_prepare(
    $check,
    "SELECT * FROM member WHERE Member_ID = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $memberId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$row) {
    http_response_code(404);
    exit("Member not found.");
}

// 6. Update member
if (isset($_POST['submit'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        exit("Invalid request.");
    }

    $name = trim($_POST['Mamber_name'] ?? '');
    $game_name = trim($_POST['Game_name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT);
    $post = trim($_POST['Post'] ?? '');

    $allowedRoles = [
        'Rusher',
        'Sniper',
        'Secondary Rusher',
        'Nader',
        'All Rounder'
    ];

    $allowedPosts = [
        'Leader',
        'Acting Leader',
        'Officer',
        'Member'
    ];

    if (
        $name === '' ||
        $game_name === '' ||
        !in_array($role, $allowedRoles, true) ||
        $age === false ||
        $age < 1 ||
        !in_array($post, $allowedPosts, true)
    ) {
        $message = "Please enter valid details.";
    } else {

        $query = "UPDATE member
                  SET Member_name = ?,
                      Game_name = ?,
                      Role = ?,
                      Age = ?,
                      Guild_Post = ?
                  WHERE Member_ID = ?";

        $stmt = mysqli_prepare($check, $query);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssisi",
                $name,
                $game_name,
                $role,
                $age,
                $post,
                $memberId
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                header("Location: Admin.php");
                exit();
            } else {
                $message = "Update failed.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $message = "Database query error.";
        }
    }

    // Keep submitted values visible if validation fails
    $row['Member_name'] = $name;
    $row['Game_name'] = $game_name;
    $row['Role'] = $role;
    $row['Age'] = $_POST['age'] ?? '';
    $row['Guild_Post'] = $post;
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Guild Member</title>
    <link rel="stylesheet" href="style/Admin-panel CSS/update.css">
</head>

<body>

<div class="update-container">

    <h1>Update Guild Member</h1>

    <p class="subtitle">
        Manage and update your Avengers Guild member details.
    </p>

    <?php if ($message !== ''): ?>
        <p class="message"><?= e($message) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="form-group">
            <label>Member Name</label>
            <input type="text" name="Mamber_name"
                   value="<?= e($row['Member_name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Game Name</label>
            <input type="text" name="Game_name"
                   value="<?= e($row['Game_name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Role</label>
            <select name="role" required>
                <option value="">Select Role</option>
                <?php foreach (['Rusher','Sniper','Secondary Rusher','Nader','All Rounder'] as $r): ?>
                    <option value="<?= e($r) ?>"
                        <?= $row['Role'] === $r ? 'selected' : '' ?>>
                        <?= e($r) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Age</label>
            <input type="number" name="age" min="1"
                   value="<?= e($row['Age']) ?>" required>
        </div>

        <div class="form-group">
            <label>Guild Post</label>
            <select name="Post" required>
                <option value="">Select Post</option>
                <?php foreach (['Leader','Acting Leader','Officer','Member'] as $p): ?>
                    <option value="<?= e($p) ?>"
                        <?= $row['Guild_Post'] === $p ? 'selected' : '' ?>>
                        <?= e($p) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" name="submit">
                Update Member
            </button>

            <a href="Admin.php" class="back-btn">
                Back to Dashboard
            </a>
        </div>

    </form>

</div>

</body>
</html>
