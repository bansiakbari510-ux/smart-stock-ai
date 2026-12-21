<?php
$page_title = 'Edit Supplier';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can edit suppliers
requireRoles(['Admin', 'Manager']);


$error = '';
$supplier_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($supplier_id <= 0) {
    $_SESSION['error_msg'] = 'Invalid supplier ID.';
    header("Location: index.php");
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Fetch supplier
    $stmt = $db->prepare("SELECT * FROM suppliers WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $supplier_id]);
    $supplier = $stmt->fetch();
    
    if (!$supplier) {
        $_SESSION['error_msg'] = 'Supplier not found.';
        header("Location: index.php");
        exit();
    }
} catch (PDOException $e) {
    logMessage('ERROR', "Database error fetching supplier ID $supplier_id: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to load supplier details.';
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $contact_name = trim($_POST['contact_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        
        if (empty($name)) {
            $error = 'Supplier Name is required.';
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                $u_stmt = $db->prepare("UPDATE suppliers 
                                        SET name = :name, contact_name = :contact, email = :email, phone = :phone, address = :address 
                                        WHERE id = :id");
                $u_stmt->execute([
                    ':name'     => $name,
                    ':contact'  => $contact_name,
                    ':email'    => $email,
                    ':phone'    => $phone,
                    ':address'  => $address,
                    ':id'       => $supplier_id
                ]);
                
                logMessage('INFO', "Supplier ID $supplier_id ('$name') updated by " . $_SESSION['username']);
                $_SESSION['success_msg'] = 'Supplier updated successfully.';
                
                header("Location: index.php");
                exit();
            } catch (PDOException $e) {
                logMessage('ERROR', "Error updating supplier ID $supplier_id: " . $e->getMessage());
                $error = 'Database error occurred. Failed to update supplier.';
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container mt-2">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card glass-card p-4">
                <h3 class="card-title text-light mb-4"><i class="bi bi-pencil-square text-info me-2"></i>Edit Supplier</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-glass-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="col-md-6">
                        <label for="name" class="form-label text-muted">Supplier Name *</label>
                        <input type="text" class="form-control glass-input" id="name" name="name" value="<?php echo sanitize($supplier['name']); ?>" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="contact_name" class="form-label text-muted">Contact Person Name</label>
                        <input type="text" class="form-control glass-input" id="contact_name" name="contact_name" value="<?php echo sanitize($supplier['contact_name']); ?>">
                    </div>
                    
                    <div class="col-md-6">
                        <label for="email" class="form-label text-muted">Email Address</label>
                        <input type="email" class="form-control glass-input" id="email" name="email" value="<?php echo sanitize($supplier['email']); ?>">
                    </div>
                    
                    <div class="col-md-6">
                        <label for="phone" class="form-label text-muted">Phone Number</label>
                        <input type="text" class="form-control glass-input" id="phone" name="phone" value="<?php echo sanitize($supplier['phone']); ?>">
                    </div>
                    
                    <div class="col-12">
                        <label for="address" class="form-label text-muted">Address</label>
                        <textarea class="form-control glass-input" id="address" name="address" rows="3"><?php echo sanitize($supplier['address']); ?></textarea>
                    </div>
                    
                    <div class="col-12 mt-4 d-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Back to Suppliers</a>
                        <button type="submit" class="btn btn-glow px-4"><i class="bi bi-check-circle me-1"></i> Update Supplier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
