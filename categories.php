<?php
$page_title = 'Category Management';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

// Enforce role permission: Staff can view, but only Admin and Manager can add/edit/delete
$can_edit = isManager();

$error = '';
$success = '';

// Handle Category Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_edit) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            
            if (empty($name)) {
                $error = 'Category name cannot be empty.';
            } else {
                try {
                    $db = Database::getInstance()->getConnection();
                    // Check duplicate
                    $chk = $db->prepare("SELECT id FROM categories WHERE name = :name");
                    $chk->execute([':name' => $name]);
                    if ($chk->fetch()) {
                        $error = 'A category with this name already exists.';
                    } else {
                        $stmt = $db->prepare("INSERT INTO categories (name, description) VALUES (:name, :desc)");
                        $stmt->execute([':name' => $name, ':desc' => $description]);
                        $success = 'Category added successfully.';
                        logMessage('INFO', "Category '$name' created by " . $_SESSION['username']);
                    }
                } catch (PDOException $e) {
                    logMessage('ERROR', "Error adding category: " . $e->getMessage());
                    $error = 'Database error occurred while adding category.';
                }
            }
        } elseif ($action === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            
            if (empty($name) || $id <= 0) {
                $error = 'Invalid category details.';
            } else {
                try {
                    $db = Database::getInstance()->getConnection();
                    // Check duplicate for other records
                    $chk = $db->prepare("SELECT id FROM categories WHERE name = :name AND id != :id");
                    $chk->execute([':name' => $name, ':id' => $id]);
                    if ($chk->fetch()) {
                        $error = 'A category with this name already exists.';
                    } else {
                        $stmt = $db->prepare("UPDATE categories SET name = :name, description = :desc WHERE id = :id");
                        $stmt->execute([':name' => $name, ':desc' => $description, ':id' => $id]);
                        $success = 'Category updated successfully.';
                        logMessage('INFO', "Category ID $id updated by " . $_SESSION['username']);
                    }
                } catch (PDOException $e) {
                    logMessage('ERROR', "Error editing category: " . $e->getMessage());
                    $error = 'Database error occurred while updating category.';
                }
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                $error = 'Invalid category ID.';
            } else {
                try {
                    $db = Database::getInstance()->getConnection();
                    // Attempt delete. Foreign key is set to RESTRICT, so if there are products, this will fail.
                    $stmt = $db->prepare("DELETE FROM categories WHERE id = :id");
                    $stmt->execute([':id' => $id]);
                    $success = 'Category deleted successfully.';
                    logMessage('INFO', "Category ID $id deleted by " . $_SESSION['username']);
                } catch (PDOException $e) {
                    // Check if it's a foreign key constraint violation (SQLSTATE 23000)
                    if ($e->getCode() == '23000') {
                        $error = 'Cannot delete category. There are products associated with this category.';
                    } else {
                        logMessage('ERROR', "Error deleting category ID $id: " . $e->getMessage());
                        $error = 'Database error occurred while deleting category.';
                    }
                }
            }
        }
    }
}

// Fetch all categories
$categories = [];
try {
    $db = Database::getInstance()->getConnection();
    // Fetch categories with product counts!
    $q = "SELECT c.*, COUNT(p.id) as product_count 
          FROM categories c 
          LEFT JOIN products p ON c.id = p.category_id 
          GROUP BY c.id 
          ORDER BY c.name ASC";
    $categories = $db->query($q)->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Error fetching categories: " . $e->getMessage());
    $error = 'Failed to load categories.';
}
?>

<div class="container-fluid mt-2">
    <?php if (!empty($error)): ?>
        <div class="alert alert-glass-danger alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-glass-success alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo sanitize($success); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Categories Table Column -->
        <div class="col-lg-8 mb-4">
            <div class="card glass-card p-4 h-100">
                <h4 class="text-light mb-3"><i class="bi bi-tags-fill text-primary me-2"></i>Product Categories</h4>
                <div class="table-responsive">
                    <table class="table glass-table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th class="text-center">Associated Products</th>
                                <?php if ($can_edit): ?>
                                    <th class="text-end">Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No categories found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="fw-semibold text-light"><?php echo sanitize($cat['name']); ?></td>
                                        <td class="text-muted text-wrap" style="max-width: 250px;"><?php echo sanitize($cat['description'] ?: 'No description'); ?></td>
                                        <td class="text-center"><span class="badge bg-secondary rounded-pill"><?php echo $cat['product_count']; ?></span></td>
                                        <?php if ($can_edit): ?>
                                            <td class="text-end">
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-info me-2 edit-cat-btn" 
                                                            data-id="<?php echo $cat['id']; ?>" 
                                                            data-name="<?php echo sanitize($cat['name']); ?>" 
                                                            data-desc="<?php echo sanitize($cat['description']); ?>"
                                                            data-bs-toggle="modal" data-bs-target="#editModal">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Category Column (Only visible to Admin/Manager) -->
        <?php if ($can_edit): ?>
            <div class="col-lg-4 mb-4">
                <div class="card glass-card p-4">
                    <h4 class="text-light mb-4"><i class="bi bi-plus-circle text-success me-2"></i>Add New Category</h4>
                    <form action="" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label text-muted">Category Name *</label>
                            <input type="text" class="form-control glass-input" id="name" name="name" required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="description" class="form-label text-muted">Description</label>
                            <textarea class="form-control glass-input" id="description" name="description" rows="4"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save me-1"></i> Save Category</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Category Modal -->
<?php if ($can_edit): ?>
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content glass-card border-secondary text-light">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square text-info me-2"></i>Edit Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit-id">
                        
                        <div class="mb-3">
                            <label for="edit-name" class="form-label text-muted">Category Name *</label>
                            <input type="text" class="form-control glass-input" id="edit-name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit-desc" class="form-label text-muted">Description</label>
                            <textarea class="form-control glass-input" id="edit-desc" name="description" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i> Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Fill edit modal fields
            const editBtns = document.querySelectorAll(".edit-cat-btn");
            editBtns.forEach(btn => {
                btn.addEventListener("click", function() {
                    document.getElementById("edit-id").value = this.dataset.id;
                    document.getElementById("edit-name").value = this.dataset.name;
                    document.getElementById("edit-desc").value = this.dataset.desc;
                });
            });
        });
    </script>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
