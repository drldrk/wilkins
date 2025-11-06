<?php
/**
 * Admin Settings
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Settings';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $settings = [
        'site_name' => sanitize($_POST['site_name'] ?? ''),
        'currency' => sanitize($_POST['currency'] ?? 'USD'),
        'shipping_cost' => (float)($_POST['shipping_cost'] ?? 0),
        'free_shipping_threshold' => (float)($_POST['free_shipping_threshold'] ?? 0),
        'email_notifications' => isset($_POST['email_notifications']) ? '1' : '0',
        'appointment_duration' => (int)($_POST['appointment_duration'] ?? 60),
        'working_hours_start' => sanitize($_POST['working_hours_start'] ?? '08:00'),
        'working_hours_end' => sanitize($_POST['working_hours_end'] ?? '17:00')
    ];
    
    foreach ($settings as $key => $value) {
        Database::execute(
            "INSERT INTO settings (`key`, `value`) VALUES (?, ?) 
             ON DUPLICATE KEY UPDATE `value` = ?",
            [$key, $value, $value]
        );
    }
    
    logAudit('settings_updated', 'settings', null, 'Settings updated');
    setFlashMessage('success', 'Settings updated successfully');
    redirect('/admin/settings.php');
}

// Get current settings
$currentSettings = [];
$settingsData = Database::fetchAll("SELECT `key`, `value` FROM settings");
foreach ($settingsData as $setting) {
    $currentSettings[$setting['key']] = $setting['value'];
}

include __DIR__ . '/header.php';
?>

<h2>Settings</h2>

<form method="POST" action="/admin/settings.php" class="mt-4">
    <?php echo CSRF::field(); ?>
    
    <div class="card mb-3">
        <div class="card-header">General Settings</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Site Name</label>
                    <input type="text" name="site_name" class="form-control" 
                           value="<?php echo h($currentSettings['site_name'] ?? SITE_NAME); ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Currency</label>
                    <select name="currency" class="form-select">
                        <option value="USD" <?php echo ($currentSettings['currency'] ?? 'USD') === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                        <option value="EUR" <?php echo ($currentSettings['currency'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
                        <option value="GBP" <?php echo ($currentSettings['currency'] ?? '') === 'GBP' ? 'selected' : ''; ?>>GBP (£)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-3">
        <div class="card-header">Shipping Settings</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Shipping Cost</label>
                    <input type="number" name="shipping_cost" class="form-control" 
                           value="<?php echo $currentSettings['shipping_cost'] ?? 10.00; ?>" 
                           step="0.01" min="0">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Free Shipping Threshold</label>
                    <input type="number" name="free_shipping_threshold" class="form-control" 
                           value="<?php echo $currentSettings['free_shipping_threshold'] ?? 100.00; ?>" 
                           step="0.01" min="0">
                    <small class="text-muted">Orders above this amount get free shipping</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-3">
        <div class="card-header">Appointment Settings</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Appointment Duration (minutes)</label>
                    <input type="number" name="appointment_duration" class="form-control" 
                           value="<?php echo $currentSettings['appointment_duration'] ?? 60; ?>" 
                           min="15" step="15">
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Working Hours Start</label>
                    <input type="time" name="working_hours_start" class="form-control" 
                           value="<?php echo h($currentSettings['working_hours_start'] ?? '08:00'); ?>">
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Working Hours End</label>
                    <input type="time" name="working_hours_end" class="form-control" 
                           value="<?php echo h($currentSettings['working_hours_end'] ?? '17:00'); ?>">
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-3">
        <div class="card-header">Email Settings</div>
        <div class="card-body">
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" 
                           value="1" <?php echo ($currentSettings['email_notifications'] ?? '1') === '1' ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="email_notifications">
                        Enable Email Notifications
                    </label>
                </div>
                <small class="text-muted">Send email notifications for orders and appointments</small>
            </div>
        </div>
    </div>
    
    <button type="submit" class="btn btn-primary">Save Settings</button>
</form>

<?php include __DIR__ . '/footer.php'; ?>
