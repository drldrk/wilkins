<?php
/**
 * Admin Audit Logs
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Audit Logs';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$actionFilter = sanitize($_GET['action'] ?? '');

$where = [];
$params = [];

if ($actionFilter) {
    $where[] = "al.action = ?";
    $params[] = $actionFilter;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$totalLogs = Database::fetchOne(
    "SELECT COUNT(*) as count FROM audit_logs al $whereClause",
    $params
)['count'] ?? 0;

$totalPages = ceil($totalLogs / $perPage);
$offset = ($page - 1) * $perPage;

$logs = Database::fetchAll(
    "SELECT al.*, u.name as admin_name 
     FROM audit_logs al
     JOIN users u ON al.admin_user_id = u.id
     $whereClause
     ORDER BY al.created_at DESC
     LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset])
);

// Get unique actions for filter
$actions = Database::fetchAll("SELECT DISTINCT action FROM audit_logs ORDER BY action");

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Audit Logs</h2>
    <div>
        <select class="form-select form-select-sm d-inline-block" style="width: auto;" 
                onchange="if(this.value) window.location.href='/admin/audit-logs.php?action=' + this.value; else window.location.href='/admin/audit-logs.php';">
            <option value="">All Actions</option>
            <?php foreach ($actions as $act): ?>
                <option value="<?php echo h($act['action']); ?>" 
                        <?php echo $actionFilter === $act['action'] ? 'selected' : ''; ?>>
                    <?php echo h(ucwords(str_replace('_', ' ', $act['action']))); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo formatDateTime($log['created_at']); ?></td>
                            <td><?php echo h($log['admin_name']); ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo h(ucwords(str_replace('_', ' ', $log['action']))); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($log['entity_type']): ?>
                                    <?php echo h(ucfirst($log['entity_type'])); ?>
                                    <?php if ($log['entity_id']): ?>
                                        #<?php echo $log['entity_id']; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?php echo h($log['details'] ?? '-'); ?></td>
                            <td><?php echo h($log['ip_address'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <?php 
            $queryParams = [];
            if ($actionFilter) $queryParams['action'] = $actionFilter;
            echo paginate($page, $totalPages, '/admin/audit-logs.php', $queryParams); 
            ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
