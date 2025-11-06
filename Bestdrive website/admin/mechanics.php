<?php
/**
 * Admin Mechanics Management
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Mechanics Management';

$action = $_GET['action'] ?? 'list';
$mechanicId = (int)($_GET['id'] ?? 0);

// Handle mechanic actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $name = sanitize($_POST['name'] ?? '');
        $specialization = sanitize($_POST['specialization'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $status = sanitize($_POST['status'] ?? 'active');
        
        $errors = [];
        if (empty($name)) $errors[] = 'Name is required';
        if (!empty($email) && !isValidEmail($email)) $errors[] = 'Invalid email';
        
        if (empty($errors)) {
            try {
                if ($action === 'create') {
                    Database::execute(
                        "INSERT INTO mechanics (name, specialization, phone, email, status) 
                         VALUES (?, ?, ?, ?, ?)",
                        [$name, $specialization, $phone, $email, $status]
                    );
                    $mechanicId = Database::lastInsertId();
                    logAudit('mechanic_created', 'mechanic', $mechanicId, "Mechanic created: $name");
                    setFlashMessage('success', 'Mechanic created successfully');
                    redirect('/admin/mechanics.php');
                } else {
                    Database::execute(
                        "UPDATE mechanics SET name = ?, specialization = ?, phone = ?, email = ?, status = ? 
                         WHERE id = ?",
                        [$name, $specialization, $phone, $email, $status, $mechanicId]
                    );
                    logAudit('mechanic_updated', 'mechanic', $mechanicId, "Mechanic updated: $name");
                    setFlashMessage('success', 'Mechanic updated successfully');
                    redirect('/admin/mechanics.php?action=edit&id=' . $mechanicId);
                }
            } catch (Exception $e) {
                setFlashMessage('error', 'Error saving mechanic: ' . $e->getMessage());
            }
        } else {
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
    
    if ($action === 'delete') {
        $mechanic = Database::fetchOne("SELECT name FROM mechanics WHERE id = ?", [$mechanicId]);
        Database::execute("DELETE FROM mechanics WHERE id = ?", [$mechanicId]);
        logAudit('mechanic_deleted', 'mechanic', $mechanicId, "Mechanic deleted: " . ($mechanic['name'] ?? ''));
        setFlashMessage('success', 'Mechanic deleted successfully');
        redirect('/admin/mechanics.php');
    }
}

// Get mechanic for edit
$mechanic = null;

if ($action === 'edit' && $mechanicId) {
    $mechanic = Database::fetchOne("SELECT * FROM mechanics WHERE id = ?", [$mechanicId]);
    if (!$mechanic) {
        setFlashMessage('error', 'Mechanic not found');
        redirect('/admin/mechanics.php');
    }
}

// Get mechanics list
$mechanics = Database::fetchAll(
    "SELECT m.*, 
            (SELECT COUNT(*) FROM appointments WHERE mechanic_id = m.id) as appointment_count
     FROM mechanics m
     ORDER BY m.name"
);

include __DIR__ . '/header.php';
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <h2><?php echo $action === 'create' ? 'Add Mechanic' : 'Edit Mechanic'; ?></h2>
    
    <form method="POST" action="/admin/mechanics.php" class="mt-4">
        <?php echo CSRF::field(); ?>
        <input type="hidden" name="action" value="<?php echo $action; ?>">
        <?php if ($action === 'edit'): ?>
            <input type="hidden" name="mechanic_id" value="<?php echo $mechanicId; ?>">
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" class="form-control" 
                               value="<?php echo h($mechanic['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Specialization</label>
                        <input type="text" name="specialization" class="form-control" 
                               value="<?php echo h($mechanic['specialization'] ?? ''); ?>" 
                               placeholder="e.g., Engine & Transmission">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-control" 
                               value="<?php echo h($mechanic['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo h($mechanic['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo ($mechanic['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($mechanic['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Save Mechanic</button>
                <a href="/admin/mechanics.php" class="btn btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
    
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Mechanics</h2>
        <a href="/admin/mechanics.php?action=create" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Mechanic
        </a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Specialization</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Appointments</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mechanics as $mech): ?>
                            <tr>
                                <td><?php echo h($mech['name']); ?></td>
                                <td><?php echo h($mech['specialization'] ?? 'N/A'); ?></td>
                                <td><?php echo h($mech['phone'] ?? 'N/A'); ?></td>
                                <td><?php echo h($mech['email'] ?? 'N/A'); ?></td>
                                <td><?php echo $mech['appointment_count']; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $mech['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($mech['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/admin/mechanics.php?action=edit&id=<?php echo $mech['id']; ?>" 
                                       class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="/admin/mechanics.php" class="d-inline" 
                                          onsubmit="return confirm('Delete this mechanic?')">
                                        <?php echo CSRF::field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="mechanic_id" value="<?php echo $mech['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
