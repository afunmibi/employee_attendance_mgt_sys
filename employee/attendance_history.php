<?php
/**
 * Employee Attendance History
 */

$pageTitle = 'Attendance History';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$employeeId = $_SESSION['employee_id'] ?? null;

// Get filter parameters
$month = $_GET['month'] ?? date('Y-m');
$department = $_GET['department'] ?? '';

// Get attendance records
$query = "SELECT * FROM attendance WHERE employee_id = ? AND DATE_FORMAT(date, '%Y-%m') = ? ORDER BY date DESC";
$params = [$employeeId, $month];
$types = 'is';

$attendanceRecords = $db->select($query, $params, $types) ?? [];

// Calculate statistics
$stats = [
    'present' => 0,
    'absent' => 0,
    'late' => 0,
    'half-day' => 0,
    'on-leave' => 0,
    'total_hours' => 0
];

foreach ($attendanceRecords as $record) {
    switch ($record['status']) {
        case 'present':
            $stats['present']++;
            break;
        case 'late':
            $stats['late']++;
            break;
        case 'absent':
            $stats['absent']++;
            break;
        case 'half-day':
            $stats['half-day']++;
            break;
        case 'on-leave':
            $stats['on-leave']++;
            break;
    }
    $stats['total_hours'] += $record['work_hours'] ?? 0;
}
?>

<!-- Header Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1 fw-bold">Attendance History</h4>
                <p class="text-muted mb-0">View your attendance records for <?php echo date('F Y', strtotime($month . '-01')); ?></p>
            </div>
            <div>
                <input type="month" class="form-control" id="monthFilter" value="<?php echo $month; ?>" onchange="filterByMonth()">
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-4">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">On Time Arrivals</p>
                <h3 class="stat-value mb-0 text-success"><?php echo $stats['present']; ?></h3>
                <small class="text-muted">Regular attendance</small>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Late Arrivals</p>
                <h3 class="stat-value mb-0 text-warning"><?php echo $stats['late']; ?></h3>
                <small class="text-muted">Need improvement</small>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Total Hours Worked</p>
                <h3 class="stat-value mb-0" style="color: #4f46e5;"><?php echo number_format($stats['total_hours'], 1); ?></h3>
                <small class="text-muted">This month</small>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Absences</p>
                <h3 class="stat-value mb-0 text-danger"><?php echo $stats['absent']; ?></h3>
                <small class="text-muted">This month</small>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Half Days</p>
                <h3 class="stat-value mb-0" style="color: #3b82f6;"><?php echo $stats['half-day']; ?></h3>
                <small class="text-muted">This month</small>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Leave Days</p>
                <h3 class="stat-value mb-0" style="color: #8b5cf6;"><?php echo $stats['on-leave']; ?></h3>
                <small class="text-muted">This month</small>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Table -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-table text-primary me-2"></i>Daily Records
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Date</th>
                                <th>Day</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Work Hours</th>
                                <th>Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attendanceRecords)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-3 d-block opacity-50"></i>
                                    <strong>No attendance records found</strong>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($attendanceRecords as $record): ?>
                                <tr>
                                    <td class="ps-3">
                                        <strong><?php echo formatDate($record['date'], 'd M'); ?></strong>
                                    </td>
                                    <td><small class="text-muted"><?php echo date('l', strtotime($record['date'])); ?></small></td>
                                    <td>
                                        <?php if ($record['check_in']): ?>
                                            <small><?php echo formatTime($record['check_in']); ?></small>
                                        <?php else: ?>
                                            <small class="text-muted">-</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['check_out']): ?>
                                            <small><?php echo formatTime($record['check_out']); ?></small>
                                        <?php else: ?>
                                            <small class="text-muted">-</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?php echo $record['work_hours'] ? number_format($record['work_hours'], 1) . ' h' : '-'; ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        $statusText = '';
                                        switch ($record['status']) {
                                            case 'present':
                                                $statusClass = 'bg-success-light text-success';
                                                $statusText = 'On Time';
                                                break;
                                            case 'late':
                                                $statusClass = 'bg-warning-light text-warning';
                                                $statusText = 'Late';
                                                break;
                                            case 'absent':
                                                $statusClass = 'bg-danger-light text-danger';
                                                $statusText = 'Absent';
                                                break;
                                            case 'half-day':
                                                $statusClass = 'bg-info-light text-info';
                                                $statusText = 'Half Day';
                                                break;
                                            case 'on-leave':
                                                $statusClass = 'bg-purple-light text-purple';
                                                $statusText = 'On Leave';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo $record['notes'] ? substr($record['notes'], 0, 20) . '...' : '-'; ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.bg-success-light { background-color: rgba(16, 185, 129, 0.1); }
.bg-warning-light { background-color: rgba(245, 158, 11, 0.1); }
.bg-danger-light { background-color: rgba(239, 68, 68, 0.1); }
.bg-info-light { background-color: rgba(59, 130, 246, 0.1); }
.bg-purple-light { background-color: rgba(139, 92, 246, 0.1); }
.text-success-light { color: #10b981; }
.text-warning-light { color: #f59e0b; }
.text-danger-light { color: #ef4444; }
.text-info-light { color: #3b82f6; }
.text-purple { color: #8b5cf6; }
</style>

<script>
function filterByMonth() {
    const month = document.getElementById('monthFilter').value;
    window.location.href = '?month=' + month;
}

// Initialize DataTable
$(document).ready(function() {
    $('table').DataTable({
        pageLength: 15,
        order: [[0, 'desc']],
        columnDefs: [
            { orderable: false, targets: -1 }
        ]
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
