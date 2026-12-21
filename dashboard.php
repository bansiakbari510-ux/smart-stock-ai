<?php
$page_title = 'Dashboard & Analytics';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/ai/forecast_runner.php';

// Enforce login
requireLogin();

// Force AI forecasting recalculation if requested
$recalculate = isset($_GET['recalculate']) && $_GET['recalculate'] == 1;

$db = Database::getInstance()->getConnection();

$stats = [
    'total_products' => 0,
    'total_suppliers' => 0,
    'total_purchases' => 0,
    'inventory_value' => 0.00,
    'low_stock_alerts' => 0,
    'sales_count' => 0,
    'sales_units' => 0,
    'sales_revenue' => 0.00
];

try {
    // 1. Fetch KPI metrics
    $stats['total_products'] = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $stats['total_suppliers'] = $db->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
    $stats['total_purchases'] = $db->query("SELECT COUNT(*) FROM purchase_orders")->fetchColumn();
    $stats['inventory_value'] = $db->query("SELECT SUM(quantity * unit_price) FROM products")->fetchColumn() ?: 0.00;
    $stats['low_stock_alerts'] = $db->query("SELECT COUNT(*) FROM products WHERE quantity <= min_stock_level")->fetchColumn();
    
    // Fetch Sales KPI Metrics
    $sales_kpis = $db->query("SELECT COUNT(*) as total_sales, SUM(quantity) as total_qty, SUM(quantity * unit_price) as total_revenue FROM sales_history")->fetch();
    $stats['sales_count'] = $sales_kpis['total_sales'] ?? 0;
    $stats['sales_units'] = $sales_kpis['total_qty'] ?? 0;
    $stats['sales_revenue'] = $sales_kpis['total_revenue'] ?? 0.00;
    
    // 2. Fetch Low Stock Products details
    $low_stock_items = $db->query("SELECT sku, name, quantity, min_stock_level FROM products WHERE quantity <= min_stock_level ORDER BY quantity ASC LIMIT 5")->fetchAll();
    
    // 3. Fetch Chart Data - Monthly Purchases (past 6 months)
    $chart_purchases = $db->query("SELECT DATE_FORMAT(created_at, '%b %Y') as month_label, SUM(total_amount) as total 
                                   FROM purchase_orders 
                                   WHERE status = 'Received' 
                                   GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
                                   ORDER BY created_at ASC LIMIT 6")->fetchAll();
                                   
    // 4. Fetch Chart Data - Product Distribution by Category
    $chart_categories = $db->query("SELECT c.name as cat_name, COUNT(p.id) as prod_count 
                                    FROM categories c 
                                    LEFT JOIN products p ON c.id = p.category_id 
                                    GROUP BY c.id ORDER BY prod_count DESC")->fetchAll();
                                    
    // 5. Fetch Chart Data - Top 5 Selling Products
    $chart_top_products = $db->query("SELECT p.name as prod_name, SUM(sh.quantity) as total_sold 
                                      FROM sales_history sh 
                                      JOIN products p ON sh.product_id = p.id 
                                      GROUP BY sh.product_id 
                                      ORDER BY total_sold DESC LIMIT 5")->fetchAll();
                                      
    // 6. Execute AI Forecasting
    $forecasts = getDemandForecast($recalculate);
    
} catch (PDOException $e) {
    logMessage('ERROR', "Database error rendering dashboard: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to load some dashboard widgets.';
    $low_stock_items = [];
    $chart_purchases = [];
    $chart_categories = [];
    $chart_top_products = [];
    $forecasts = false;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid mt-2">
    
    <!-- Recalculate AI Floating Alert -->
    <?php if ($recalculate): ?>
        <div class="alert alert-glass-success alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-cpu-fill me-2 text-primary animate-pulse"></i> AI Demand Forecast calculations updated using the latest sales history trends!
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- KPI Metric Blocks Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-primary"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Total Products</div>
                    <div class="stat-value"><?php echo $stats['total_products']; ?></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-xl-3">
            <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-info"><i class="bi bi-truck"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Active Suppliers</div>
                    <div class="stat-value"><?php echo $stats['total_suppliers']; ?></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-xl-3">
            <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-success"><i class="bi bi-currency-rupee"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Inventory Valuation</div>
                   <div class="stat-value" style="font-size: 1.25rem; margin-top: 10px;">₹<?php echo number_format($stats['inventory_value'], 2); ?></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-xl-3">
            <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon <?php echo $stats['low_stock_alerts'] > 0 ? 'text-danger' : 'text-muted'; ?>">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Low Stock Alerts</div>
                    <div class="stat-value <?php echo $stats['low_stock_alerts'] > 0 ? 'text-danger' : ''; ?>">
                        <?php echo $stats['low_stock_alerts']; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales KPI Metric Blocks Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-info"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Total Sales Count</div>
                    <div class="stat-value"><?php echo number_format($stats['sales_count']); ?></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-primary"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Total Units Sold</div>
                    <div class="stat-value"><?php echo number_format($stats['sales_units']); ?></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3">
                <div class="stat-icon text-success"><i class="bi bi-currency-rupee"></i></div>
                <div>
                    <div class="text-muted" style="font-size: 0.85rem;">Total Sales Revenue</div>
                    <div class="stat-value" style="font-size: 1.25rem; margin-top: 10px;">₹<?php echo number_format($stats['sales_revenue'], 2); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row g-4 mb-4">
        <!-- Monthly Purchases Line Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="card glass-card p-4 h-100">
                <h5 class="text-light mb-3"><i class="bi bi-activity text-info me-2"></i>Monthly Purchase Orders Trend</h5>
                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="purchasesChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Category Distribution Donut Chart -->
        <div class="col-xl-4 col-lg-5">
            <div class="card glass-card p-4 h-100">
                <h5 class="text-light mb-3"><i class="bi bi-pie-chart text-warning me-2"></i>Product Distribution</h5>
                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Top Selling Products Bar Chart -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <h5 class="text-light mb-3"><i class="bi bi-bar-chart-line text-success me-2"></i>Top Selling Products (Quantity Sold)</h5>
                <div style="position: relative; height: 280px; width: 100%;">
                    <canvas id="topProductsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Low Stock Alerts Panel -->
        <div class="col-lg-6">
            <div class="card glass-card p-4 h-100">
                <h5 class="text-light mb-3"><i class="bi bi-bell-fill text-danger me-2"></i>Low Stock Warnings</h5>
                <div class="table-responsive">
                    <table class="table glass-table align-middle" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product Name</th>
                                <th class="text-center">Current</th>
                                <th class="text-center">Minimum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($low_stock_items)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-success py-4">
                                        <i class="bi bi-shield-check-fill me-2 fs-5"></i> All stock quantities are healthy!
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($low_stock_items as $item): ?>
                                    <tr>
                                        <td class="font-monospace text-info"><?php echo sanitize($item['sku']); ?></td>
                                        <td class="text-light fw-medium"><?php echo sanitize($item['name']); ?></td>
                                        <td class="text-center text-danger fw-bold"><?php echo $item['quantity']; ?></td>
                                        <td class="text-center text-muted"><?php echo $item['min_stock_level']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Module Forecasting & Recommendations -->
    <div class="card glass-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary" style="border-color: var(--glass-border) !important;">
            <div>
                <h4 class="text-light mb-0"><i class="bi bi-cpu-fill text-primary me-2"></i>AI Demand Forecasting & Reorder Recommendations</h4>
                <small class="text-muted">Uses linear trends and recent daily demand velocities</small>
            </div>
            <a href="?recalculate=1" class="btn btn-sm btn-primary"><i class="bi bi-arrow-clockwise me-1"></i> Recalculate Forecast</a>
        </div>
        
        <?php if ($forecasts === false): ?>
            <div class="alert alert-glass-danger py-4 text-center">
                <i class="bi bi-exclamation-triangle-fill fs-3 mb-2 d-block"></i>
                <h6 class="alert-heading">AI Module Execution Failed</h6>
                <p class="mb-0">Unable to run the Python forecasting script. Please check that Python is configured and logs in `logs/app.log`.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table glass-table align-middle" style="font-size: 0.9rem;">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Product Name</th>
                            <th class="text-center">Current Stock</th>
                            <th class="text-center">Velocity (Qty/Day)</th>
                            <th class="text-center">Forecast Demand (Next Month)</th>
                            <th>Trend (Linear Slope)</th>
                            <th class="text-center">Reorder Alert</th>
                            <th class="text-center">Reorder Qty</th>
                            <th>Est. Stock-Out Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($forecasts as $fc): ?>
                            <?php 
                            $slope = floatval($fc['trend_slope']);
                            $trend_badge = 'badge-glass';
                            $trend_icon = '';
                            if ($slope > 0.1) {
                                $trend_badge = 'alert-glass-success';
                                $trend_icon = '<i class="bi bi-arrow-up-right me-1"></i>';
                            } elseif ($slope < -0.1) {
                                $trend_badge = 'alert-glass-danger';
                                $trend_icon = '<i class="bi bi-arrow-down-left me-1"></i>';
                            }
                            ?>
                            <tr>
                                <td class="font-monospace text-info"><?php echo sanitize($fc['sku']); ?></td>
                                <td class="fw-semibold text-light"><?php echo sanitize($fc['name']); ?></td>
                                <td class="text-center text-light"><?php echo $fc['current_qty']; ?></td>
                                <td class="text-center text-muted fw-medium"><?php echo number_format($fc['daily_velocity'], 2); ?></td>
                                <td class="text-center text-light fw-bold bg-dark rounded-circle" style="max-width: 60px;"><?php echo $fc['forecast_demand']; ?></td>
                                <td>
                                    <span class="badge <?php echo $trend_badge; ?>">
                                        <?php echo $trend_icon . ($slope > 0 ? '+' : '') . $fc['trend_slope']; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($fc['reorder_alert']): ?>
                                        <span class="badge alert-glass-danger animate-pulse"><i class="bi bi-exclamation-circle me-1"></i> ORDER NOW</span>
                                    <?php else: ?>
                                        <span class="badge alert-glass-success"><i class="bi bi-check2"></i> Sufficient</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold <?php echo $fc['recommended_reorder_qty'] > 0 ? 'text-warning' : 'text-muted'; ?>">
                                    <?php echo $fc['recommended_reorder_qty'] ?: '-'; ?>
                                </td>
                                <td>
                                    <?php if ($fc['stockout_warning']): ?>
                                        <span class="text-danger fw-bold"><i class="bi bi-calendar-x me-1"></i> <?php echo $fc['stockout_date']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted"><i class="bi bi-calendar-check me-1"></i> <?php echo $fc['stockout_date']; ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Chart Rendering Scripts -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Monthly Purchases Chart
    const purchasesCtx = document.getElementById('purchasesChart').getContext('2d');
    const purchaseData = <?php echo json_encode($chart_purchases); ?>;
    
    new Chart(purchasesCtx, {
        type: 'line',
        data: {
            labels: purchaseData.map(d => d.month_label),
            datasets: [{
                label: 'Gross Purchases (₹)',
                data: purchaseData.map(d => parseFloat(d.total)),
                borderColor: '#00cec9',
                backgroundColor: 'rgba(0, 206, 201, 0.15)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#00cec9'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#8b949e' }
                },
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#8b949e' }
                }
            }
        }
    });

    // 2. Product Category Distribution Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    const categoryData = <?php echo json_encode($chart_categories); ?>;
    
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: categoryData.map(d => d.cat_name),
            datasets: [{
                data: categoryData.map(d => parseInt(d.prod_count)),
                backgroundColor: ['#6c5ce7', '#00cec9', '#00b894', '#fdcb6e', '#ff7675'],
                borderWidth: 2,
                borderColor: '#0c0e14'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: '#8b949e', boxWidth: 12 }
                }
            }
        }
    });

    // 3. Top Selling Products Chart
    const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
    const topProductsData = <?php echo json_encode($chart_top_products); ?>;
    
    new Chart(topProductsCtx, {
        type: 'bar',
        data: {
            labels: topProductsData.map(d => d.prod_name),
            datasets: [{
                label: 'Quantity Sold',
                data: topProductsData.map(d => parseInt(d.total_sold)),
                backgroundColor: 'rgba(108, 92, 231, 0.75)',
                borderColor: '#6c5ce7',
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#8b949e', maxRotation: 45, minRotation: 45 }
                },
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#8b949e', stepSize: 20 }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
