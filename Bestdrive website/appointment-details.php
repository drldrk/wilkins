<?php
/**
 * Appointment Details Page (for customers)
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();

$pageTitle = 'Appointment Details';

$appointmentId = (int)($_GET['id'] ?? 0);

if (!$appointmentId) {
    redirect('account.php?tab=appointments');
}

// Get appointment - ensure it belongs to current user or user is admin
$appointment = Database::fetchOne(
    "SELECT a.*, u.name as customer_name, m.name as mechanic_name
     FROM appointments a
     JOIN users u ON a.user_id = u.id
     LEFT JOIN mechanics m ON a.mechanic_id = m.id
     WHERE a.id = ? AND (a.user_id = ? OR ? = 1)",
    [$appointmentId, Auth::getUserId(), Auth::isAdmin() ? 1 : 0]
);

if (!$appointment) {
    setFlashMessage('error', 'Appointment not found');
    redirect('account.php?tab=appointments');
}

include __DIR__ . '/templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Appointment Details</h2>
            <a href="<?php echo url('account.php?tab=appointments'); ?>" class="btn btn-secondary">Back to Appointments</a>
        </div>
        
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><?php echo h($appointment['service_type']); ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6>Vehicle Information</h6>
                        <p><strong>Make:</strong> <?php echo h($appointment['vehicle_make']); ?></p>
                        <p><strong>Model:</strong> <?php echo h($appointment['vehicle_model']); ?></p>
                        <?php if ($appointment['vehicle_year']): ?>
                            <p><strong>Year:</strong> <?php echo h($appointment['vehicle_year']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <h6>Appointment Information</h6>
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
                        <p><strong>Mechanic:</strong> <?php echo h($appointment['mechanic_name'] ?? 'To be assigned'); ?></p>
                    </div>
                </div>
                
                <?php if ($appointment['notes']): ?>
                    <div class="mb-3">
                        <h6>Notes</h6>
                        <p><?php echo nl2br(h($appointment['notes'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="alert alert-info">
                    <strong>Note:</strong> If you need to make changes to this appointment, please contact us.
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
