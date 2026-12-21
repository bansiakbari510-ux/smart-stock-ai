<?php
$page_title = 'Contact Submissions';
require_once dirname(__DIR__) . '/super-admin/includes/header.php';
require_once dirname(__DIR__) . '/config/db.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Filter/Search
$search = trim($_GET['search'] ?? '');

try {
    $db = Database::getInstance()->getConnection();
    
    $conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $conditions[] = "(name LIKE :search1 OR email LIKE :search2 OR subject LIKE :search3 OR message LIKE :search4)";
        $search_term = '%' . $search . '%';
        $params[':search1'] = $search_term;
        $params[':search2'] = $search_term;
        $params[':search3'] = $search_term;
        $params[':search4'] = $search_term;
    }
    
    $where_clause = "";
    if (!empty($conditions)) {
        $where_clause = " WHERE " . implode(" AND ", $conditions);
    }
    
    // 1. Total count query for pagination
    $count_query = "SELECT COUNT(*) FROM contact_submissions" . $where_clause;
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_rows = (int) $count_stmt->fetchColumn();
    $total_pages = $total_rows > 0 ? ceil($total_rows / $limit) : 1;
    
    // 2. Main query
    $query = "SELECT * FROM contact_submissions" 
              . $where_clause . 
              " ORDER BY submitted_at DESC LIMIT :limit OFFSET :offset";
              
    $stmt = $db->prepare($query);
    
    // Bind search and filter parameters
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    
    // Bind integer pagination variables safely
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database Error in contact list: " . $e->getMessage());
    $submissions = [];
    $total_rows = 0;
    $total_pages = 1;
}
?>

<div class="container-fluid mt-2">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 text-white m-0">Contact Submissions</h2>
    </div>

    <!-- Search Panel -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="contacts.php" class="row g-3 align-items-end">
            <div class="col-md-9">
                <label for="search" class="form-label text-muted">Search Messages</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control glass-input" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search by name, email, subject, or message text...">
                </div>
            </div>
            
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Search</button>
                <a href="contacts.php" class="btn btn-outline-light" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Submissions Table Card -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table glass-table align-middle">
                <thead>
                    <tr>
                        <th style="width: 5%;">ID</th>
                        <th style="width: 15%;">Name</th>
                        <th style="width: 20%;">Email</th>
                        <th style="width: 20%;">Subject</th>
                        <th style="width: 25%;">Message Sneak-Peek</th>
                        <th style="width: 15%;">Date Submitted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($submissions)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No contact submissions found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($submissions as $sub): ?>
                            <tr style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#msgModal<?php echo $sub['id']; ?>">
                                <td><?php echo $sub['id']; ?></td>
                                <td class="fw-semibold text-white"><?php echo sanitize($sub['name']); ?></td>
                                <td><a href="mailto:<?php echo sanitize($sub['email']); ?>" class="text-info text-decoration-none"><?php echo sanitize($sub['email']); ?></a></td>
                                <td class="text-white"><?php echo sanitize($sub['subject']); ?></td>
                                <td class="text-muted text-truncate" style="max-width: 200px;"><?php echo sanitize($sub['message']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($sub['submitted_at'])); ?></td>
                            </tr>

                            <!-- Modal for Submissions Detail -->
                            <div class="modal fade" id="msgModal<?php echo $sub['id']; ?>" tabindex="-1" aria-labelledby="msgModalLabel<?php echo $sub['id']; ?>" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content glass-card border border-secondary text-white" style="background-color: #151E3D;">
                                        <div class="modal-header border-secondary" style="border-bottom: 1px solid var(--glass-border) !important;">
                                            <h5 class="modal-title" id="msgModalLabel<?php echo $sub['id']; ?>"><i class="bi bi-envelope-open-fill text-danger me-2"></i>Message Details</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <small class="text-muted d-block">From</small>
                                                <strong><?php echo sanitize($sub['name']); ?></strong> (<a href="mailto:<?php echo sanitize($sub['email']); ?>" class="text-info"><?php echo sanitize($sub['email']); ?></a>)
                                            </div>
                                            <div class="mb-3">
                                                <small class="text-muted d-block">Subject</small>
                                                <strong><?php echo sanitize($sub['subject']); ?></strong>
                                            </div>
                                            <div class="mb-3">
                                                <small class="text-muted d-block font-monospace">Date</small>
                                                <span><?php echo date('Y-m-d H:i:s', strtotime($sub['submitted_at'])); ?></span>
                                            </div>
                                            <hr class="border-secondary" style="border-top: 1px solid var(--glass-border) !important;">
                                            <div class="mb-2">
                                                <small class="text-muted d-block mb-1">Message</small>
                                                <p class="bg-dark bg-opacity-30 p-3 rounded" style="white-space: pre-wrap; font-size: 0.95rem; border: 1px solid rgba(255,255,255,0.05);"><?php echo sanitize($sub['message']); ?></p>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-secondary" style="border-top: 1px solid var(--glass-border) !important;">
                                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button>
                                            <a href="mailto:<?php echo sanitize($sub['email']); ?>?subject=Re: <?php echo urlencode($sub['subject']); ?>" class="btn btn-danger"><i class="bi bi-reply-fill me-1"></i> Reply via Email</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center m-0">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link bg-transparent border-secondary text-muted" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link <?php echo $page === $i ? 'bg-danger border-danger text-white' : 'bg-transparent border-secondary text-muted'; ?>" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link bg-transparent border-secondary text-muted" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/super-admin/includes/footer.php'; ?>
