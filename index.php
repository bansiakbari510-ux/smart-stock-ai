<?php
$page_title = 'Admin Dashboard';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

// Access control: strictly require Admin role
requireRoles(['Superadmin']);
try {
    $db = Database::getInstance()->getConnection();
    
    // 1. Fetch User Statistics (the accounts/clients using the site)
    $total_users = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $active_users = (int) $db->query("SELECT COUNT(*) FROM users WHERE status = 'Active'")->fetchColumn();
    $inactive_users = (int) $db->query("SELECT COUNT(*) FROM users WHERE status = 'Inactive'")->fetchColumn();
    
    // Existing role breakdown
$role_counts = $db->query("SELECT role, COUNT(*) as count FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
$admins_count = $role_counts['Admin'] ?? 0;
$managers_count = $role_counts['Manager'] ?? 0;
$staff_count = $role_counts['Staff'] ?? 0;
// ADD THIS LINE:
$superadmins_count = $role_counts['Superadmin'] ?? 0;
$admins_count = ($role_counts['Admin'] ?? 0) + $superadmins_count;
    
    // 2. Fetch Form Submissions Statistics
    $total_contacts = (int) $db->query("SELECT COUNT(*) FROM contact_submissions")->fetchColumn();
    $total_feedbacks = (int) $db->query("SELECT COUNT(*) FROM feedback_submissions")->fetchColumn();
    $avg_rating = $db->query("SELECT AVG(rating) FROM feedback_submissions")->fetchColumn() ?: 0.0;
    
    // 3. Fetch Recent Registered Users
    $recent_users = $db->query("SELECT id, username, role, status, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Database Error in Admin Index: " . $e->getMessage());
    $total_users = $active_users = $inactive_users = 0;
    $admins_count = $managers_count = $staff_count = $superadmins_count = 0;
    $total_contacts = $total_feedbacks = 0;
    $avg_rating = 0.0;
    $recent_users = [];
}
?>

    <!-- Quick Stats Row -->
    <div class="row g-3 mb-4">
        <!-- Total Users (Clients) -->
        <div class="col-md-6 col-xl-3">
            <div class="card glass-card h-100 p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-primary"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Total Users (Clients)</div>
                    <div class="stat-value text-white"><?php echo $total_users; ?></div>
                    <small class="text-success"><?php echo $active_users; ?> Active</small>
                </div>
            </div>
        </div>

        <!-- Role: Admins -->
        <div class="col-md-6 col-xl-3">
            <div class="card glass-card h-100 p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-danger"><i class="bi bi-shield-lock-fill"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Admins (Super Users)</div>
                    <div class="stat-value text-white"><?php echo $admins_count; ?></div>
                    <small class="text-muted"><?php echo ($role_counts['Admin'] ?? 0); ?> Admin / <?php echo $superadmins_count; ?> Super</small>
                </div>
            </div>
        </div>

       <!-- Role: Managers & Staff -->
       <div class="col-md-6 col-xl-3">
           <div class="card glass-card h-100 p-3 d-flex flex-row align-items-center gap-3">
               <div class="stat-icon text-warning"><i class="bi bi-person-workspace"></i></div>
               <div>
                   <div class="text-muted" style="font-size: 0.85rem;">Managers & Staff</div>
                   <div class="stat-value text-white"><?php echo ($managers_count + $staff_count); ?></div>
                   <small class="text-muted"><?php echo $managers_count; ?> Mgr / <?php echo $staff_count; ?> Staff</small>
               </div>
           </div>
       </div>

        <!-- Overall Feedback Rating -->
        <div class="col-md-6 col-xl-3">
            <div class="card glass-card h-100 p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-info"><i class="bi bi-star-fill text-warning"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Feedback Rating</div>
                    <div class="stat-value text-white"><?php echo number_format($avg_rating, 1); ?> / 5.0</div>
                    <small class="text-muted"><?php echo $total_feedbacks; ?> Submissions</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Section split -->
    <div class="row g-4 mb-4">
        <!-- Recent Users (Clients) using the site -->
        <div class="col-lg-7">
            <div class="card glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white m-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Who Uses the Site (Recent Accounts)</h5>
                    <a href="users.php" class="btn btn-sm btn-primary">Manage All</a>

                </div>
                
                <div class="table-responsive">
                    <table class="table glass-table align-middle m-0" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Registered Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_users)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted">No users registered.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_users as $r_user): ?>
                                    <tr>
                                        <td class="fw-semibold text-white"><?php echo sanitize($r_user['username']); ?></td>
                                       <td>
    <?php if ($r_user['role'] === 'Admin'): ?>
        <span class="badge bg-danger bg-opacity-75">Admin</span>
    <?php elseif ($r_user['role'] === 'Manager'): ?>
        <span class="badge bg-warning bg-opacity-75 text-dark">Manager</span>
    <?php elseif ($r_user['role'] === 'Superadmin'): ?>
        <span class="badge bg-primary bg-opacity-75">Superadmin</span>
    <?php else: ?>
        <span class="badge bg-info bg-opacity-75 text-dark">Staff</span>
    <?php endif; ?>
</td>
                                        <td>
                                            <span class="badge <?php echo $r_user['status'] === 'Active' ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo $r_user['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('Y-m-d', strtotime($r_user['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Shortcuts and Homepage Forms Summary -->
<div class="col-lg-5">
    <div class="card glass-card p-4 h-100 d-flex flex-column justify-content-between">
        <div>
            <h5 class="text-white mb-3">
                <i class="bi bi-envelope-check-fill me-2 text-primary"></i>
                Inquiries & Submissions
            </h5>
            
            <div class="p-3 mb-3 rounded bg-dark bg-opacity-20 border border-secondary"
                 style="border-color: rgba(255,255,255,0.05) !important;">s
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small"><i class="bi bi-envelope-fill me-1"></i> Contact Messages</span>
                            <span class="badge bg-info text-dark"><?php echo $total_contacts; ?> total</span>
                        </div>
                        <a href="contacts.php" class="btn btn-sm btn-outline-info w-100" style="font-size: 0.85rem;">View Contact Submissions</a>
                    </div>

                    <div class="p-3 rounded bg-dark bg-opacity-20 border border-secondary" style="border-color: rgba(255,255,255,0.05) !important;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small"><i class="bi bi-chat-square-heart-fill me-1 text-warning"></i> Customer Feedback</span>
                            <span class="badge bg-warning text-dark"><?php echo $total_feedbacks; ?> total</span>
                        </div>
                        <a href="feedbacks.php" class="btn btn-sm btn-outline-warning w-100" style="font-size: 0.85rem;">View Feedback Analytics</a>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top border-secondary" style="border-color: rgba(255,255,255,0.05) !important;">
                    <h6 class="text-white mb-2">Quick Admin Actions</h6>
                    <div class="d-grid gap-2">
                        <a href="add_user.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus-fill me-2"></i>Create New User Account</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
