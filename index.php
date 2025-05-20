<?php
session_start();
require_once 'db_connect.php';

// Restrict access to logged-in users
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$role = $_SESSION['role'] ?? 'staff';

// Handle AJAX request for student mistakes
if (isset($_GET['action']) && $_GET['action'] === 'get_mistakes' && isset($_GET['student_id'])) {
    $student_id = $_GET['student_id'];
    $stmt = $conn->prepare("SELECT id, first_name, second_name, marks, student_id FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $student_result = $stmt->get_result();
    if ($student = $student_result->fetch_assoc()) {
        $student['name'] = $student['first_name'] . ' ' . $student['second_name'];
        $stmt->close();

        $stmt = $conn->prepare("SELECT sm.id, m.description, m.marks_deducted, sm.date_assigned
                                FROM student_mistakes sm
                                JOIN mistakes m ON sm.mistake_id = m.id
                                WHERE sm.student_id = ? AND sm.status = 1");
        $stmt->bind_param("i", $student['id']);
        $stmt->execute();
        $mistakes_result = $stmt->get_result();
        $mistakes = $mistakes_result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        header('Content-Type: application/json');
        echo json_encode(['student' => $student, 'mistakes' => $mistakes]);
        $conn->close();
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Student not found for ID: ' . htmlspecialchars($student_id)]);
        $stmt->close();
        $conn->close();
        exit;
    }
}

// Handle form submissions
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    if (isset($_POST['action'])) {
        // Edit student
        if ($_POST['action'] === 'edit_student') {
            $id = $_POST['student_id'];
            $first_name = trim($_POST['first_name']);
            $second_name = trim($_POST['second_name']);
            $student_id = trim($_POST['student_id']);
            $parent_name = trim($_POST['parent_name']);
            $parent_contact = trim($_POST['parent_contact']);
            $class = strtoupper(trim($_POST['class']));
            
            if (empty($first_name) || empty($second_name) || empty($student_id) || empty($parent_name) || empty($parent_contact) || empty($class)) {
                $errors[] = 'All fields are required.';
            } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $parent_contact)) {
                $errors[] = 'Invalid parent contact number.';
            } elseif (!preg_match('/^[SL][1-6][A-Z]{1,3}$/', $class)) {
                $errors[] = 'Invalid class format. Use S1A–S6Z or L3A–L6Z (e.g., S1A, L4SOD).';
            } else {
                // Check if student_id is unique (excluding current student)
                $stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ? AND id != ?");
                $stmt->bind_param("si", $student_id, $id);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) {
                    $errors[] = 'Student ID already exists.';
                }
                $stmt->close();

                if (empty($errors)) {
                    $conn->begin_transaction();
                    try {
                        // Update student
                        $stmt = $conn->prepare("UPDATE students SET first_name = ?, second_name = ?, student_id = ?, parent_name = ?, parent_contact = ?, class = ? WHERE id = ?");
                        $stmt->bind_param("ssssssi", $first_name, $second_name, $student_id, $parent_name, $parent_contact, $class, $id);
                        $stmt->execute();
                        if ($stmt->affected_rows === 0) {
                            $errors[] = 'Student not found or no changes made';
                        }
                        $stmt->close();

                        // Check if class exists, insert if not
                        $stmt = $conn->prepare("SELECT id FROM classes WHERE class = ?");
                        $stmt->bind_param("s", $class);
                        $stmt->execute();
                        $class_exists = $stmt->get_result()->num_rows > 0;
                        $stmt->close();

                        if (!$class_exists) {
                            $user_id = $_SESSION['user_id'];
                            $stmt = $conn->prepare("INSERT INTO classes (class, user_id) VALUES (?, ?)");
                            $stmt->bind_param("si", $class, $user_id);
                            $stmt->execute();
                            $stmt->close();
                        }

                        $conn->commit();
                        $success = 'Student updated successfully';
                    } catch (Exception $e) {
                        $conn->rollback();
                        $errors[] = 'Error updating student: ' . $e->getMessage();
                    }
                }
            }
        }

        // Delete student
        if ($_POST['action'] === 'delete_student') {
            $id = $_POST['student_id'];
            $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $success = 'Student deleted successfully';
                } else {
                    $errors[] = 'Student not found';
                }
            } else {
                $errors[] = 'Error deleting student: ' . $conn->error;
            }
            $stmt->close();
        }

        // Assign mistake
        if ($_POST['action'] === 'assign_mistake') {
            $student_id_field = trim($_POST['student_id'] ?? '');
            $mistake_id = trim($_POST['mistake_id'] ?? '');
            if (empty($student_id_field)) {
                $errors[] = 'Student ID is required';
            } elseif (empty($mistake_id)) {
                $errors[] = 'Please select a mistake';
            } else {
                error_log("Assign mistake: student_id=$student_id_field, mistake_id=$mistake_id");

                // Get student details using student_id
                $stmt = $conn->prepare("SELECT id, marks FROM students WHERE student_id = ?");
                $stmt->bind_param("s", $student_id_field);
                $stmt->execute();
                $student_result = $stmt->get_result();
                if ($student = $student_result->fetch_assoc()) {
                    $current_marks = $student['marks'];
                    $internal_student_id = $student['id'];
                    $stmt->close();

                    // Get mistake details
                    $stmt = $conn->prepare("SELECT marks_deducted FROM mistakes WHERE id = ?");
                    $stmt->bind_param("i", $mistake_id);
                    $stmt->execute();
                    $mistake_result = $stmt->get_result();
                    if ($mistake = $mistake_result->fetch_assoc()) {
                        $marks_deducted = $mistake['marks_deducted'];
                        $stmt->close();

                        // Check if student has enough marks
                        if ($current_marks < $marks_deducted) {
                            $errors[] = 'Insufficient marks to assign this mistake (Current: ' . $current_marks . ', Required: ' . $marks_deducted . ')';
                        } else {
                            // Update student marks and record mistake
                            $conn->begin_transaction();
                            try {
                                $stmt = $conn->prepare("UPDATE students SET marks = marks - ? WHERE student_id = ?");
                                $stmt->bind_param("is", $marks_deducted, $student_id_field);
                                $stmt->execute();
                                if ($stmt->affected_rows === 0) {
                                    throw new Exception('Student not found or no changes made for ID: ' . htmlspecialchars($student_id_field));
                                }
                                $stmt->close();

                                $stmt = $conn->prepare("INSERT INTO student_mistakes (student_id, mistake_id, date_assigned, status) VALUES (?, ?, NOW(), 1)");
                                $stmt->bind_param("ii", $internal_student_id, $mistake_id);
                                $stmt->execute();
                                $stmt->close();

                                $conn->commit();
                                $success = 'Mistake assigned and marks deducted successfully';
                            } catch (Exception $e) {
                                $conn->rollback();
                                $errors[] = 'Error assigning mistake: ' . $e->getMessage();
                            }
                        }
                    } else {
                        $errors[] = 'Mistake not found for ID: ' . htmlspecialchars($mistake_id);
                        $stmt->close();
                    }
                } else {
                    $errors[] = 'Student not found for ID: ' . htmlspecialchars($student_id_field);
                    $stmt->close();
                }
            }
        }

        // Remove mistake
        if ($_POST['action'] === 'remove_mistake') {
            $student_mistake_id = trim($_POST['student_mistake_id'] ?? '');
            $student_id_field = trim($_POST['student_id'] ?? '');
            if (empty($student_mistake_id) || empty($student_id_field)) {
                $errors[] = 'Mistake ID and Student ID are required';
            } else {
                error_log("Remove mistake: student_mistake_id=$student_mistake_id, student_id=$student_id_field");
                try {
                    $stmt = $conn->prepare("CALL RemoveMistake(?, ?)");
                    $stmt->bind_param("is", $student_mistake_id, $student_id_field);
                    $stmt->execute();
                    $stmt->close();
                    $success = 'Mistake removed and marks restored successfully';
                } catch (Exception $e) {
                    $errors[] = 'Error removing mistake: ' . $conn->error;
                }
            }
        }
    }
}

