<?php
/**
 * Mark Attendance (Admin Bulk)
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();
requireAnyRole(['admin', 'manager']);

$pageTitle = 'Mark Attendance';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$error = '';
$success = '';

$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Handle bulk attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request';
    } else {
        $attendanceData = $_POST['attendance'] ?? [];
        $date = $_POST['attendance_date'];
        
        $db->beginTransaction();
        
        try {
            foreach ($attendanceData as $employeeId => $data) {
                $status = $data['status'];
                $checkIn = !empty($data['check_in']) ? $data['check_in'] : null;
                $checkOut = !empty($data['check_out']) ? $data['check_out'] : null;
                $notes = Security::sanitize($data['notes'] ?? '');
                
                // Check if record exists
                $existing = $db->fetchOne(
                    "SELECT id FROM attendance WHERE employee_id = ? AND date = ?",
                    [$employeeId, $date],
                    'is'
                );
                
                if ($existing) {
                    // Update existing
                    $db->update(
                        "UPDATE attendance SET status = ?, check_in = ?, check_out = ?, notes = ?, marked_by = ? WHERE id = ?",
                        [$status, $checkIn, $checkOut, $notes, getCurrentUserId(), $existing['id']],
                        'ssssii'
                    );
                } else {
                    // Insert new
                    $db->insert(
                        "INSERT INTO attendance (employee_id, date, status, check_in, check_out, notes, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$employeeId, $date, $status, $checkIn, $checkOut, $notes, getCurrentUserId()],
                        'isssssi'
                    );
                }
            }
            
            $db->commit();
            $success = 'Attendance saved successfully for ' . formatDate($date);
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error saving attendance: ' . $e->getMessage();
        }
    }
}

// Get all active employees with their attendance for selected date
$employees = $db->select(
    "SELECT e.id, e.employee_code, e.first_name, e.last_name, e.profile_picture,
            d.name as department_name,
            a.id as attendance_id, a.status, a.check_in, a.check_out, a.notes
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
     WHERE e.status = 'active'
     ORDER BY d.name, e.first_name",
    [$selectedDate],
    's'
);

// Get departments for filtering
$departments = $db->select("SELECT id, name FROM departments ORDER BY name");
?>

<style>
.attendance-card {
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.attendance-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.attendance-card.status-present {
    border-color: #10b981;
    background: linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%);
}

.attendance-card.status-absent {
    border-color: #ef4444;
    background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%);
}

.attendance-card.status-late {
    border-color: #f59e0b;
    background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
}

.attendance-card.status-half-day {
    border-color: #3b82f6;
    background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
}

.attendance-card.status-on-leave {
    border-color: #8b5cf6;
    background: linear-gradient(135deg, #f5f3ff 0%, #ffffff 100%);
}

.status-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid #e5e7eb;
    background: white;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.status-btn:hover {
    transform: scale(1.1);
}

.status-btn.active {
    border-color: transparent;
    color: white;
}

.status-btn.active[data-status="present"] { background: #10b981; }
.status-btn.active[data-status="absent"] { background: #ef4444; }
.status-btn.active[data-status="late"] { background: #f59e0b; }
.status-btn.active[data-status="half-day"] { background: #3b82f6; }
.status-btn.active[data-status="on-leave"] { background: #8b5cf6; }

.time-display {
    font-family: 'Courier New', monospace;
    font-size: 1.2rem;
    font-weight: bold;
    color: #4b5563;
}
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Mark Attendance</h2>
        <p class="text-muted mb-0">Select date and mark attendance for all employees</p>
    </div>
    <div class="time-display" id="clock">
        <?php echo date('h:i:s A'); ?>
    </div>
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

<!-- Date Selector -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-md-4">
                <label class="form-label fw-bold">Select Date</label>
                <input type="date" name="date" class="form-control form-control-lg" 
                       value="<?php echo $selectedDate; ?>" 
                       max="<?php echo date('Y-m-d'); ?>"
                       onchange="this.form.submit()">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Department Filter</label>
                <select class="form-select form-select-lg" id="deptFilter">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['name']; ?>"><?php echo $dept['name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 text-end">
                <label class="form-label d-block">&nbsp;</label>
                <button type="button" class="btn btn-outline-secondary" onclick="markAllPresent()">
                    <i class="fas fa-check-double me-2"></i>Mark All Present
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Attendance Grid -->
<form method="POST">
    <?php echo Security::csrfField(); ?>
    <input type="hidden" name="attendance_date" value="<?php echo $selectedDate; ?>">
    
    <div class="row g-4" id="attendanceGrid">
        <?php foreach ($employees as $employee): ?>
        <div class="col-lg-4 col-md-6 attendance-item" data-department="<?php echo $employee['department_name']; ?>">
            <div class="card attendance-card status-<?php echo $employee['status'] ?? 'pending'; ?> h-100" id="card_<?php echo $employee['id']; ?>">
                <div class="card-body">
                    <!-- Employee Info -->
                    <div class="d-flex align-items-center mb-3">
                        <img src="<?php echo APP_URL . ($employee['profile_picture'] ? '/assets/uploads/' . $employee['profile_picture'] : '/assets/images/default-avatar.png'); ?>" 
                             alt="" class="rounded-circle me-3" style="width: 50px; height: 50px; object-fit: cover;">
                        <div>
                            <h6 class="mb-0 fw-bold"><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></h6>
                            <small class="text-muted"><?php echo $employee['employee_code']; ?> | <?php echo $employee['department_name']; ?></small>
                        </div>
                    </div>
                    
                    <!-- Status Selection -->
                    <div class="d-flex justify-content-between mb-3">
                        <?php 
                        $statuses = ['present', 'absent', 'late', 'half-day', 'on-leave'];
                        $statusIcons = [
                            'present' => 'fa-check',
                            'absent' => 'fa-times',
                            'late' => 'fa-clock',
                            'half-day' => 'fa-adjust',
                            'on-leave' => 'fa-calendar'
                        ];
                        $currentStatus = $employee['status'] ?? '';
                        ?>
                        
                        <?php foreach ($statuses as $status): ?>
                        <button type="button" 
                                class="status-btn <?php echo $currentStatus === $status ? 'active' : ''; ?>" 
                                data-status="<?php echo $status; ?>"
                                data-employee="<?php echo $employee['id']; ?>"
                                onclick="setStatus(<?php echo $employee['id']; ?>, '<?php echo $status; ?>')"
                                title="<?php echo ucfirst(str_replace('-', ' ', $status)); ?>">
                            <i class="fas <?php echo $statusIcons[$status]; ?>"></i>
                        </button>
                        <?php endforeach; ?>
                        
                        <input type="hidden" name="attendance[<?php echo $employee['id']; ?>][status]" 
                               id="status_<?php echo $employee['id']; ?>" 
                               value="<?php echo $currentStatus; ?>">
                    </div>
                    
                    <!-- Time Inputs -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-muted">Check In</label>
                            <input type="time" 
                                   name="attendance[<?php echo $employee['id']; ?>][check_in]" 
                                   class="form-control form-control-sm"
                                   value="<?php echo $employee['check_in']; ?>"
                                   id="checkin_<?php echo $employee['id']; ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Check Out</label>
                            <input type="time" 
                                   name="attendance[<?php echo $employee['id']; ?>][check_out]" 
                                   class="form-control form-control-sm"
                                   value="<?php echo $employee['check_out']; ?>"
                                   id="checkout_<?php echo $employee['id']; ?>">
                        </div>
                    </div>
                    
                    <!-- Notes -->
                    <input type="text" 
                           name="attendance[<?php echo $employee['id']; ?>][notes]" 
                           class="form-control form-control-sm" 
                           placeholder="Notes (optional)"
                           value="<?php echo $employee['notes'] ?? ''; ?>">
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Submit Button -->
    <div class="sticky-bottom bg-white p-3 mt-4 shadow-lg rounded">
        <div class="d-flex justify-content-between align-items-center">
            <div class="text-muted">
                <span id="markedCount">0</span> of <?php echo count($employees); ?> employees marked
            </div>
            <div>
                <button type="reset" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" name="save_attendance" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Save Attendance
                </button>
            </div>
        </div>
    </div>
</form>

<script>
// Update clock
function updateClock() {
    const now = new Date();
    document.getElementById('clock').textContent = now.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
}
setInterval(updateClock, 1000);

// Set attendance status
function setStatus(employeeId, status) {
    const card = document.getElementById('card_' + employeeId);
    const input = document.getElementById('status_' + employeeId);
    const buttons = card.querySelectorAll('.status-btn');
    
    // Remove all status classes
    card.classList.remove('status-present', 'status-absent', 'status-late', 'status-half-day', 'status-on-leave');
    
    // Add new status class
    card.classList.add('status-' + status);
    
    // Update input
    input.value = status;
    
    // Update buttons
    buttons.forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.status === status) {
            btn.classList.add('active');
        }
    });
    
    // Auto-set times based on status
    const checkIn = document.getElementById('checkin_' + employeeId);
    const checkOut = document.getElementById('checkout_' + employeeId);
    
    if (status === 'present' && !checkIn.value) {
        checkIn.value = '09:00';
        checkOut.value = '17:00';
    } else if (status === 'absent' || status === 'on-leave') {
        checkIn.value = '';
        checkOut.value = '';
    } else if (status === 'half-day' && !checkIn.value) {
        checkIn.value = '09:00';
        checkOut.value = '13:00';
    } else if (status === 'late' && !checkIn.value) {
        checkIn.value = '09:30';
        checkOut.value = '17:30';
    }
    
    updateMarkedCount();
}

// Mark all as present
function markAllPresent() {
    Swal.fire({
        title: 'Mark all as present?',
        text: 'This will mark all visible employees as present for today.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, mark all'
    }).then((result) => {
        if (result.isConfirmed) {
            document.querySelectorAll('.attendance-item:not([style*="display: none"])').forEach(item => {
                const employeeId = item.querySelector('.status-btn').dataset.employee;
                setStatus(employeeId, 'present');
            });
            
            Swal.fire('Done!', 'All employees marked as present.', 'success');
        }
    });
}

// Filter by department
document.getElementById('deptFilter').addEventListener('change', function() {
    const dept = this.value;
    document.querySelectorAll('.attendance-item').forEach(item => {
        if (!dept || item.dataset.department === dept) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
    updateMarkedCount();
});

// Update marked count
function updateMarkedCount() {
    const marked = document.querySelectorAll('input[name^="attendance["][name$="[status]"]').length;
    const withStatus = document.querySelectorAll('input[name^="attendance["][name$="[status]"][value]:not([value=""])').length;
    document.getElementById('markedCount').textContent = withStatus;
}

// Initialize
updateMarkedCount();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>