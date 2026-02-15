<?php
/**
 * Employee Self Check-in/Check-out
 */

$pageTitle = 'Check In / Check Out';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$employeeId = $_SESSION['employee_id'] ?? null;
$error = '';
$success = '';

// Handle check-in/check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request';
    } else {
        $action = $_POST['check_action'] ?? '';
        $currentTime = date('H:i:s');
        $today = date('Y-m-d');
        
        // Check if already marked today
        $existing = $db->fetchOne(
            "SELECT * FROM attendance WHERE employee_id = ? AND date = ?",
            [$employeeId, $today],
            'is'
        );
        
        if ($action === 'checkin') {
            // Determine status based on time
            $officeStart = strtotime(OFFICE_START_TIME);
            $gracePeriod = $officeStart + (GRACE_PERIOD_MINUTES * 60);
            $checkInTime = strtotime($currentTime);
            
            $status = ($checkInTime > $gracePeriod) ? 'late' : 'present';
            
            if ($existing) {
                // Update check-in
                $db->update(
                    "UPDATE attendance SET check_in = ?, status = ? WHERE id = ?",
                    [$currentTime, $status, $existing['id']],
                    'ssi'
                );
            } else {
                // Insert new
                $db->insert(
                    "INSERT INTO attendance (employee_id, date, check_in, status) VALUES (?, ?, ?, ?)",
                    [$employeeId, $today, $currentTime, $status],
                    'isss'
                );
            }
            
            $success = 'Successfully checked in at ' . formatTime($currentTime);
            
        } elseif ($action === 'checkout') {
            if ($existing) {
                // Calculate work hours
                $workHours = calculateWorkHours($existing['check_in'], $currentTime);
                
                $db->update(
                    "UPDATE attendance SET check_out = ?, work_hours = ? WHERE id = ?",
                    [$currentTime, $workHours, $existing['id']],
                    'sdi'
                );
                
                $success = 'Successfully checked out at ' . formatTime($currentTime);
            } else {
                $error = 'You need to check in first';
            }
        }
    }
}

// Get today's attendance
$today = date('Y-m-d');
$todayAttendance = $db->fetchOne(
    "SELECT * FROM attendance WHERE employee_id = ? AND date = ?",
    [$employeeId, $today],
    'is'
);

// Get attendance history for calendar
$attendanceHistory = $db->select(
    "SELECT date, status, check_in, check_out FROM attendance 
     WHERE employee_id = ? AND date >= DATE_SUB(?, INTERVAL 3 MONTH)
     ORDER BY date DESC",
    [$employeeId, $today],
    'is'
);

// Format for calendar
$calendarEvents = [];
foreach ($attendanceHistory as $record) {
    $color = match($record['status']) {
        'present' => '#10b981',
        'absent' => '#ef4444',
        'late' => '#f59e0b',
        'half-day' => '#3b82f6',
        'on-leave' => '#8b5cf6',
        default => '#6b7280'
    };
    
    $calendarEvents[] = [
        'title' => ucfirst(str_replace('-', ' ', $record['status'])),
        'start' => $record['date'],
        'backgroundColor' => $color,
        'borderColor' => $color,
        'extendedProps' => [
            'check_in' => $record['check_in'],
            'check_out' => $record['check_out']
        ]
    ];
}
?>

<style>
.clock-container {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 20px;
    padding: 40px;
    color: white;
    text-align: center;
}

.clock-time {
    font-size: 4rem;
    font-weight: bold;
    font-family: 'Courier New', monospace;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.clock-date {
    font-size: 1.2rem;
    opacity: 0.9;
    margin-top: 10px;
}

.status-card {
    border-radius: 15px;
    padding: 30px;
    text-align: center;
    transition: transform 0.3s ease;
}

.status-card:hover {
    transform: translateY(-5px);
}

.btn-checkin {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none;
    padding: 15px 40px;
    font-size: 1.2rem;
    font-weight: bold;
    border-radius: 50px;
    transition: all 0.3s ease;
}

.btn-checkin:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
}

.btn-checkout {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    border: none;
    padding: 15px 40px;
    font-size: 1.2rem;
    font-weight: bold;
    border-radius: 50px;
    transition: all 0.3s ease;
}

.btn-checkout:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 30px rgba(239, 68, 68, 0.4);
}

.attendance-calendar {
    background: white;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}
</style>

