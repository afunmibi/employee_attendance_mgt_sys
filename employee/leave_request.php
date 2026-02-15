<?php
/**
 * Employee Leave Request Page
 */

$pageTitle = 'Request Leave';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$employeeId = $_SESSION['employee_id'] ?? null;
$error = '';
$success = '';

// Handle leave request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request';
    } else {
        $leaveTypeId = (int)$_POST['leave_type_id'];
        $startDate = $_POST['start_date'];
        $endDate = $_POST['end_date'];
        $reason = Security::sanitize($_POST['reason']);
        
        // Validation
        if (empty($leaveTypeId) || empty($startDate) || empty($endDate) || empty($reason)) {
            $error = 'Please fill in all fields';
        } elseif ($startDate > $endDate) {
            $error = 'End date must be after start date';
        } elseif ($startDate < date('Y-m-d')) {
            $error = 'Cannot request leave for past dates';
        } else {
            // Calculate total days
            $totalDays = getWorkingDays($startDate, $endDate);
            
            // Check for overlapping requests
            $overlap = $db->fetchOne(
                "SELECT id FROM leave_requests 
                 WHERE employee_id = ? 
                 AND status != 'rejected' 
                 AND ((start_date <= ? AND end_date >= ?) 
                      OR (start_date <= ? AND end_date >= ?)
                      OR (start_date >= ? AND end_date <= ?))",
                [$employeeId, $endDate, $startDate, $endDate, $endDate, $startDate, $endDate],
                'issssss'
            );
            
            if ($overlap) {
                $error = 'You already have a leave request for these dates';
            } else {
                // Submit request
                $leaveId = $db->insert(
                    "INSERT INTO leave_requests (employee_id, leave_type_id, start_date, end_date, total_days, reason) VALUES (?, ?, ?, ?, ?, ?)",
                    [$employeeId, $leaveTypeId, $startDate, $endDate, $totalDays, $reason],
                    'iissis'
                );
                
                if ($leaveId) {
                    $success = 'Leave request submitted successfully';
                    
                    // Notify admins
                    $admins = $db->select("SELECT u.id FROM users u WHERE u.role IN ('admin', 'manager')");
                    foreach ($admins as $admin) {
                        // Insert notification (create notifications table if needed)
                    }
                } else {
                    $error = 'Failed to submit leave request';
                }
            }
        }
    }
}

// Get leave types
$leaveTypes = $db->select("SELECT id, name, max_days FROM leave_types WHERE is_paid = 1 ORDER BY name");

// Get my leave history
$myLeaves = $db->select(
    "SELECT lr.*, lt.name as leave_type_name
     FROM leave_requests lr
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     WHERE lr.employee_id = ?
     ORDER BY lr.created_at DESC",
    [$employeeId],
    'i'
);

// Calculate leave balance (simplified)
$leaveBalance = [];
foreach ($leaveTypes as $type) {
    $used = $db->fetchValue(
        "SELECT COALESCE(SUM(total_days), 0) FROM leave_requests 
         WHERE employee_id = ? AND leave_type_id = ? AND status = 'approved' AND YEAR(created_at) = YEAR(CURDATE())",
        [$employeeId, $type['id']],
        'ii'
    );
    
    $leaveBalance[$type['id']] = [
        'name' => $type['name'],
        'max' => $type['max_days'],
        'used' => $used,
        'remaining' => $type['max_days'] - $used
    ];
}
?>

<style>
    .leave-submit-banner {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: #fff;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 10px 24px rgba(234, 88, 12, 0.28);
    }
    .leave-submit-btn {
        background-color: #111827;
        border: 2px solid #111827;
        color: #fff;
        font-weight: 700;
        letter-spacing: 0.2px;
    }
    .leave-submit-btn:hover {
        background-color: #000;
        border-color: #000;
        color: #fff;
    }
    .leave-submit-btn:disabled {
        background-color: #6b7280;
        border-color: #6b7280;
        color: #fff;
        opacity: 0.9;
    }
</style>

<!-- Leave Balance Cards -->
<div class="row g-4 mb-4">
    <?php foreach ($leaveBalance as $balance): ?>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center">
                <h6 class="text-muted mb-2"><?php echo $balance['name']; ?></h6>
                <div class="row">
                    <div class="col-4">
                        <div class="text-success">
                            <h4 class="mb-0"><?php echo $balance['remaining']; ?></h4>
                            <small>Remaining</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="text-primary">
                            <h4 class="mb-0"><?php echo $balance['max']; ?></h4>
                            <small>Total</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="text-warning">
                            <h4 class="mb-0"><?php echo $balance['used']; ?></h4>
                            <small>Used</small>
                        </div>
                    </div>
                </div>
                <div class="progress mt-3" style="height: 8px;">
                    <div class="progress-bar bg-success" style="width: <?php echo ($balance['remaining'] / $balance['max']) * 100; ?>"></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Request Leave Form -->
