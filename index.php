<?php
$page_title = 'Client & Business Management';
require_once dirname(__DIR__) . '/super-admin/includes/header.php';
require_once dirname(__DIR__) . '/config/db.php';

$success = '';
$error = '';

try {
    $db = Database::getInstance()->getConnection();
    
    // Handle POST Actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $csrf_token = $_POST['csrf_token'] ?? '';
        
        if (!verifyCSRFToken($csrf_token)) {
            $error = 'Invalid token verification. Request denied.';
        } else {
            // Action: Add Client
            if ($action === 'add_client') {
                $client_name = trim($_POST['client_name'] ?? '');
                if (empty($client_name)) {
                    $error = 'Client/Mall name cannot be empty.';
                } else {
                    $stmt = $db->prepare("INSERT INTO clients (name, status) VALUES (:name, 'Active')");
                    $stmt->execute([':name' => $client_name]);
                    $success = "Client '$client_name' added successfully.";
                }
            }
            
            // Action: Add Client User
            elseif ($action === 'add_user') {
                $client_id = (int) ($_POST['client_id'] ?? 0);
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'Admin';
                
                if (empty($username) || empty($password) || $client_id <= 0) {
                    $error = 'All fields are required to create a user account.';
                } else {
                    // Check if username already exists for this client
                    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE client_id = :client_id AND username = :username");
                    $stmt->execute([':client_id' => $client_id, ':username' => $username]);
                    if ($stmt->fetchColumn() > 0) {
                        $error = "Username '$username' is already registered for this business.";
                    } else {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $db->prepare("INSERT INTO users (client_id, username, password_hash, role, status) VALUES (:client_id, :username, :hash, :role, 'Active')");
                        $stmt->execute([
                            ':client_id' => $client_id,
                            ':username' => $username,
                            ':hash' => $hash,
                            ':role' => $role
                        ]);
                        $success = "User account '$username' created successfully.";
                    }
                }
            }
            
            // Action: Toggle Client Status
            elseif ($action === 'toggle_status') {
                $client_id = (int) ($_POST['client_id'] ?? 0);
                $stmt = $db->prepare("SELECT status FROM clients WHERE id = :id");
                $stmt->execute([':id' => $client_id]);
                $current_status = $stmt->fetchColumn();
                
                if ($current_status) {
                    $new_status = ($current_status === 'Active') ? 'Inactive' : 'Active';
                    $stmt = $db->prepare("UPDATE clients SET status = :status WHERE id = :id");
                    $stmt->execute([':status' => $new_status, ':id' => $client_id]);
                    $success = "Client status updated to $new_status.";
                }
            }
        }
    }
    
    // Fetch all clients & their total user count
    $clients = $db->query("
        SELECT c.*, COUNT(u.id) as total_users 
        FROM clients c 
        LEFT JOIN users u ON c.id = u.client_id 
        GROUP BY c.id 
        ORDER BY c.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch users along with client names
    $users = $db->query("
        SELECT u.id, u.username, u.role, u.status, u.created_at, c.name as client_name 
        FROM users u 
        JOIN clients c ON u.client_id = c.id 
        ORDER BY u.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "System Error: " . $e->getMessage();
}
?>

<div class="container-fluid mt-2">
    <div class="mb-4">
        <h2 class="h3 text-white m-0">Platform Overview & Clients</h2>
        <p class="text-muted">Manage the companies and accounts registered on SmartStock AI</p>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4 bg-success bg-opacity-10 border border-success text-success" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo sanitize($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4 bg-danger bg-opacity-10 border border-danger text-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <!-- Add Client Card -->
        <div class="col-md-6 col-lg-4">
            <div class="card glass-card p-4">
                <h5 class="text-white mb-3"><i class="bi bi-plus-square me-2 text-danger"></i>Add New Business/Mall</h5>
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="add_client">
                    
                    <div class="mb-3">
                        <label for="client_name" class="form-label text-white">Client / Mall Name</label>
                        <input type="text" class="form-control glass-input" id="client_name" name="client_name" placeholder="e.g. Phoenix Mall" required>
                    </div>
                    <button type="submit" class="btn btn-glow w-100">Create Client</button>
                </form>
            </div>
        </div>

        <!-- Add Client User Card -->
        <div class="col-md-6 col-lg-8">
            <div class="card glass-card p-4">
                <h5 class="text-white mb-3"><i class="bi bi-person-plus me-2 text-danger"></i>Create Client Account (User)</h5>
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="add_user">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="client_id" class="form-label text-white">Select Business/Mall</label>
                            <select class="form-select glass-select" id="client_id" name="client_id" required>
                                <option value="" disabled selected>Choose client...</option>
                                <?php foreach ($clients as $client): ?>
                                    <option value="<?php echo $client['id']; ?>"><?php echo sanitize($client['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="role" class="form-label text-white">Account Role</label>
                            <select class="form-select glass-select" id="role" name="role" required>
                                <option value="Admin">Admin (Full Client Control)</option>
                                <option value="Manager">Manager</option>
                                <option value="Staff">Staff</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="username" class="form-label text-white">Username</label>
                            <input type="text" class="form-control glass-input" id="username" name="username" placeholder="e.g. phoenix_admin" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="password" class="form-label text-white">Password</label>
                            <input type="password" class="form-control glass-input" id="password" name="password" placeholder="Enter secure password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-glow w-100 mt-4">Create User Account</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Clients Table -->
    <div class="card glass-card p-4 mb-4">
        <h5 class="text-white mb-3"><i class="bi bi-building-gear me-2 text-danger"></i>Registered Businesses</h5>
        <div class="table-responsive">
            <table class="table glass-table align-middle m-0" style="font-size: 0.9rem;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Business Name</th>
                        <th>Status</th>
                        <th>Registered Accounts</th>
                        <th>Added Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clients)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-3 text-muted">No business clients registered yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clients as $client): ?>
                            <tr>
                                <td class="text-white"><?php echo $client['id']; ?></td>
                                <td class="fw-semibold text-white"><?php echo sanitize($client['name']); ?></td>
                                <td>
                                    <span class="badge <?php echo $client['status'] === 'Active' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo $client['status']; ?>
                                    </span>
                                </td>
                                <td><span class="badge bg-dark bg-opacity-25 text-white border border-secondary"><?php echo $client['total_users']; ?> Users</span></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($client['created_at'])); ?></td>
                                <td class="text-end">
                                    <form action="" method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="client_id" value="<?php echo $client['id']; ?>">
                                        <button type="submit" class="btn btn-sm <?php echo $client['status'] === 'Active' ? 'btn-outline-warning' : 'btn-outline-success'; ?>">
                                            <i class="bi <?php echo $client['status'] === 'Active' ? 'bi-lock' : 'bi-unlock'; ?> me-1"></i>
                                            <?php echo $client['status'] === 'Active' ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card glass-card p-4">
        <h5 class="text-white mb-3"><i class="bi bi-people me-2 text-danger"></i>User Accounts (Malls & Businesses)</h5>
        <div class="table-responsive">
            <table class="table glass-table align-middle m-0" style="font-size: 0.9rem;">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Business / Mall</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-3 text-muted">No client accounts created yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="fw-semibold text-white"><?php echo sanitize($user['username']); ?></td>
                                <td class="text-white"><?php echo sanitize($user['client_name']); ?></td>
                                <td>
                                    <?php if ($user['role'] === 'Admin'): ?>
                                        <span class="badge bg-danger bg-opacity-75">Admin</span>
                                    <?php elseif ($user['role'] === 'Manager'): ?>
                                        <span class="badge bg-warning bg-opacity-75 text-dark">Manager</span>
                                    <?php else: ?>
                                        <span class="badge bg-info bg-opacity-75 text-dark">Staff</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo $user['status'] === 'Active' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo $user['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/super-admin/includes/footer.php'; ?>