<div class="row g-4">
    <!-- Clock and Check-in Section -->
    <div class="col-lg-5">
        <div class="clock-container mb-4">
            <div class="clock-time" id="clock">00:00:00</div>
            <div class="clock-date" id="date">Loading...</div>
        </div>
        
        <!-- Today's Status -->
        <div class="card shadow-sm mb-4">
            <div class="card-body text-center py-5">
                <?php if ($todayAttendance): ?>
                    <div class="mb-4">
                        <?php if ($todayAttendance['status'] === 'present'): ?>
                            <i class="fas fa-check-circle text-success fa-5x mb-3"></i>
                            <h4 class="text-success">You're Present Today!</h4>
                        <?php elseif ($todayAttendance['status'] === 'late'): ?>
                            <i class="fas fa-clock text-warning fa-5x mb-3"></i>
                            <h4 class="text-warning">You're Late Today</h4>
                        <?php elseif ($todayAttendance['status'] === 'absent'): ?>
                            <i class="fas fa-times-circle text-danger fa-5x mb-3"></i>
                            <h4 class="text-danger">Marked as Absent</h4>
                        <?php else: ?>
                            <i class="fas fa-info-circle text-info fa-5x mb-3"></i>
                            <h4 class="text-info">Status: <?php echo ucfirst($todayAttendance['status']); ?></h4>
                        <?php endif; ?>
                    </div>
                    
                    <div class="row text-center mb-4">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block">Check In</small>
                                <strong class="fs-4"><?php echo $todayAttendance['check_in'] ? formatTime($todayAttendance['check_in']) : '--:--'; ?></strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block">Check Out</small>
                                <strong class="fs-4"><?php echo $todayAttendance['check_out'] ? formatTime($todayAttendance['check_out']) : '--:--'; ?></strong>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!$todayAttendance['check_out']): ?>
                    <form method="POST">
                        <?php echo Security::csrfField(); ?>
                        <input type="hidden" name="check_action" value="checkout">
                        <button type="submit" class="btn btn-checkout text-white">
                            <i class="fas fa-sign-out-alt me-2"></i>Check Out
                        </button>
                    </form>
                    <?php else: ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        You've completed your attendance for today!
                        <br>
                        <strong>Total Hours: <?php echo formatNumber($todayAttendance['work_hours']); ?> hrs</strong>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="mb-4">
                        <i class="fas fa-question-circle text-secondary fa-5x mb-3"></i>
                        <h4 class="text-secondary">Not Checked In Yet</h4>
                        <p class="text-muted">Office hours: <?php echo OFFICE_START_TIME; ?> - <?php echo OFFICE_END_TIME; ?></p>
                    </div>
                    
                    <form method="POST">
                        <?php echo Security::csrfField(); ?>
                        <input type="hidden" name="check_action" value="checkin">
                        <button type="submit" class="btn btn-checkin text-white">
                            <i class="fas fa-sign-in-alt me-2"></i>Check In Now
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="row g-3">
            <?php
            $currentMonth = date('Y-m');
            $monthlyStats = $db->select(
                "SELECT 
                    COUNT(CASE WHEN status IN ('present', 'late') THEN 1 END) as present_days,
                    COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
                    COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days,
                    SUM(work_hours) as total_hours
                 FROM attendance 
                 WHERE employee_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?",
                [$employeeId, $currentMonth],
                'is'
            )[0] ?? [];
            ?>
            
            <div class="col-6">
                <div class="card bg-success text-white text-center py-3">
                    <h3 class="mb-1"><?php echo $monthlyStats['present_days'] ?? 0; ?></h3>
                    <small>Present Days</small>
                </div>
            </div>
            <div class="col-6">
                <div class="card bg-danger text-white text-center py-3">
                    <h3 class="mb-1"><?php echo $monthlyStats['absent_days'] ?? 0; ?></h3>
                    <small>Absent Days</small>
                </div>
            </div>
            <div class="col-6">
                <div class="card bg-warning text-white text-center py-3">
                    <h3 class="mb-1"><?php echo $monthlyStats['late_days'] ?? 0; ?></h3>
                    <small>Late Days</small>
                </div>
            </div>
            <div class="col-6">
                <div class="card bg-info text-white text-center py-3">
                    <h3 class="mb-1"><?php echo formatNumber($monthlyStats['total_hours'] ?? 0); ?></h3>
                    <small>Total Hours</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Calendar Section -->
    <div class="col-lg-7">
        <div class="attendance-calendar h-100">
            <h5 class="fw-bold mb-4">
                <i class="fas fa-calendar-alt text-primary me-2"></i>
                Attendance History
            </h5>
            <div id="attendanceCalendar"></div>
        </div>
    </div>
</div>

<!-- Geolocation Modal -->
<div class="modal fade" id="locationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Location Captured</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Your location has been captured for verification:</p>
                <div id="locationInfo" class="bg-light p-3 rounded"></div>
            </div>
        </div>
    </div>
</div>

<script>
// Update clock
function updateClock() {
    const now = new Date();
    document.getElementById('clock').textContent = now.toLocaleTimeString('en-US', {
        hour12: false
    });
    document.getElementById('date').textContent = now.toLocaleDateString('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}
setInterval(updateClock, 1000);
updateClock();

// Initialize calendar
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('attendanceCalendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        events: <?php echo json_encode($calendarEvents); ?>,
        eventClick: function(info) {
            const props = info.event.extendedProps;
            Swal.fire({
                title: info.event.title,
                html: `
                    <strong>Date:</strong> ${info.event.start.toLocaleDateString()}<br>
                    <strong>Check In:</strong> ${props.check_in || 'N/A'}<br>
                    <strong>Check Out:</strong> ${props.check_out || 'N/A'}
                `,
                icon: 'info'
            });
        }
    });
    calendar.render();
});

// Capture geolocation (optional)
function captureLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const info = `
                    Latitude: ${position.coords.latitude}<br>
                    Longitude: ${position.coords.longitude}<br>
                    Accuracy: ${position.coords.accuracy} meters
                `;
                document.getElementById('locationInfo').innerHTML = info;
                
                // You can send this to server for verification
                console.log('Location captured:', position.coords);
            },
            function(error) {
                console.error('Geolocation error:', error);
            }
        );
    }
}

// Try to capture location on page load
captureLocation();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>