<?php
$page_title = 'Record Sale (Billing)';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login
requireLogin();

$error = '';
$success = '';

try {
    $db = Database::getInstance()->getConnection();
    // Load products list for dropdown selection
    $products = $db->query("SELECT id, name, sku, unit_price, quantity FROM products ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading products in billing: " . $e->getMessage());
    $error = 'Failed to load products list.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $customer_name = sanitize($_POST['customer_name'] ?? 'Walk-in Customer');
        $customer_phone = sanitize($_POST['customer_phone'] ?? '');
        $sale_date = trim($_POST['sale_date'] ?? '');
        $payment_mode = sanitize($_POST['payment_mode'] ?? 'Cash');
        
        $item_product_ids = $_POST['prod_id'] ?? [];
        $item_quantities = $_POST['prod_qty'] ?? [];
        $item_prices = $_POST['prod_price'] ?? [];
        $item_gst_rates = $_POST['prod_gst'] ?? [];

        // Validation
        if (empty($sale_date) || empty($item_product_ids)) {
            $error = 'Please fill out all billing details and add at least one item.';
        } else {
            try {
                // Generate Unique Bill Number: BILL-YYYYMMDD-RAND
                $bill_number = 'BILL-' . date('Ymd', strtotime($sale_date)) . '-' . strtoupper(bin2hex(random_bytes(3)));

                // Double check if bill number exists (rare, but keep safe)
                $chk = $db->prepare("SELECT COUNT(*) FROM bills WHERE bill_number = ?");
                $chk->execute([$bill_number]);
                if ($chk->fetchColumn() > 0) {
                    $bill_number = 'BILL-' . date('Ymd', strtotime($sale_date)) . '-' . strtoupper(bin2hex(random_bytes(3)));
                }

                $db->beginTransaction();

                $total_subtotal = 0.00;
                $total_gst = 0.00;
                $bill_items_to_insert = [];

                foreach ($item_product_ids as $index => $pid) {
                    $pid = intval($pid);
                    $qty = intval($item_quantities[$index] ?? 0);
                    $price = floatval($item_prices[$index] ?? 0.00);
                    $gst_rate = floatval($item_gst_rates[$index] ?? 0.00);

                    if ($pid <= 0 || $qty <= 0 || $price < 0) {
                        throw new Exception("Invalid item inputs at row " . ($index + 1));
                    }

                    // Lock product row to prevent race conditions and verify stock
                    $prod_stmt = $db->prepare("SELECT name, quantity FROM products WHERE id = :id FOR UPDATE");
                    $prod_stmt->execute([':id' => $pid]);
                    $product = $prod_stmt->fetch();

                    if (!$product) {
                        throw new Exception("Selected product (ID $pid) does not exist.");
                    }

                    if (intval($product['quantity']) < $qty) {
                        throw new Exception("Insufficient stock for product '" . $product['name'] . "'. Only " . $product['quantity'] . " units available.");
                    }

                    // Calculation
                    $line_subtotal = $qty * $price;
                    $line_gst = $line_subtotal * ($gst_rate / 100.0);
                    $line_total = $line_subtotal + $line_gst;

                    $total_subtotal += $line_subtotal;
                    $total_gst += $line_gst;

                    $bill_items_to_insert[] = [
                        'product_id' => $pid,
                        'name' => $product['name'],
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'gst_rate' => $gst_rate,
                        'gst_amount' => $line_gst,
                        'total_price' => $line_total
                    ];
                }

                $grand_total = $total_subtotal + $total_gst;

                // 1. Insert Bills table record
                $bill_stmt = $db->prepare("INSERT INTO bills (bill_number, customer_name, customer_phone, sale_date, subtotal, gst_amount, grand_total, payment_mode, created_by) 
                                           VALUES (:bill_number, :customer_name, :customer_phone, :sale_date, :subtotal, :gst_amount, :grand_total, :payment_mode, :created_by)");
                $bill_stmt->execute([
                    ':bill_number' => $bill_number,
                    ':customer_name' => empty($customer_name) ? 'Walk-in Customer' : $customer_name,
                    ':customer_phone' => empty($customer_phone) ? null : $customer_phone,
                    ':sale_date' => $sale_date,
                    ':subtotal' => $total_subtotal,
                    ':gst_amount' => $total_gst,
                    ':grand_total' => $grand_total,
                    ':payment_mode' => $payment_mode,
                    ':created_by' => $_SESSION['user_id']
                ]);

                $bill_id = $db->lastInsertId();

                // 2. Insert items and update stock
                foreach ($bill_items_to_insert as $item) {
                    $sh_stmt = $db->prepare("INSERT INTO sales_history (bill_id, product_id, quantity, sale_date, unit_price, gst_rate, gst_amount, total_price) 
                                            VALUES (:bill_id, :product_id, :quantity, :sale_date, :unit_price, :gst_rate, :gst_amount, :total_price)");
                    $sh_stmt->execute([
                        ':bill_id' => $bill_id,
                        ':product_id' => $item['product_id'],
                        ':quantity' => $item['quantity'],
                        ':sale_date' => $sale_date,
                        ':unit_price' => $item['unit_price'],
                        ':gst_rate' => $item['gst_rate'],
                        ':gst_amount' => $item['gst_amount'],
                        ':total_price' => $item['total_price']
                    ]);

                    $sale_item_id = $db->lastInsertId();

                    // Deduct stock
                    $p_update = $db->prepare("UPDATE products SET quantity = quantity - :qty WHERE id = :id");
                    $p_update->execute([
                        ':qty' => $item['quantity'],
                        ':id' => $item['product_id']
                    ]);

                    // Log stock movement
                    $m_stmt = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_id, reason, created_by) 
                                            VALUES (:product_id, 'Stock Out', :qty, :ref_id, :reason, :user_id)");
                    $m_stmt->execute([
                        ':product_id' => $item['product_id'],
                        ':qty' => $item['quantity'],
                        ':ref_id' => $sale_item_id,
                        ':reason' => "Customer purchase: Bill $bill_number",
                        ':user_id' => $_SESSION['user_id']
                    ]);
                }

                $db->commit();

                // Clear forecasting cache
                define('CACHE_FILE', ROOT_PATH . 'ai/forecast_cache.json');
                if (file_exists(CACHE_FILE)) {
                    unlink(CACHE_FILE);
                }

                $_SESSION['success_msg'] = "Bill $bill_number recorded successfully.";
                header("Location: index.php");
                exit();

            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                logMessage('ERROR', "Transaction failed recording bill: " . $e->getMessage());
                $error = $e->getMessage();
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid mt-2 mb-5">
    <div class="row">
        <div class="col-12">
            <div class="card glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary" style="border-color: var(--glass-border) !important;">
                    <h3 class="card-title text-light mb-0"><i class="bi bi-receipt-cutoff text-success me-2"></i>Create New Invoice (Billing)</h3>
                    <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to History</a>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-glass-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" id="billing-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                    <!-- Customer & Billing Metadata -->
                    <div class="row g-3 mb-4 p-3 rounded" style="background: rgba(21, 30, 61, 0.4); border: 1px solid var(--glass-border);">
                        <div class="col-md-3">
                            <label for="customer_name" class="form-label text-muted">Customer Name</label>
                            <input type="text" class="form-control glass-input" id="customer_name" name="customer_name" placeholder="Enter Your Name" >
                        </div>
                        <div class="col-md-3">
                            <label for="customer_phone" class="form-label text-muted">Customer Phone</label>
                            <input type="text" class="form-control glass-input" id="customer_phone" name="customer_phone" placeholder="Enter Number">
                        </div>
                        <div class="col-md-3">
                            <label for="sale_date" class="form-label text-muted">Bill Date *</label>
                            <input type="date" class="form-control glass-input" id="sale_date" name="sale_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="payment_mode" class="form-label text-muted">Payment Mode *</label>
                            <select class="form-select glass-select" id="payment_mode" name="payment_mode" required>
                                <option value="Cash" selected>Cash</option>
                                <option value="Card">Card</option>
                                <option value="UPI">UPI</option>
                                <option value="Net Banking">Net Banking</option>
                            </select>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <h5 class="text-light mb-3"><i class="bi bi-cart-fill text-primary me-2"></i>Bill Items</h5>
                    <div class="table-responsive mb-4">
                        <table class="table glass-table align-middle" id="billing-table">
                            <thead>
                                <tr>
                                    <th style="width: 40%;">Product *</th>
                                    <th style="width: 15%;" class="text-end">Available Stock</th>
                                    <th style="width: 10%;">Qty *</th>
                                    <th style="width: 20%;">Price (₹) *</th>
                                    <th style="width: 12%;">GST (%) *</th>
                                    <th style="width: 12%;" class="text-end">Total Amount (₹)</th>
                                    <th style="width: 8%;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="items-container">
                                <!-- Rows will be added dynamically by JS -->
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <button type="button" class="btn btn-outline-light btn-sm" id="btn-add-item">
                            <i class="bi bi-plus-circle me-1"></i> Add Product Line
                        </button>
                    </div>

                    <!-- Receipt Summary Panel -->
                    <div class="row justify-content-end">
                        <div class="col-md-5">
                            <div class="card glass-card p-3" style="background: rgba(21, 30, 61, 0.6);">
                                <h6 class="text-light border-bottom border-secondary pb-2 mb-3">Bill Summary</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Subtotal (Before Tax):</span>
                                    <span class="text-light" id="summary-subtotal">₹0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">CGST / SGST Split:</span>
                                    <span class="text-info" id="summary-gst-split">₹0.00 / ₹0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Total GST Tax Amount:</span>
                                    <span class="text-warning" id="summary-gst">₹0.00</span>
                                </div>
                                <hr class="border-secondary my-2">
                                <div class="d-flex justify-content-between mb-0 align-items-center">
                                    <span class="fw-bold text-light" style="font-size: 1.1rem;">Grand Total:</span>
                                    <span class="fw-bold text-success" style="font-size: 1.3rem;" id="summary-grandtotal">₹0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 mt-4 d-flex justify-content-between border-top border-secondary pt-3">
                        <a href="index.php" class="btn btn-outline-light"><i class="bi bi-x-circle me-1"></i> Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 btn-success" style="background: var(--success-color); border-color: var(--success-color);"><i class="bi bi-check2-circle me-1"></i> Save & Generate Bill</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Product list in JSON to read on client side -->
<script>
const availableProducts = <?php echo json_encode($products); ?>;
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('items-container');
    const btnAddItem = document.getElementById('btn-add-item');
    const billingForm = document.getElementById('billing-form');

    // Add first row automatically
    addNewRow();

    btnAddItem.addEventListener('click', () => {
        addNewRow();
    });

    function addNewRow() {
        const rowId = 'row-' + Date.now();
        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.className = 'billing-row';

        let options = '<option value="0" disabled selected>-- Choose Product --</option>';
        availableProducts.forEach(p => {
            options += `<option value="${p.id}" data-price="${p.unit_price}" data-stock="${p.quantity}">${p.name} (SKU: ${p.sku})</option>`;
        });

        tr.innerHTML = `
            <td>
                <select class="form-select glass-select select-product" name="prod_id[]" required>
                    ${options}
                </select>
            </td>
            <td class="text-end text-muted font-monospace stock-cell">-</td>
            <td>
                <input type="number" min="1" value="1" class="form-control glass-input input-qty" name="prod_qty[]" required disabled>
            </td>
            <td>
                <input type="number" step="0.01" min="0" value="0.00" class="form-control glass-input input-price" name="prod_price[]" required disabled>
            </td>
            <td>
                <select class="form-select glass-select select-gst" name="prod_gst[]" required disabled>
                    <option value="0">0%</option>
                    <option value="5">5%</option>
                    <option value="12">12%</option>
                    <option value="18" selected>18%</option>
                    <option value="28">28%</option>
                </select>
            </td>
            <td class="text-end text-light fw-semibold font-monospace amount-cell">₹0.00</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="bi bi-trash"></i></button>
            </td>
        `;

        container.appendChild(tr);

        // Attach listeners
        const selProduct = tr.querySelector('.select-product');
        const inpQty = tr.querySelector('.input-qty');
        const inpPrice = tr.querySelector('.input-price');
        const selGst = tr.querySelector('.select-gst');
        const btnRemove = tr.querySelector('.btn-remove-row');

        selProduct.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const stock = parseInt(selectedOption.getAttribute('data-stock') || '0');
            const price = parseFloat(selectedOption.getAttribute('data-price') || '0.00');

            const stockCell = tr.querySelector('.stock-cell');
            stockCell.textContent = stock;
            if (stock <= 0) {
                stockCell.className = 'text-end text-danger fw-bold font-monospace stock-cell';
            } else if (stock <= 10) {
                stockCell.className = 'text-end text-warning fw-bold font-monospace stock-cell';
            } else {
                stockCell.className = 'text-end text-success fw-bold font-monospace stock-cell';
            }

            // Enable inputs
            inpQty.disabled = false;
            inpPrice.disabled = false;
            selGst.disabled = false;

            // Fill default price and max stock limit
            inpPrice.value = price.toFixed(2);
            inpQty.max = stock;
            if (stock > 0) inpQty.value = 1;
            else inpQty.value = 0;

            calculateRowTotal(tr);
        });

        inpQty.addEventListener('input', () => calculateRowTotal(tr));
        inpPrice.addEventListener('input', () => calculateRowTotal(tr));
        selGst.addEventListener('change', () => calculateRowTotal(tr));

        btnRemove.addEventListener('click', () => {
            // Ensure at least one row remains
            if (container.querySelectorAll('.billing-row').length > 1) {
                tr.remove();
                updateBillSummary();
            } else {
                alert('An invoice must have at least one product line.');
            }
        });
    }

    function calculateRowTotal(row) {
        const qty = parseInt(row.querySelector('.input-qty').value || '0');
        const price = parseFloat(row.querySelector('.input-price').value || '0.00');
        const gstRate = parseFloat(row.querySelector('.select-gst').value || '0.00');

        const subtotal = qty * price;
        const gstAmount = subtotal * (gstRate / 100.0);
        const total = subtotal + gstAmount;

        row.querySelector('.amount-cell').textContent = '₹' + total.toFixed(2);
        row.setAttribute('data-subtotal', subtotal.toFixed(2));
        row.setAttribute('data-gst', gstAmount.toFixed(2));
        row.setAttribute('data-total', total.toFixed(2));

        updateBillSummary();
    }

    function updateBillSummary() {
        let billSubtotal = 0.00;
        let billGst = 0.00;
        let billGrandTotal = 0.00;

        container.querySelectorAll('.billing-row').forEach(row => {
            billSubtotal += parseFloat(row.getAttribute('data-subtotal') || '0.00');
            billGst += parseFloat(row.getAttribute('data-gst') || '0.00');
            billGrandTotal += parseFloat(row.getAttribute('data-total') || '0.00');
        });

        document.getElementById('summary-subtotal').textContent = '₹' + billSubtotal.toFixed(2);
        document.getElementById('summary-gst').textContent = '₹' + billGst.toFixed(2);
        document.getElementById('summary-gst-split').textContent = `₹${(billGst / 2.0).toFixed(2)} / ₹${(billGst / 2.0).toFixed(2)}`;
        document.getElementById('summary-grandtotal').textContent = '₹' + billGrandTotal.toFixed(2);
    }
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