// Fetch students, filter by class if provided
$class_filter = $_GET['class'] ?? '';
if ($class_filter) {
    $stmt = $conn->prepare("SELECT * FROM students WHERE class = ?");
    $stmt->bind_param("s", $class_filter);
    $stmt->execute();
    $students_result = $stmt->get_result();
    $students = $students_result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $students_result = $conn->query("SELECT * FROM students");
    $students = $students_result->fetch_all(MYSQLI_ASSOC);
}

// Fetch all mistakes
$mistakes_result = $conn->query("SELECT * FROM mistakes");
$mistakes = $mistakes_result->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once 'header.php'; ?>
<div class="layout">
    <?php include_once 'sidebar.php'; ?>
    <div class="main-content">
        <div class="container">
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

            <h2>Students<?php echo $class_filter ? ' - Class ' . htmlspecialchars($class_filter) : ''; ?></h2>
            <?php if ($role === 'admin'): ?>
                <div class="button-group">
                    <a href="add_student.php" class="btn btn-primary">Add New Student</a>
                    <a href="add_mistake.php" class="btn btn-primary">Add New Mistake</a>
                </div>
            <?php endif; ?>
            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>First Name</th>
                            <th>Second Name</th>
                            <th>Student ID</th>
                            <th>Class</th>
                            <th>Parent Name</th>
                            <th>Parent Contact</th>
                            <th>Marks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['id']); ?></td>
                                <td><?php echo htmlspecialchars($student['first_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['second_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['class']); ?></td>
                                <td><?php echo htmlspecialchars($student['parent_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['parent_contact']); ?></td>
                                <td><?php echo htmlspecialchars($student['marks']); ?></td>
                                <td>
                                    <?php if ($role === 'admin'): ?>
                                        <button class="action-dots btn btn-secondary" 
                                                data-student-id-field="<?php echo htmlspecialchars($student['student_id']); ?>"
                                                data-student-name="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['second_name']); ?>">⋮</button>
                                        <button class="edit-student btn btn-primary" 
                                                data-student-id="<?php echo $student['id']; ?>" 
                                                data-first-name="<?php echo htmlspecialchars($student['first_name']); ?>"
                                                data-second-name="<?php echo htmlspecialchars($student['second_name']); ?>"
                                                data-student-id-field="<?php echo htmlspecialchars($student['student_id']); ?>"
                                                data-parent-name="<?php echo htmlspecialchars($student['parent_name']); ?>"
                                                data-parent-contact="<?php echo htmlspecialchars($student['parent_contact']); ?>"
                                                data-class="<?php echo htmlspecialchars($student['class']); ?>"><i class="fa-solid fa-pen"></i></button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this student?');">
                                            <input type="hidden" name="action" value="delete_student">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <button class="action-dots btn btn-secondary" 
                                                data-student-id-field="<?php echo htmlspecialchars($student['student_id']); ?>"
                                                data-student-name="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['second_name']); ?>">⋮</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Overlay for Mobile (≤ 768px) -->
            <div class="overlay" id="mistakeOverlay">
                <div class="overlay-content">
                    <span class="close-overlay">×</span>
                    <h3 id="overlayStudentName"></h3>
                    <?php if ($role === 'admin'): ?>
                        <form method="POST" class="assign-mistake-form">
                            <input type="hidden" name="action" value="assign_mistake">
                            <input type="hidden" name="student_id" id="overlayStudentId">
                            <h4>Assign New Mistake</h4>
                            <select name="mistake_id" required>
                                <option value="">Select Mistake</option>
                                <?php foreach ($mistakes as $mistake): ?>
                                    <option value="<?php echo $mistake['id']; ?>">
                                        <?php echo htmlspecialchars($mistake['description']) . ' (-' . $mistake['marks_deducted'] . ' marks)'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary">Assign</button>
                        </form>
                    <?php endif; ?>
                    <h4>Current Mistakes</h4>
                    <ul class="current-mistakes" id="overlayMistakeList"></ul>
                </div>
            </div>

            <!-- Modal for PC (> 768px) -->
            <?php if ($role === 'admin' || $role === 'staff'): ?>
                <div id="assignMistakeModal" class="modal">
                    <div class="modal-content">
                        <span class="close-modal">×</span>
                        <h2 id="modalStudentName"></h2>
                        <?php if ($role === 'admin'): ?>
                            <form method="POST" class="form-grid assign-mistake-form">
                                <input type="hidden" name="action" value="assign_mistake">
                                <input type="hidden" name="student_id" id="modalStudentId">
                                <div class="form-group">
                                    <label for="mistakeSelect">Select Mistake:</label>
                                    <select name="mistake_id" id="mistakeSelect" required>
                                        <option value="">Select Mistake</option>
                                        <?php foreach ($mistakes as $mistake): ?>
                                            <option value="<?php echo $mistake['id']; ?>">
                                                <?php echo htmlspecialchars($mistake['description']) . ' (-' . $mistake['marks_deducted'] . ' marks)'; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary">Assign</button>
                            </form>
                        <?php endif; ?>
                        <h3>Current Mistakes</h3>
                        <ul class="current-mistakes" id="modalMistakeList"></ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Edit Student Modal -->
            <?php if ($role === 'admin'): ?>
                <div id="editModal" class="modal">
                    <div class="modal-content">
                        <span class="close">×</span>
                        <h2>Edit Student</h2>
                        <form method="POST" class="form-grid">
                            <input type="hidden" name="action" value="edit_student">
                            <input type="hidden" name="student_id" id="editStudentId">
                            <div class="form-group">
                                <label for="editFirstName">First Name:</label>
                                <input type="text" name="first_name" id="editFirstName" required>
                            </div>
                            <div class="form-group">
                                <label for="editSecondName">Second Name:</label>
                                <input type="text" name="second_name" id="editSecondName" required>
                            </div>
                            <div class="form-group">
                                <label for="editStudentIdField">Student ID:</label>
                                <input type="text" name="student_id" id="editStudentIdField" required>
                            </div>
                            <div class="form-group">
                                <label for="editParentName">Parent Name:</label>
                                <input type="text" name="parent_name" id="editParentName" required>
                            </div>
                            <div class="form-group">
                                <label for="editParentContact">Parent Contact:</label>
                                <input type="text" name="parent_contact" id="editParentContact" required>
                            </div>
                            <div class="form-group">
                                <label for="editClass">Class:</label>
                                <input type="text" name="class" id="editClass" required placeholder="e.g., S1A or L4SOD">
                            </div>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="app.js"></script>
</body>
</html>
<?php $conn->close(); ?>
<style>
    /* Reset default styles */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background-color: #f4f6f9;
        color: #333;
        line-height: 1.6;
         margin-top:-40%;
         
    }


    .user-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .user-info span {
        font-size: 1rem;
        font-weight: 500;
    }

    .btn {
        display: inline-block;
        padding: 8px 12px;
        border: none;
        border-radius: 4px;
        font-size: 0.9rem;
        cursor: pointer;
        transition: background-color 0.3s, transform 0.1s;
        text-align: center;
    }

    .btn-login {
        background-color: #3498db;
    }

    .btn-login:hover {
        background-color: #2980b9;
        transform: translateY(-1px);
    }

    .btn-register {
        background-color: #2ecc71;
    }

    .btn-register:hover {
        background-color: #27ae60;
        transform: translateY(-1px);
    }

    .btn-logout {
        background-color: #e74c3c;
    }

    .btn-logout:hover {
        background-color: #c0392b;
        transform: translateY(-1px);
    }

    /* Layout for Sidebar and Main Content */
    .layout {
        display: flex;
        min-height: calc(100vh - 60px);
        margin-top: 60px; /* Offset for fixed header */
    }


    /* Main content container */
    .main-content {
        flex: 1;
        padding: 20px;
        margin-left: 20%;
        max-width: calc(1200px - 250px);
        margin-top: -6%;
    }

    .container {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }

    /* Headings */
    h2 {
        color: #2c3e50;
        margin-bottom: 20px;
        font-size: 1.8rem;
    }

    h3 {
        color: #34495e;
        margin: 15px 0;
        font-size: 1.4rem;
    }

    h4 {
        color: #34495e;
        margin: 10px 0;
        font-size: 1.2rem;
    }

    /* Buttons */
    .btn-primary {
        background-color: #3498db;
        color: #fff;
    }

    .btn-primary:hover {
        background-color: #2980b9;
        transform: translateY(-1px);
    }

    .btn-secondary {
        background-color: #7f8c8d;
        color: #fff;
    }

    .btn-secondary:hover {
        background-color: #6d7273;
        transform: translateY(-1px);
    }

    .btn-danger {
        background-color: #e74c3c;
        color: #fff;
    }

    .btn-danger:hover {
        background-color: #c0392b;
        transform: translateY(-1px);
    }

    .button-group {
        margin-bottom: 20px;
    }

    .button-group .btn {
        margin-right: 10px;
    }

    /* Table styles */
    .table-wrapper {
        overflow-x: auto;
    }

    .student-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
    }

    .student-table th,
    .student-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #e0e0e0;
    }

    .student-table th {
        background-color: #3498db;
        color: #fff;
        font-weight: 600;
    }

    .student-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    .student-table tr:hover {
        background-color: #f1f3f5;
    }

    /* Actions column specific styles */
    .student-table td:last-child {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: nowrap;
        white-space: nowrap;
    }

    .student-table td:last-child form {
        display: inline-block;
    }

    /* Error and Success Messages */
    .error,
    .success {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 4px;
    }

    .error {
        background-color: #f8d7da;
        color: #721c24;
    }

    .success {
        background-color: #d4edda;
        color: #155724;
    }

    /* Modal styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: #fff;
        border-radius: 8px;
        padding: 20px;
        max-width: 500px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
        position: relative;
        animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .close,
    .close-modal,
    .close-overlay {
        position: absolute;
        top: 15px;
        right: 15px;
        font-size: 1.5rem;
        cursor: pointer;
        color: #7f8c8d;
    }

    .close:hover,
    .close-modal:hover,
    .close-overlay:hover {
        color: #34495e;
    }

    /* Form styles */
    .form-grid {
        display: grid;
        gap: 15px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        margin-bottom: 5px;
        color: #34495e;
        font-weight: 500;
    }

    .form-group input,
    .form-group select {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 0.9rem;
        transition: border-color 0.3s;
    }

    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #3498db;
        box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
    }

    /* Overlay for mobile */
    .overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.7);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }

    .overlay-content {
        background: #fff;
        border-radius: 8px;
        padding: 20px;
        width: 90%;
        max-width: 400px;
        max-height: 80vh;
        overflow-y: auto;
        position: relative;
        animation: slideIn 0.3s ease;
    }

    .assign-mistake-form select {
        width: 100%;
        margin-bottom: 15px;
    }

    .current-mistakes {
        list-style: none;
        margin-top: 10px;
    }

    .current-mistakes li {
        padding: 10px;
        border-bottom: 1px solid #e0e0e0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .current-mistakes li:last-child {
        border-bottom: none;
    }

    .current-mistakes .remove-mistake {
        color: #e74c3c;
        cursor: pointer;
        font-size: 0.9rem;
    }

    .current-mistakes .remove-mistake:hover {
        text-decoration: underline;
    }

    /* Responsive design */
    @media (max-width: 768px) {
        .container {
            padding: 15px;
        }

        .main-content {
            margin-left: 0;
            max-width: 100%;
        }

        .student-table th,
        .student-table td {
            padding: 8px;
            font-size: 0.85rem;
        }

        .student-table td:last-child {
            gap: 6px;
        }

        .btn {
            padding: 6px 10px;
            font-size: 0.85rem;
        }

        .modal-content {
            width: 95%;
            padding: 15px;
        }

        .form-grid {
            gap: 10px;
        }

        .sidebar {
            transform: translateX(-100%);
        }

        .sidebar-open .sidebar {
            transform: translateX(0);
        }
    }

    @media (max-width: 480px) {
        h2 {
            font-size: 1.5rem;
        }

        .button-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .button-group .btn {
            margin-right: 0;
            width: 100%;
        }

        .student-table th,
        .student-table td {
            font-size: 0.8rem;
        }

        .student-table td:last-child {
            gap: 4px;
        }

        .btn {
            padding: 5px 8px;
            font-size: 0.8rem;
        }
    }

    /* Accessibility */
    :focus {
        outline: 2px solid #3498db;
        outline-offset: 2px;
    }

    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        border: 0;
    }
</style>