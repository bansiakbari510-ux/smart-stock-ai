<?php
$page_title = 'Add Supplier';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can add suppliers
requireRoles(['Admin', 'Manager']);


$error = '';
$name = '';
$contact_name = '';
$email = '';
$phone = '';
$address = '';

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
                $db = Database::getInstance()->getConnection();
                
                $stmt = $db->prepare("INSERT INTO suppliers (name, contact_name, email, phone, address) 
                                        VALUES (:name, :contact, :email, :phone, :address)");
                $stmt->execute([
                    ':name'     => $name,
                    ':contact'  => $contact_name,
                    ':email'    => $email,
                    ':phone'    => $phone,
                    ':address'  => $address
                ]);
                
                logMessage('INFO', "Supplier '$name' added by " . $_SESSION['username']);
                $_SESSION['success_msg'] = 'Supplier added successfully.';
                
                header("Location: index.php");
                exit();
            } catch (PDOException $e) {
                logMessage('ERROR', "Database error adding supplier: " . $e->getMessage());
                $error = 'A database error occurred. Failed to save supplier.';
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
                <h3 class="card-title text-light mb-4"><i class="bi bi-plus-circle-fill text-success me-2"></i>Add New Supplier</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-glass-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="col-md-6">
                        <label for="name" class="form-label text-muted">Supplier Name *</label>
                        <input type="text" class="form-control glass-input" id="name" name="name" value="<?php echo sanitize($name); ?>" required placeholder="e.g. Acme Corp">
                    </div>
                    
                    <div class="col-md-6">
                        <label for="contact_name" class="form-label text-muted">Contact Person Name</label>
                        <input type="text" class="form-control glass-input" id="contact_name" name="contact_name" value="<?php echo sanitize($contact_name); ?>" placeholder="e.g. John Doe">
                    </div>
                    
                    <div class="col-md-6">
                        <label for="email" class="form-label text-muted">Email Address</label>
                        <input type="email" class="form-control glass-input" id="email" name="email" value="<?php echo sanitize($email); ?>" placeholder="e.g. contact@acme.com">
                    </div>
                    
                    <div class="col-md-6">
                        <label for="phone" class="form-label text-muted">Phone Number</label>
                        <input type="text" class="form-control glass-input" id="phone" name="phone" value="<?php echo sanitize($phone); ?>" placeholder="e.g. +1-555-0100">
                    </div>
                    
                    <div class="col-12">
                        <label for="address" class="form-label text-muted">Address</label>
                        <textarea class="form-control glass-input" id="address" name="address" rows="3" placeholder="Street, City, State, Country"><?php echo sanitize($address); ?></textarea>
                    </div>
                    
                    <div class="col-12 mt-4 d-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Back to Suppliers</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Supplier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
