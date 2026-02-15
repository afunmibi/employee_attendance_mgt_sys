<?php
/**
 * Leave Management (Admin View)
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();
requireAnyRole(['admin', 'manager']);

$pageTitle = 'Leave Management';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$error = '';
$success = '';

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request';
    } else {
        $leaveId = (int)$_POST['leave_id'];
        $action = $_POST['leave_action']; // approve or reject
        $comment = Security::sanitize($_POST['comment'] ?? '');
        
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        $db->update(
            "UPDATE leave_requests SET status = ?, approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ?",
            [$status, getCurrentUserId(), $comment, $leaveId],
            'sisi'
        );
        
        // Get employee email for notification
        $leave = $db->fetchOne(
            "SELECT lr.*, e.email, e.first_name 
             FROM leave_requests lr
             JOIN employees e ON lr.employee_id = e.id
             WHERE lr.id = ?",
            [$leaveId],
            'i'
        );
        
        if ($leave) {
            // Send email notification
            $subject = "Leave Request " . ucfirst($status);
            $body = "
                <h2>Leave Request Update</h2>
                <p>Hello {$leave['first_name']},</p>
                <p>Your leave request from {$leave['start_date']} to {$leave['end_date']} has been <strong>$status</strong>.</p>
                " . ($comment ? "<p>Comment: $comment</p>" : "") . "
            ";
            sendEmail($leave['email'], $subject, $body);
        }
        
        logActivity(strtoupper($status), 'leave_request', $leaveId);
        $success = "Leave request $status successfully";
    }
}

// Get all leave requests with filters
$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? '';

$whereClause = "WHERE 1=1";
$params = [];

if ($statusFilter) {
    $whereClause .= " AND lr.status = ?";
    $params[] = $statusFilter;
}

if ($typeFilter) {
    $whereClause .= " AND lr.leave_type_id = ?";
    $params[] = $typeFilter;
}

$leaveRequests = $db->select(
    "SELECT lr.*, e.first_name, e.last_name, e.employee_code, e.email,
            lt.name as leave_type_name,
            CONCAT(a.first_name, ' ', a.last_name) as approved_by_name
     FROM leave_requests lr
     JOIN employees e ON lr.employee_id = e.id
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     LEFT JOIN users u ON lr.approved_by = u.id
     LEFT JOIN employees a ON u.employee_id = a.id
     $whereClause
     ORDER BY lr.created_at DESC",
    $params
);

$leaveTypes = $db->select("SELECT id, name FROM leave_types ORDER BY name");

// Get leave statistics
$stats = $db->select(
    "SELECT 
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected
     FROM leave_requests
     WHERE YEAR(created_at) = YEAR(CURDATE())"
)[0];
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Leave Management</h2>
        <p class="text-muted mb-0">Review and manage employee leave requests</p>
    </div>
</div>

<!-- Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <h3 class="mb-1"><?php echo $stats['pending']; ?></h3>
                <small>Pending Requests</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h3 class="mb-1"><?php echo $stats['approved']; ?></h3>
                <small>Approved This Year</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-danger text-white">
            <div class="card-body text-center">
                <h3 class="mb-1"><?php echo $stats['rejected']; ?></h3>
                <small>Rejected This Year</small>
            </div>
        </div>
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

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <?php foreach ($leaveTypes as $type): ?>
                    <option value="<?php echo $type['id']; ?>" <?php echo $typeFilter == $type['id'] ? 'selected' : ''; ?>>
                        <?php echo $type['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
                <a href="leave_management.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Leave Requests Table -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="leaveTable">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Leave Type</th>
                        <th>Duration</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Applied On</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leaveRequests as $request): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                                    <?php echo strtoupper(substr($request['first_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <div class="fw-bold"><?php echo $request['first_name'] . ' ' . $request['last_name']; ?></div>
                                    <small class="text-muted"><?php echo $request['employee_code']; ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo $request['leave_type_name']; ?></td>
                        <td>
                            <small>
                                <?php echo formatDate($request['start_date']); ?> -<br>
                                <?php echo formatDate($request['end_date']); ?>
                            </small>
                        </td>
                        <td><?php echo $request['total_days']; ?> days</td>
                        <td>
                            <span title="<?php echo $request['reason']; ?>">
                                <?php echo truncate($request['reason'], 30); ?>
                            </span>
                        </td>
                        <td><?php echo timeAgo($request['created_at']); ?></td>
                        <td><?php echo getStatusBadge($request['status']); ?></td>
                        <td>
                            <?php if ($request['status'] === 'pending'): ?>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-success" onclick="approveLeave(<?php echo $request['id']; ?>)">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="rejectLeave(<?php echo $request['id']; ?>)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <?php else: ?>
                            <span class="text-muted small">
                                By: <?php echo $request['approved_by_name'] ?? 'N/A'; ?>
                            </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Approve/Reject Modals -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo Security::csrfField(); ?>
                <input type="hidden" name="leave_id" id="approve_leave_id">
                <input type="hidden" name="leave_action" value="approve">
                
                <div class="modal-header">
                    <h5 class="modal-title">Approve Leave Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to approve this leave request?</p>
                    <div class="mb-3">
                        <label class="form-label">Comment (Optional)</label>
                        <textarea name="comment" class="form-control" rows="3" placeholder="Add a comment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-2"></i>Approve
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo Security::csrfField(); ?>
                <input type="hidden" name="leave_id" id="reject_leave_id">
                <input type="hidden" name="leave_action" value="reject">
                
                <div class="modal-header">
                    <h5 class="modal-title">Reject Leave Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to reject this leave request?</p>
                    <div class="mb-3">
                        <label class="form-label">Reason for Rejection *</label>
                        <textarea name="comment" class="form-control" rows="3" required placeholder="Provide a reason..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times me-2"></i>Reject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveLeave(leaveId) {
    document.getElementById('approve_leave_id').value = leaveId;
    new bootstrap.Modal(document.getElementById('approveModal')).show();
}

function rejectLeave(leaveId) {
    document.getElementById('reject_leave_id').value = leaveId;
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

$(document).ready(function() {
    $('#leaveTable').DataTable({
        pageLength: 25,
        order: [[5, 'desc']]
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>