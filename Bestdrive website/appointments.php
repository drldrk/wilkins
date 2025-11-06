<?php
/**
 * Appointment Booking Page - Redesigned
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();

$pageTitle = 'Book Appointment';

// Get mechanics
$mechanics = Database::fetchAll(
    "SELECT * FROM mechanics WHERE status = 'active' ORDER BY name"
);

// Service types
$serviceTypes = [
    'Oil Change',
    'Brake Service',
    'Engine Repair',
    'Transmission Service',
    'Suspension Repair',
    'Electrical Service',
    'AC Service',
    'Tire Service',
    'General Inspection',
    'Other'
];

$selectedMechanic = null;
$selectedService = '';
$selectedDate = '';
$selectedTime = '';

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $serviceType = sanitize($_POST['service_type'] ?? '');
    $vehicleMake = sanitize($_POST['vehicle_make'] ?? '');
    $vehicleModel = sanitize($_POST['vehicle_model'] ?? '');
    $vehicleYear = sanitize($_POST['vehicle_year'] ?? '');
    $date = sanitize($_POST['date'] ?? '');
    $startTime = sanitize($_POST['start_time'] ?? '');
    $mechanicId = !empty($_POST['mechanic_id']) ? (int)$_POST['mechanic_id'] : null;
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validation
    $errors = [];
    if (empty($serviceType)) $errors[] = 'Service type is required';
    if (empty($vehicleMake)) $errors[] = 'Vehicle make is required';
    if (empty($vehicleModel)) $errors[] = 'Vehicle model is required';
    if (empty($date)) $errors[] = 'Date is required';
    if (empty($startTime)) $errors[] = 'Time is required';
    
    // Validate date is not in the past
    if ($date && strtotime($date) < strtotime('today')) {
        $errors[] = 'Appointment date cannot be in the past';
    }
    
    // Calculate end time (default 1 hour duration)
    $duration = 60; // minutes
    $settings = Database::fetchOne("SELECT value FROM settings WHERE `key` = 'appointment_duration'");
    if ($settings) {
        $duration = (int)$settings['value'];
    }
    
    $startDateTime = strtotime("$date $startTime");
    $endTime = date('H:i:s', $startDateTime + ($duration * 60));
    
    // Check for conflicts if mechanic is specified
    if ($mechanicId) {
        $conflict = Database::fetchOne(
            "SELECT id FROM appointments 
             WHERE mechanic_id = ? 
             AND date = ? 
             AND status != 'cancelled'
             AND (
                 (start_time <= ? AND end_time > ?)
                 OR (start_time < ? AND end_time >= ?)
             )",
            [
                $mechanicId,
                $date,
                $startTime, $startTime,
                $endTime, $endTime
            ]
        );
        
        if ($conflict) {
            $errors[] = 'Selected time slot is already booked for this mechanic';
        }
    } else {
        // Check general availability (max 2 appointments per time slot)
        $count = Database::fetchOne(
            "SELECT COUNT(*) as count FROM appointments 
             WHERE date = ? 
             AND status != 'cancelled'
             AND (
                 (start_time <= ? AND end_time > ?)
                 OR (start_time < ? AND end_time >= ?)
             )",
            [
                $date,
                $startTime, $startTime,
                $endTime, $endTime
            ]
        );
        
        if ($count && $count['count'] >= 2) {
            $errors[] = 'Selected time slot is full. Please choose another time.';
        }
    }
    
    if (empty($errors)) {
        try {
            Database::execute(
                "INSERT INTO appointments (user_id, mechanic_id, service_type, vehicle_make, vehicle_model, vehicle_year, date, start_time, end_time, status, notes) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)",
                [
                    Auth::getUserId(),
                    $mechanicId,
                    $serviceType,
                    $vehicleMake,
                    $vehicleModel,
                    $vehicleYear ?: null,
                    $date,
                    $startTime,
                    $endTime,
                    $notes
                ]
            );
            
            $appointmentId = Database::lastInsertId();
            
            // Send confirmation email
            try {
                require_once __DIR__ . '/includes/email.php';
                EmailService::sendAppointmentConfirmation($appointmentId);
            } catch (Exception $e) {
                error_log("Failed to send appointment confirmation email: " . $e->getMessage());
            }
            
            setFlashMessage('success', 'Appointment requested successfully! We will confirm it shortly.');
            redirect('account.php?tab=appointments');
        } catch (Exception $e) {
            setFlashMessage('error', 'Failed to book appointment. Please try again.');
        }
    } else {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Get selected values for form
$selectedMechanicId = $_POST['mechanic_id'] ?? $_GET['mechanic'] ?? '';
if ($selectedMechanicId) {
    $selectedMechanic = Database::fetchOne("SELECT * FROM mechanics WHERE id = ?", [$selectedMechanicId]);
}

$selectedService = $_POST['service_type'] ?? '';
$selectedDate = $_POST['date'] ?? '';
$selectedTime = $_POST['start_time'] ?? '';

include __DIR__ . '/templates/header.php';
?>

<div class="appointment-header">
    <h1 class="appointment-title">Book a Service Appointment</h1>
    <p class="appointment-subtitle">Schedule a service with our mechanics.</p>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Mechanic Selection -->
        <div class="mechanic-section">
            <h3 class="section-header">SELECT A MECHANIC | Choose from our available mechanics</h3>
            <div class="row g-3" id="mechanic-list">
                <?php foreach ($mechanics as $mechanic): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="mechanic-card <?php echo $selectedMechanicId == $mechanic['id'] ? 'selected' : ''; ?>" 
                             onclick="selectMechanic(<?php echo $mechanic['id']; ?>, '<?php echo h($mechanic['name']); ?>')">
                            <span class="availability-badge">Available</span>
                            <div class="mechanic-avatar">
                                <?php if ($mechanic['email']): ?>
                                    <i class="bi bi-person-circle" style="font-size: 4rem; color: white;"></i>
                                <?php else: ?>
                                    <i class="bi bi-tools" style="font-size: 3rem; color: white;"></i>
                                <?php endif; ?>
                            </div>
                            <div class="mechanic-name"><?php echo h($mechanic['name']); ?></div>
                            <div class="mechanic-specialty"><?php echo h($mechanic['specialization'] ?: 'Auto Specialist'); ?></div>
                            <div class="mechanic-exp">15yrs Exp.</div>
                            <div class="mechanic-rating">
                                <?php for ($i = 0; $i < 5; $i++): ?>
                                    <i class="bi bi-star-fill"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Service Details Form -->
        <div class="service-details-form">
            <h3 class="section-header mb-4">Service Details</h3>
            <form method="POST" action="<?php echo url('appointments.php'); ?>" id="appointment-form">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="mechanic_id" id="selected-mechanic-id" value="<?php echo $selectedMechanicId; ?>">
                
                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Service type</label>
                        <div class="form-field-icon">
                            <i class="bi bi-wrench"></i>
                            <select name="service_type" class="form-select" required>
                                <option value="">Select a service</option>
                                <?php foreach ($serviceTypes as $type): ?>
                                    <option value="<?php echo h($type); ?>" <?php echo $selectedService === $type ? 'selected' : ''; ?>>
                                        <?php echo h($type); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Appointment Date</label>
                        <div class="form-field-icon">
                            <i class="bi bi-calendar"></i>
                            <input type="date" name="date" class="form-control" 
                                   min="<?php echo date('Y-m-d'); ?>" 
                                   value="<?php echo h($selectedDate); ?>" 
                                   required 
                                   onchange="updateSummary()">
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Time Slot</label>
                        <div class="form-field-icon">
                            <i class="bi bi-clock"></i>
                            <input type="time" name="start_time" class="form-control" 
                                   value="<?php echo h($selectedTime); ?>" 
                                   required 
                                   onchange="updateSummary()">
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Vehicle Make</label>
                        <input type="text" name="vehicle_make" class="form-control" 
                               placeholder="e.g., Honda" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Vehicle Model</label>
                        <input type="text" name="vehicle_model" class="form-control" 
                               placeholder="e.g., Civic" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Vehicle Year</label>
                        <input type="text" name="vehicle_year" class="form-control" 
                               placeholder="e.g., 2020" maxlength="4">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Additional Notes (Optional)</label>
                    <textarea name="notes" class="form-control" rows="3" 
                              placeholder="Any specific concerns or requests"></textarea>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Appointment Summary Sidebar -->
    <div class="col-lg-4">
        <div class="appointment-summary">
            <h4 class="summary-title">Appointment Summary</h4>
            
            <div class="summary-field">
                <i class="bi bi-person"></i>
                <div class="summary-field-content">
                    <div class="summary-field-label">Mechanic</div>
                    <div class="summary-field-value" id="summary-mechanic">Not Selected</div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </div>
            
            <div class="summary-field">
                <i class="bi bi-wrench"></i>
                <div class="summary-field-content">
                    <div class="summary-field-label">Service</div>
                    <div class="summary-field-value" id="summary-service">Not Selected</div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </div>
            
            <div class="summary-field">
                <i class="bi bi-calendar"></i>
                <div class="summary-field-content">
                    <div class="summary-field-label">Date</div>
                    <div class="summary-field-value" id="summary-date">Not Selected</div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </div>
            
            <div class="summary-field">
                <i class="bi bi-clock"></i>
                <div class="summary-field-content">
                    <div class="summary-field-label">Time</div>
                    <div class="summary-field-value" id="summary-time">Not Selected</div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </div>
            
            <button type="button" class="summary-btn" onclick="document.getElementById('appointment-form').submit();">
                Confirm Payment
            </button>
        </div>
    </div>
</div>

<script>
let selectedMechanicName = '';

function selectMechanic(id, name) {
    selectedMechanicName = name;
    document.getElementById('selected-mechanic-id').value = id;
    
    // Update UI
    document.querySelectorAll('.mechanic-card').forEach(card => {
        card.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    
    updateSummary();
}

function updateSummary() {
    const mechanicId = document.getElementById('selected-mechanic-id').value;
    const service = document.querySelector('[name="service_type"]').value;
    const date = document.querySelector('[name="date"]').value;
    const time = document.querySelector('[name="start_time"]').value;
    
    document.getElementById('summary-mechanic').textContent = selectedMechanicName || 'Not Selected';
    document.getElementById('summary-service').textContent = service || 'Not Selected';
    document.getElementById('summary-date').textContent = date ? new Date(date).toLocaleDateString() : 'Not Selected';
    document.getElementById('summary-time').textContent = time || 'Not Selected';
}

// Initialize summary on page load
document.addEventListener('DOMContentLoaded', function() {
    updateSummary();
    
    // Watch for form changes
    document.querySelectorAll('[name="service_type"], [name="date"], [name="start_time"]').forEach(input => {
        input.addEventListener('change', updateSummary);
    });
});
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
