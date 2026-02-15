<?php
/**
 * Employee Management
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();
requireAnyRole(['admin', 'manager']);

$pageTitle = 'Employee Management';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request';
    } else {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add':
                // Add new employee
                $employeeCode = Security::sanitize($_POST['employee_code']);
                $firstName = Security::sanitize($_POST['first_name']);
                $lastName = Security::sanitize($_POST['last_name']);
                $email = Security::sanitize($_POST['email']);
                $phone = Security::sanitize($_POST['phone']);
                $departmentId = (int)$_POST['department_id'];
                $position = Security::sanitize($_POST['position']);
                $joinDate = $_POST['join_date'];
                
                // Check for duplicate email or employee code
                $existing = $db->fetchOne(
                    "SELECT id FROM employees WHERE email = ? OR employee_code = ?",
                    [$email, $employeeCode],
                    'ss'
                );
                
                if ($existing) {
                    $error = 'Employee with this email or code already exists';
                } else {
                    $employeeId = $db->insert(
                        "INSERT INTO employees (employee_code, first_name, last_name, email, phone, department_id, position, join_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                        [$employeeCode, $firstName, $lastName, $email, $phone, $departmentId, $position, $joinDate],
                        'sssssiss'
                    );
                    
                    if ($employeeId) {
                        // Create user account
                        $username = strtolower(str_replace(' ', '.', $firstName . '.' . $lastName));
                        $password = generatePassword();
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        
                        $db->insert(
                            "INSERT INTO users (employee_id, username, password_hash, role) VALUES (?, ?, ?, 'employee')",
                            [$employeeId, $username, $passwordHash],
                            'iss'
                        );
                        
                        // Handle profile picture upload
                        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                            $uploadResult = uploadFile($_FILES['profile_picture'], 'profiles', 'emp_' . $employeeId);
                            if ($uploadResult['success']) {
                                $db->update(
                                    "UPDATE employees SET profile_picture = ? WHERE id = ?",
                                    [$uploadResult['filename'], $employeeId],
                                    'si'
                                );
                            }
                        }
                        
                        logActivity('CREATE', 'employee', $employeeId);
                        $success = "Employee added successfully! Username: $username, Password: $password";
                    } else {
                        $error = 'Failed to add employee';
                    }
                }
                break;
                
            case 'update':
                $employeeId = (int)$_POST['employee_id'];
                $firstName = Security::sanitize($_POST['first_name']);
                $lastName = Security::sanitize($_POST['last_name']);
                $email = Security::sanitize($_POST['email']);
                $phone = Security::sanitize($_POST['phone']);
                $departmentId = (int)$_POST['department_id'];
                $position = Security::sanitize($_POST['position']);
                $status = Security::sanitize($_POST['status']);
                
                // Get old values for logging
                $oldData = $db->fetchOne("SELECT * FROM employees WHERE id = ?", [$employeeId], 'i');
                
                $result = $db->update(
                    "UPDATE employees SET first_name = ?, last_name = ?, email = ?, phone = ?, department_id = ?, position = ?, status = ? WHERE id = ?",
                    [$firstName, $lastName, $email, $phone, $departmentId, $position, $status, $employeeId],
                    'ssssissi'
                );
                
                if ($result !== false) {
                    // Handle profile picture upload
                    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                        $uploadResult = uploadFile($_FILES['profile_picture'], 'profiles', 'emp_' . $employeeId);
                        if ($uploadResult['success']) {
                            // Delete old picture
                            if ($oldData['profile_picture']) {
                                deleteFile($oldData['profile_picture']);
                            }
                            $db->update(
                                "UPDATE employees SET profile_picture = ? WHERE id = ?",
                                [$uploadResult['filename'], $employeeId],
                                'si'
                            );
                        }
                    }
                    
                    $newData = compact('firstName', 'lastName', 'email', 'phone', 'departmentId', 'position', 'status');
                    logActivity('UPDATE', 'employee', $employeeId, $oldData, $newData);
                    $success = 'Employee updated successfully';
                } else {
                    $error = 'Failed to update employee';
                }
                break;
                
            case 'delete':
                $employeeId = (int)$_POST['employee_id'];
                
                // Soft delete - set status to terminated
                $result = $db->update(
                    "UPDATE employees SET status = 'terminated' WHERE id = ?",
                    [$employeeId],
                    'i'
                );
                
                if ($result !== false) {
                    // Deactivate user account
                    $db->update(
                        "UPDATE users SET is_active = 0 WHERE employee_id = ?",
                        [$employeeId],
                        'i'
                    );
                    
                    logActivity('DELETE', 'employee', $employeeId);
                    $success = 'Employee removed successfully';
                } else {
                    $error = 'Failed to remove employee';
                }
                break;
        }
    }
}

// Get departments for dropdown
$departments = $db->select("SELECT id, name FROM departments ORDER BY name");

// Get employees
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;
$offset = ($page - 1) * $perPage;

$whereClause = "WHERE e.status != 'terminated'";
$params = [];

// Filters
if (!empty($_GET['department'])) {
    $whereClause .= " AND e.department_id = ?";
    $params[] = (int)$_GET['department'];
}

if (!empty($_GET['status'])) {
    $whereClause .= " AND e.status = ?";
    $params[] = $_GET['status'];
}

if (!empty($_GET['search'])) {
    $whereClause .= " AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.email LIKE ? OR e.employee_code LIKE ?)";
    $searchTerm = '%' . $_GET['search'] . '%';
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

// Get total count
$countSql = "SELECT COUNT(*) FROM employees e $whereClause";
$totalEmployees = $db->fetchValue($countSql, $params);

// Get employees with pagination
$sql = "SELECT e.*, d.name as department_name,
               (SELECT COUNT(*) FROM attendance a WHERE a.employee_id = e.id AND a.date = CURDATE()) as has_attendance_today
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        $whereClause
        ORDER BY e.created_at DESC
        LIMIT $perPage OFFSET $offset";

$employees = $db->select($sql, $params);

$pagination = paginate($totalEmployees, $page, $perPage);
?>

<!-- Header Actions -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Employee Management</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
        <i class="fas fa-plus me-2"></i>Add New Employee
    </button>
</div>

<!-- Alerts -->
<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search employees..." 
                       value="<?php echo $_GET['search'] ?? ''; ?>">
            </div>
            <div class="col-md-2">
                <select name="department" class="form-select">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>" 
                            <?php echo ($_GET['department'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                        <?php echo $dept['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo ($_GET['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($_GET['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
                <a href="employees.php" class="btn btn-outline-secondary">
                    <i class="fas fa-undo me-2"></i>Reset
                </a>
            </div>
            <div class="col-md-2 text-end">
                <button type="button" class="btn btn-success" onclick="exportToCSV()">
                    <i class="fas fa-download me-2"></i>Export
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Employees Table -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="employeesTable">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Code</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Join Date</th>
                        <th>Status</th>
                        <th>Today's Attendance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $employee): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="<?php echo $employee['profile_picture'] ? '/assets/uploads/' . $employee['profile_picture'] : '/assets/images/default-avatar.png'; ?>" 
                                     alt="" class="rounded-circle me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                <div>
                                    <div class="fw-bold"><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></div>
                                    <small class="text-muted"><?php echo $employee['email']; ?></small>
                                </div>
                            </div>
                        </td>
                        <td><code><?php echo $employee['employee_code']; ?></code></td>
                        <td><?php echo $employee['department_name'] ?? 'N/A'; ?></td>
                        <td><?php echo $employee['position']; ?></td>
                        <td><?php echo formatDate($employee['join_date']); ?></td>
                        <td><?php echo getStatusBadge($employee['status']); ?></td>
                        <td>
                            <?php if ($employee['has_attendance_today']): ?>
                                <span class="badge badge-success">Marked</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Not Marked</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary" onclick="editEmployee(<?php echo $employee['id']; ?>)" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-info" onclick="viewEmployee(<?php echo $employee['id']; ?>)" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteEmployee(<?php echo $employee['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white">
        <?php echo paginationLinks($pagination, 'employees.php'); ?>
    </div>
</div>

<!-- Add Employee Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <?php echo Security::csrfField(); ?>
                <input type="hidden" name="action" value="add">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employee Code *</label>
                            <input type="text" name="employee_code" class="form-control" required 
                                   placeholder="e.g., EMP001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Profile Picture</label>
                            <input type="file" name="profile_picture" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department *</label>
                            <select name="department_id" class="form-select" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo $dept['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Position *</label>
                            <input type="text" name="position" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Join Date *</label>
                            <input type="date" name="join_date" class="form-control" required>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Employee
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Employee Modal -->
<div class="modal fade" id="editEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <?php echo Security::csrfField(); ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="employee_id" id="edit_employee_id">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <!-- Same fields as add modal -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" id="edit_phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department *</label>
                            <select name="department_id" id="edit_department_id" class="form-select" required>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo $dept['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Position *</label>
                            <input type="text" name="position" id="edit_position" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status *</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Profile Picture</label>
                            <input type="file" name="profile_picture" class="form-control" accept="image/*">
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Employee
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#employeesTable').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
        language: {
            search: '<i class="fas fa-search"></i>',
            searchPlaceholder: 'Search employees...'
        }
    });
});

function editEmployee(employeeId) {
    fetch('<?php echo APP_URL; ?>/ajax/get_employee.php?id=' + employeeId)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_employee_id').value = data.id;
            document.getElementById('edit_first_name').value = data.first_name;
            document.getElementById('edit_last_name').value = data.last_name;
            document.getElementById('edit_email').value = data.email;
            document.getElementById('edit_phone').value = data.phone;
            document.getElementById('edit_department_id').value = data.department_id;
            document.getElementById('edit_position').value = data.position;
            document.getElementById('edit_status').value = data.status;
            
            new bootstrap.Modal(document.getElementById('editEmployeeModal')).show();
        });
}

function viewEmployee(employeeId) {
    window.location.href = 'employee_details.php?id=' + employeeId;
}

function deleteEmployee(employeeId) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This employee will be marked as terminated.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, remove employee'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <?php echo Security::csrfField(); ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="employee_id" value="${employeeId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function exportToCSV() {
    window.location.href = '<?php echo APP_URL; ?>/ajax/export_employees.php?' + new URLSearchParams(window.location.search);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>