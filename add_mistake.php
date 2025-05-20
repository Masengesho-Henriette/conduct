<?php
session_start();
require_once 'db_connect.php';

// Restrict access to admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');
    $marks_deducted = trim($_POST['marks_deducted'] ?? '');

    // Validate inputs
    if (empty($description)) {
        $errors[] = 'Mistake description is required.';
    } elseif (empty($marks_deducted)) {
        $errors[] = 'Marks deducted is required.';
    } elseif (!is_numeric($marks_deducted) || $marks_deducted <= 0 || floor($marks_deducted) != $marks_deducted) {
        $errors[] = 'Marks deducted must be a positive integer.';
    } else {
        // Check if description is unique
        $stmt = $conn->prepare("SELECT id FROM mistakes WHERE description = ?");
        $stmt->bind_param("s", $description);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'This mistake description already exists.';
        }
        $stmt->close();

        if (empty($errors)) {
            try {
                // Insert mistake
                $stmt = $conn->prepare("INSERT INTO mistakes (description, marks_deducted) VALUES (?, ?)");
                $stmt->bind_param("si", $description, $marks_deducted);
                $stmt->execute();
                $stmt->close();

                $success = 'Mistake added successfully.';
            } catch (Exception $e) {
                $errors[] = 'Error adding mistake: ' . $e->getMessage();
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
            <h1>Add New Mistake</h1>

            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="success">
                    <p><?php echo htmlspecialchars($success); ?> <a href="index.php">Back to Students</a></p>
                </div>
            <?php else: ?>
                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label for="description">Mistake Description:</label>
                        <input type="text" name="description" id="description" required placeholder="e.g., Late Arrival">
                    </div>
                    <div class="form-group">
                        <label for="marks_deducted">Marks Deducted:</label>
                        <input type="number" name="marks_deducted" id="marks_deducted" required min="1" step="1" placeholder="e.g., 5">
                    </div>
                    <button type="submit" class="btn btn-primary">Add Mistake</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>
