<?php
$page_title = 'User Feedbacks';
require_once dirname(__DIR__) . '/super-admin/includes/header.php';
require_once dirname(__DIR__) . '/config/db.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Filters / Sorting
$sort_by = $_GET['sort_by'] ?? 'submitted_at';
$sort_order = $_GET['sort_order'] ?? 'DESC';
$rating_filter = isset($_GET['rating']) ? intval($_GET['rating']) : 0;

$allowed_sort = ['submitted_at', 'rating'];
if (!in_array($sort_by, $allowed_sort)) {
    $sort_by = 'submitted_at';
}
$sort_dir = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

try {
    $db = Database::getInstance()->getConnection();
    
    // 1. Fetch Feedback Summary Metrics
    $metrics = $db->query("SELECT COUNT(*) as total_count, AVG(rating) as avg_rating FROM feedback_submissions")->fetch();
    $total_feedbacks = intval($metrics['total_count'] ?? 0);
    $average_rating = floatval($metrics['avg_rating'] ?? 0.0);
    
    // Fetch count per star level
    $star_counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    if ($total_feedbacks > 0) {
        $star_rows = $db->query("SELECT rating, COUNT(*) as count FROM feedback_submissions GROUP BY rating")->fetchAll();
        foreach ($star_rows as $row) {
            $star_counts[intval($row['rating'])] = intval($row['count']);
        }
    }
    
    // 2. Query conditions
    $conditions = [];
    $params = [];
    
    if ($rating_filter >= 1 && $rating_filter <= 5) {
        $conditions[] = "rating = :rating_filter";
        $params[':rating_filter'] = $rating_filter;
    }
    
    $where_clause = "";
    if (!empty($conditions)) {
        $where_clause = " WHERE " . implode(" AND ", $conditions);
    }
    
    // 3. Count query for filtered data
    $count_query = "SELECT COUNT(*) FROM feedback_submissions" . $where_clause;
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $filtered_rows = (int) $count_stmt->fetchColumn();
    $total_pages = $filtered_rows > 0 ? ceil($filtered_rows / $limit) : 1;
    
    // 4. Main query for listing
    $query = "SELECT * FROM feedback_submissions" 
              . $where_clause . 
              " ORDER BY $sort_by $sort_dir LIMIT :limit OFFSET :offset";
              
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, PDO::PARAM_INT);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database Error in feedback list: " . $e->getMessage());
    $feedbacks = [];
    $total_feedbacks = 0;
    $average_rating = 0.0;
    $star_counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $filtered_rows = 0;
    $total_pages = 1;
}

// Helper to render stars
function renderStars($rating) {
    $stars_html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $stars_html .= '<i class="bi bi-star-fill text-warning"></i>';
        } else {
            $stars_html .= '<i class="bi bi-star text-muted" style="opacity: 0.4;"></i>';
        }
    }
    return $stars_html;
}
?>

<div class="container-fluid mt-2">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 text-white m-0">System User Feedback</h2>
    </div>

    <!-- Analytics Dashboard Cards -->
    <div class="row g-4 mb-4">
        <!-- Average Rating Card -->
        <div class="col-md-5">
            <div class="card glass-card p-4 h-100 d-flex flex-column align-items-center justify-content-center text-center">
                <h6 class="text-muted text-uppercase tracking-wider">Overall Rating</h6>
                <h1 class="display-3 fw-bold text-white mb-2"><?php echo number_format($average_rating, 1); ?></h1>
                <div class="mb-2" style="font-size: 1.4rem;">
                    <?php echo renderStars(round($average_rating)); ?>
                </div>
                <small class="text-muted">Based on <?php echo $total_feedbacks; ?> reviews</small>
            </div>
        </div>

        <!-- Rating Breakdown Card -->
        <div class="col-md-7">
            <div class="card glass-card p-4 h-100">
                <h6 class="text-muted text-uppercase tracking-wider mb-3">Rating Breakdown</h6>
                <div class="d-flex flex-column gap-2">
                    <?php for ($star = 5; $star >= 1; $star--): 
                        $count = $star_counts[$star];
                        $percent = $total_feedbacks > 0 ? round(($count / $total_feedbacks) * 100) : 0;
                    ?>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted text-nowrap" style="width: 50px;"><?php echo $star; ?> Star</span>
                            <div class="progress flex-grow-1" style="height: 8px; background-color: rgba(255, 255, 255, 0.05);">
                                <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $percent; ?>%;" aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                             </div>
                            <span class="text-white text-end" style="width: 40px; font-size: 0.9rem;"><?php echo $count; ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Search / Filter panel -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="feedbacks.php" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="rating" class="form-label text-muted">Filter by Stars</label>
                <select class="form-select glass-select" id="rating" name="rating">
                    <option value="0">All Ratings</option>
                    <option value="5" <?php echo $rating_filter === 5 ? 'selected' : ''; ?>>5 Stars</option>
                    <option value="4" <?php echo $rating_filter === 4 ? 'selected' : ''; ?>>4 Stars</option>
                    <option value="3" <?php echo $rating_filter === 3 ? 'selected' : ''; ?>>3 Stars</option>
                    <option value="2" <?php echo $rating_filter === 2 ? 'selected' : ''; ?>>2 Stars</option>
                    <option value="1" <?php echo $rating_filter === 1 ? 'selected' : ''; ?>>1 Star</option>
                </select>
            </div>
            
            <div class="col-md-5">
                <label for="sort_by" class="form-label text-muted">Sort By</label>
                <div class="d-flex gap-2">
                    <select class="form-select glass-select" id="sort_by" name="sort_by">
                        <option value="submitted_at" <?php echo $sort_by === 'submitted_at' ? 'selected' : ''; ?>>Date Submitted</option>
                        <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>Rating Score</option>
                    </select>
                    <select class="form-select glass-select" name="sort_order" style="max-width: 100px;">
                        <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Desc</option>
                        <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Asc</option>
                    </select>
                </div>
            </div>
            
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Apply Filters</button>
                <a href="feedbacks.php" class="btn btn-outline-light" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Feedbacks Table Card -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table glass-table align-middle">
                <thead>
                    <tr>
                        <th style="width: 5%;">ID</th>
                        <th style="width: 15%;">Name</th>
                        <th style="width: 15%;">Rating</th>
                        <th style="width: 50%;">Feedback/Comments</th>
                        <th style="width: 15%;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($feedbacks)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No feedbacks found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($feedbacks as $fb): ?>
                            <tr>
                                <td><?php echo $fb['id']; ?></td>
                                <td class="fw-semibold text-white">
                                    <?php echo !empty($fb['name']) ? sanitize($fb['name']) : '<span class="text-muted font-monospace" style="font-size: 0.85rem;">Anonymous</span>'; ?>
                                </td>
                                <td>
                                    <div class="text-nowrap">
                                        <?php echo renderStars($fb['rating']); ?>
                                    </div>
                                </td>
                                <td class="text-white" style="word-break: break-word;"><?php echo sanitize($fb['feedback']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($fb['submitted_at'])); ?></td>
                            </tr>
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
                        <a class="page-link bg-transparent border-secondary text-muted" href="?page=<?php echo $page - 1; ?>&rating=<?php echo $rating_filter; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link <?php echo $page === $i ? 'bg-danger border-danger text-white' : 'bg-transparent border-secondary text-muted'; ?>" href="?page=<?php echo $i; ?>&rating=<?php echo $rating_filter; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link bg-transparent border-secondary text-muted" href="?page=<?php echo $page + 1; ?>&rating=<?php echo $rating_filter; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/super-admin/includes/footer.php'; ?>
