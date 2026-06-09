<?php
/**
 * Students Management Page
 * List students and manage their information
 */

require_once '../config/config.php';

$page_title = 'Students Management';

// Check authentication and authorization
if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

if (!$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('dashboard.php', ['error' => 'Unauthorized access']));
    exit;
}

try {
    // Fetch all students
    $query = "SELECT student_id, registration_number, first_name, last_name, email,
                     phone, course, academic_year, date_of_birth, is_active
              FROM students
              WHERE is_active = 1
              ORDER BY created_at DESC";
    
    $students = $db->query($query);
    
} catch (Exception $e) {
    error_log('Students list error: ' . $e->getMessage());
    $error = 'Error loading students';
}

include '../includes/header.php';
?>

    <?php $show_add_student_modal = isset($_GET['error']) && !isset($_GET['edit_student']); ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Students Management</h1>
        <a href="#addStudentModal" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Student
        </a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php echo SecurityHelper::sanitizeOutput($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?php echo SecurityHelper::sanitizeOutput($_GET['error']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <?php if (!empty($students)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Registration #</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Course</th>
                                <th>Year</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo SecurityHelper::sanitizeOutput($student['registration_number']); ?></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($student['email']); ?></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($student['phone']); ?></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($student['course']); ?></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($student['academic_year']); ?></td>
                                <td>
                                    <a href="#editStudentModal<?php echo (int)$student['student_id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" action="../actions/delete_student.php" class="d-inline" onsubmit="return confirm('Are you sure?')">
                                        <?php echo renderPortalField(); ?>
                                        <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                                        <input type="hidden" name="student_id" value="<?php echo (int)$student['student_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center">No students found. <a href="#addStudentModal">Add one now</a></p>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($students as $student): ?>
        <div id="editStudentModal<?php echo (int)$student['student_id']; ?>" class="modal<?php echo (isset($_GET['edit_student']) && (int)$_GET['edit_student'] === (int)$student['student_id']) ? ' active' : ''; ?>">
            <div class="modal-content">
                <h2>Edit Student</h2>

                <form method="POST" action="../actions/update_student.php" class="form">
                    <?php echo renderPortalField(); ?>
                    <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                    <input type="hidden" name="student_id" value="<?php echo (int)$student['student_id']; ?>">

                    <div class="form-group">
                        <label>Registration Number</label>
                        <input type="text" name="registration_number" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($student['registration_number']); ?>">
                    </div>

                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label>First Name</label>
                                <input type="text" name="first_name" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($student['first_name']); ?>">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label>Last Name</label>
                                <input type="text" name="last_name" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($student['last_name']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($student['email']); ?>">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="tel" name="phone" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($student['phone']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label>Course</label>
                                <input type="text" name="course" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($student['course']); ?>">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label>Academic Year</label>
                                <input type="text" name="academic_year" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($student['academic_year']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" required value="<?php echo !empty($student['date_of_birth']) ? SecurityHelper::sanitizeOutput($student['date_of_birth']) : ''; ?>">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="is_active" class="form-select" required>
                                    <option value="1" <?php echo (int)$student['is_active'] === 1 ? 'selected' : ''; ?>>Active</option>
                                    <option value="0" <?php echo (int)$student['is_active'] === 0 ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Add Student Modal Form -->
    <div id="addStudentModal" class="modal<?php echo $show_add_student_modal ? ' active' : ''; ?>">
        <div class="modal-content">
            <h2>Add New Student</h2>
            
            <form method="POST" action="../actions/add_student.php" class="form">
                <?php echo renderPortalField(); ?>
                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                <div class="form-group">
                    <label>Registration Number</label>
                    <input type="text" name="registration_number" class="form-control" required>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="tel" name="phone" class="form-control" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Course</label>
                            <input type="text" name="course" class="form-control" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Academic Year</label>
                            <input type="text" name="academic_year" class="form-control" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Create Student</button>
                </div>
            </form>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>
