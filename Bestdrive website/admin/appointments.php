<?php
/**
 * Admin Appointments Management
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Appointments Management';

$action = $_GET['action'] ?? 'list';
$appointmentId = (int)($_GET['id'] ?? 0);

// Get mechanics
$mechanics = Database::fetchAll("SELECT * FROM mechanics WHERE status = 'active' ORDER BY name");

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $status = sanitize($_POST['status'] ?? '');
        $mechanicId = !empty($_POST['mechanic_id']) ? (int)$_POST['mechanic_id'] : null;
        $appointmentId = (int)$_POST['appointment_id'] ?? 0;
        
        if ($appointmentId && in_array($status, ['pending', 'approved', 'completed', 'cancelled'])) {
            Database::execute(
                "UPDATE appointments SET status = ?, mechanic_id = ? WHERE id = ?",
                [$status, $mechanicId, $appointmentId]
            );
            
            $apt = Database::fetchOne("SELECT service_type FROM appointments WHERE id = ?", [$appointmentId]);
            logAudit('appointment_updated', 'appointment', $appointmentId, "Appointment status changed to $status");
            
            setFlashMessage('success', 'Appointment updated');
            redirect('/admin/appointments.php');
        }
    }
}

// Get appointments
$page = max(1, (int)($_GET['page'] ?? 1));
$statusFilter = sanitize($_GET['status'] ?? '');
$dateFilter = sanitize($_GET['date'] ?? '');

$where = [];
$params = [];

if ($statusFilter) {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
}

if ($dateFilter) {
    $where[] = "a.date = ?";
    $params[] = $dateFilter;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$totalAppointments = Database::fetchOne(
    "SELECT COUNT(*) as count FROM appointments a $whereClause",
    $params
)['count'] ?? 0;

$perPage = APPOINTMENTS_PER_PAGE;
$totalPages = ceil($totalAppointments / $perPage);
$offset = ($page - 1) * $perPage;

$appointments = Database::fetchAll(
    "SELECT a.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
            m.name as mechanic_name
     FROM appointments a
     JOIN users u ON a.user_id = u.id
     LEFT JOIN mechanics m ON a.mechanic_id = m.id
     $whereClause
     ORDER BY a.date DESC, a.start_time DESC
     LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset])
);

// Get appointment details if viewing
$appointment = null;

if ($action === 'view' && $appointmentId) {
    $appointment = Database::fetchOne(
        "SELECT a.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
                m.name as mechanic_name
         FROM appointments a
         JOIN users u ON a.user_id = u.id
         LEFT JOIN mechanics m ON a.mechanic_id = m.id
         WHERE a.id = ?",
        [$appointmentId]
    );
}

include __DIR__ . '/header.php';
?>

<?php if ($action === 'view' && $appointment): ?>
    <h2>Appointment Details</h2>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header">Customer Information</div>
                <div class="card-body">
                    <p><strong>Name:</strong> <?php echo h($appointment['customer_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo h($appointment['customer_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo h($appointment['customer_phone'] ?? 'N/A'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header">Appointment Information</div>
                <div class="card-body">
                    <p><strong>Service:</strong> <?php echo h($appointment['service_type']); ?></p>
                    <p><strong>Vehicle:</strong> <?php echo h($appointment['vehicle_make']); ?> <?php echo h($appointment['vehicle_model']); ?></p>
                    <?php if ($appointment['vehicle_year']): ?>
                        <p><strong>Year:</strong> <?php echo h($appointment['vehicle_year']); ?></p>
                    <?php endif; ?>
                    <p><strong>Date:</strong> <?php echo formatDate($appointment['date']); ?></p>
                    <p><strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['start_time'])); ?> - 
                                             <?php echo date('g:i A', strtotime($appointment['end_time'])); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?php 
                            echo $appointment['status'] === 'completed' ? 'success' : 
                                 ($appointment['status'] === 'cancelled' ? 'danger' : 
                                 ($appointment['status'] === 'approved' ? 'info' : 'warning')); 
                        ?>">
                            <?php echo ucfirst($appointment['status']); ?>
                        </span>
                    </p>
                    <p><strong>Mechanic:</strong> <?php echo h($appointment['mechanic_name'] ?? 'Not assigned'); ?></p>
                    <?php if ($appointment['notes']): ?>
                        <p><strong>Notes:</strong> <?php echo nl2br(h($appointment['notes'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Update Appointment</div>
        <div class="card-body">
            <form method="POST" action="/admin/appointments.php">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="pending" <?php echo $appointment['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $appointment['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="completed" <?php echo $appointment['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $appointment['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Assign Mechanic</label>
                        <select name="mechanic_id" class="form-select">
                            <option value="">Not Assigned</option>
                            <?php foreach ($mechanics as $mechanic): ?>
                                <option value="<?php echo $mechanic['id']; ?>" 
                                        <?php echo ($appointment['mechanic_id'] ?? '') == $mechanic['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($mechanic['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a href="/admin/appointments.php" class="btn btn-secondary ms-2">Back</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Appointments</h2>
        <div>
            <input type="date" id="dateFilter" class="form-control form-control-sm d-inline-block" 
                   style="width: auto;" value="<?php echo h($dateFilter); ?>"
                   onchange="window.location.href='/admin/appointments.php?date=' + this.value">
            <a href="/admin/appointments.php?status=pending" class="btn btn-sm btn-warning">Pending</a>
            <a href="/admin/appointments.php?status=approved" class="btn btn-sm btn-info">Approved</a>
            <a href="/admin/appointments.php" class="btn btn-sm btn-secondary">All</a>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Vehicle</th>
                            <th>Mechanic</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $apt): ?>
                            <tr>
                                <td><?php echo formatDate($apt['date']); ?></td>
                                <td><?php echo date('g:i A', strtotime($apt['start_time'])); ?></td>
                                <td><?php echo h($apt['customer_name']); ?></td>
                                <td><?php echo h($apt['service_type']); ?></td>
                                <td><?php echo h($apt['vehicle_make']); ?> <?php echo h($apt['vehicle_model']); ?></td>
                                <td><?php echo h($apt['mechanic_name'] ?? 'TBA'); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $apt['status'] === 'completed' ? 'success' : 
                                             ($apt['status'] === 'cancelled' ? 'danger' : 
                                             ($apt['status'] === 'approved' ? 'info' : 'warning')); 
                                    ?>">
                                        <?php echo ucfirst($apt['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/admin/appointments.php?action=view&id=<?php echo $apt['id']; ?>" 
                                       class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <?php 
                $queryParams = [];
                if ($statusFilter) $queryParams['status'] = $statusFilter;
                if ($dateFilter) $queryParams['date'] = $dateFilter;
                echo paginate($page, $totalPages, '/admin/appointments.php', $queryParams); 
                ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
