<?php
// ... PHP logic (unchanged) from your existing code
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
           
            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>First Name</th>
                            <th>Second Name</th>
                            <th>Class</th>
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
                                <td><?php echo htmlspecialchars($student['class']); ?></td>
                                <td><?php echo htmlspecialchars($student['marks']); ?></td>
                                <td>
                                    <button class="action-dots btn btn-secondary"
                                            data-student-id-field="<?php echo htmlspecialchars($student['student_id']); ?>"
                                            data-student-name="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['second_name']); ?>">⋮</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Loading Spinner -->
            <div id="loadingSpinner" style="display:none;text-align:center;margin-top:1rem;">
                <div class="spinner"></div>
            </div>

            <!-- Overlay for Mobile -->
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

            <!-- Modal for Desktop -->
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
        </div>
    </div>
</div>
<script src="app.js"></script>
</body>
</html>
<?php $conn->close(); ?>
<style>
    
</style>
