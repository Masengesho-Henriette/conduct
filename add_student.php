<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $second_name = trim($_POST['second_name'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $parent_name = trim($_POST['parent_name'] ?? '');
    $parent_contact = trim($_POST['parent_contact'] ?? '');
    $class = trim($_POST['class'] ?? '');

    if (empty($first_name) || empty($second_name) || empty($student_id) || empty($parent_name) || empty($parent_contact) || empty($class)) {
        $errors[] = 'All fields are required.';
    } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $parent_contact)) {
        $errors[] = 'Invalid parent contact number.';
    } else {
        // Check if student_id is unique
        $stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
        $stmt->bind_param("s", $student_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Student ID already exists.';
        }
        $stmt->close();

        if (empty($errors)) {
            $conn->begin_transaction();
            try {
                // Insert student
                $stmt = $conn->prepare("INSERT INTO students (first_name, second_name, student_id, parent_name, parent_contact, class, marks) VALUES (?, ?, ?, ?, ?, ?, 40)");
                $stmt->bind_param("ssssss", $first_name, $second_name, $student_id, $parent_name, $parent_contact, $class);
                $stmt->execute();
                $stmt->close();

                // Insert class assignment for the logged-in user
                $user_id = $_SESSION['user_id'];
                $stmt = $conn->prepare("INSERT INTO classes (user_id, class) VALUES (?, ?) ON DUPLICATE KEY UPDATE class = class");
                $stmt->bind_param("is", $user_id, $class);
                $stmt->execute();
                $stmt->close();

                $conn->commit();
                $success = 'Student added successfully.';
            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = 'Error adding student: ' . $e->getMessage();
            }
        }
    }
}
?>

<?php require_once 'header.php'; ?>
<div class="layout">
    <?php include_once 'sidebar.php'; ?>
    <div class="main-content">
        <div class="container">
            <h2>Add New Student</h2>
            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="success">
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>
            <form method="POST" class="form-grid">
                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type="text" name="first_name" id="first_name" required>
                </div>
                <div class="form-group">
                    <label for="second_name">Second Name:</label>
                    <input type="text" name="second_name" id="second_name" required>
                </div>
                <div class="form-group">
                    <label for="student_id">Student ID:</label>
                    <input type="text" name="student_id" id="student_id" required>
                </div>
                <div class="form-group">
                    <label for="parent_name">Parent Name:</label>
                    <input type="text" name="parent_name" id="parent_name" required>
                </div>
                <div class="form-group">
                    <label for="parent_contact">Parent Contact:</label>
                    <input type="text" name="parent_contact" id="parent_contact" required>
                </div>
                <div class="form-group">
                    <label for="class">Class:</label>
                    <input type="text" name="class" id="class" required>
                </div>
                <button type="submit" class="btn btn-primary">Add Student</button>
            </form>
            <a href="index.php" class="btn btn-secondary">Back to Students</a>
        </div>
    </div>
</div>
<script src="app.js"></script>
</body>
</html>
<?php $conn->close(); ?>