<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-calendar-plus text-primary me-2"></i>Request Leave
                </h5>
                <button type="submit" form="leaveRequestForm" class="btn btn-primary btn-sm">
                    <i class="fas fa-paper-plane me-1"></i>Submit
                </button>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" data-validate id="leaveRequestForm">
                    <?php echo Security::csrfField(); ?>

                    <div class="leave-submit-banner d-flex justify-content-between align-items-center mb-3 p-3">
                        <span>
                            <i class="fas fa-info-circle me-1"></i>
                            Fill all required fields, then click <strong>Submit Request</strong>.
                        </span>
                        <button type="submit" class="btn leave-submit-btn btn-sm px-3" <?php echo empty($leaveTypes) ? 'disabled' : ''; ?>>
                            <i class="fas fa-paper-plane me-1"></i>Submit Request
                        </button>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Leave Type *</label>
                            <select name="leave_type_id" class="form-select" required>
                                <option value="">Select Type</option>
                                <?php foreach ($leaveTypes as $type): ?>
                                <option value="<?php echo $type['id']; ?>">
                                    <?php echo $type['name']; ?> (<?php echo $leaveBalance[$type['id']]['remaining']; ?> days remaining)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($leaveTypes)): ?>
                            <small class="text-danger d-block mt-2">
                                No leave types are configured. Please contact admin.
                            </small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Number of Days</label>
                            <input type="text" id="daysCount" class="form-control" readonly placeholder="Auto-calculated">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Start Date *</label>
                            <input type="date" name="start_date" class="form-control datepicker" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">End Date *</label>
                            <input type="date" name="end_date" class="form-control datepicker" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Reason *</label>
                            <textarea name="reason" class="form-control" rows="4" required placeholder="Please provide a reason for your leave request..."></textarea>
                        </div>
                        
                        <div class="col-12">
                            <div class="d-flex flex-column flex-md-row gap-2 align-items-md-center">
                                <button type="submit" class="btn leave-submit-btn px-4 py-2" <?php echo empty($leaveTypes) ? 'disabled' : ''; ?>>
                                    <i class="fas fa-paper-plane me-2"></i>Submit Request
                                </button>
                                <?php if (empty($leaveTypes)): ?>
                                <small class="text-danger">
                                    Submit is disabled because no leave types are configured.
                                </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Leave History -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-history text-info me-2"></i>Recent Requests
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($myLeaves)): ?>
                    <div class="list-group-item text-center py-4 text-muted">
                        <i class="fas fa-inbox fa-2x mb-2"></i>
                        <p class="mb-0">No leave requests yet</p>
                    </div>
                    <?php else: ?>
                        <?php foreach (array_slice($myLeaves, 0, 5) as $leave): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?php echo $leave['leave_type_name']; ?></h6>
                                    <small class="text-muted">
                                        <?php echo formatDate($leave['start_date']); ?> - <?php echo formatDate($leave['end_date']); ?>
                                    </small>
                                </div>
                                <?php echo getStatusBadge($leave['status']); ?>
                            </div>
                            <?php if ($leave['status'] === 'rejected' && $leave['rejection_reason']): ?>
                            <small class="text-danger d-block mt-1">
                                <i class="fas fa-info-circle"></i> <?php echo $leave['rejection_reason']; ?>
                            </small>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Calculate days when dates change
const startDateInput = document.querySelector('input[name="start_date"]');
const endDateInput = document.querySelector('input[name="end_date"]');
const daysCountInput = document.getElementById('daysCount');

function calculateDays() {
    const start = new Date(startDateInput.value);
    const end = new Date(endDateInput.value);
    
    if (start && end && start <= end) {
        let days = 0;
        let current = new Date(start);
        
        while (current <= end) {
            const dayOfWeek = current.getDay();
            if (dayOfWeek !== 0 && dayOfWeek !== 6) { // Exclude weekends
                days++;
            }
            current.setDate(current.getDate() + 1);
        }
        
        daysCountInput.value = days + ' working day' + (days !== 1 ? 's' : '');
    }
}

startDateInput?.addEventListener('change', calculateDays);
endDateInput?.addEventListener('change', calculateDays);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
