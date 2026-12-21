<?php
// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access forbidden.");
}

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';

define('CACHE_FILE', ROOT_PATH . 'ai/forecast_cache.json');
define('CACHE_LIFETIME_SECONDS', 300); // 5 minutes cache

function getDemandForecast($force_refresh = false) {
    $now = time();
    
    // Check if cache exists and is fresh
    if (!$force_refresh && file_exists(CACHE_FILE)) {
        $cache_time = filemtime(CACHE_FILE);
        if (($now - $cache_time) < CACHE_LIFETIME_SECONDS) {
            $cached_data = json_decode(file_get_contents(CACHE_FILE), true);
            if ($cached_data && isset($cached_data['status']) && $cached_data['status'] === 'success') {
                return $cached_data['results'];
            }
        }
    }
    
    // Cache is stale or forced refresh -> execute forecasting
    return runPythonForecaster();
}

function runPythonForecaster() {
    try {
        $db = Database::getInstance()->getConnection();
        
        // 1. Export Products to CSV
        $p_csv_path = ROOT_PATH . 'ai/products_temp.csv';
        $p_file = fopen($p_csv_path, 'w');
        fputcsv($p_file, ['id', 'sku', 'name', 'quantity', 'min_stock_level']);
        
        $products = $db->query("SELECT id, sku, name, quantity, min_stock_level FROM products")->fetchAll();
        foreach ($products as $prod) {
            fputcsv($p_file, [$prod['id'], $prod['sku'], $prod['name'], $prod['quantity'], $prod['min_stock_level']]);
        }
        fclose($p_file);
        
        // 2. Export Sales History to CSV
        $s_csv_path = ROOT_PATH . 'ai/sales_temp.csv';
        $s_file = fopen($s_csv_path, 'w');
        fputcsv($s_file, ['product_id', 'quantity', 'sale_date', 'unit_price']);
        
        $sales = $db->query("SELECT product_id, quantity, sale_date, unit_price FROM sales_history")->fetchAll();
        foreach ($sales as $sale) {
            fputcsv($s_file, [$sale['product_id'], $sale['quantity'], $sale['sale_date'], $sale['unit_price']]);
        }
        fclose($s_file);
        
        // 3. Assemble Command Line securely
        // Use double quotes to safely encapsulate paths in Windows environment
        $py_script = ROOT_PATH . 'ai/forecaster.py';
        $command = 'python "' . $py_script . '" "' . $p_csv_path . '" "' . $s_csv_path . '"';
        
        // Execute Python
        $output_json = shell_exec($command);
        
        // Cleanup temporary files
        if (file_exists($p_csv_path)) unlink($p_csv_path);
        if (file_exists($s_csv_path)) unlink($s_csv_path);
        
        if (empty($output_json)) {
            logMessage('ERROR', "Python forecaster returned empty response.");
            return false;
        }
        
        $results = json_decode($output_json, true);
        if (!$results || !isset($results['status'])) {
            logMessage('ERROR', "Failed to parse Python forecaster output JSON: " . substr($output_json, 0, 200));
            return false;
        }
        
        if ($results['status'] === 'error') {
            logMessage('ERROR', "Python forecaster error: " . $results['message']);
            return false;
        }
        
        // Cache success results
        file_put_contents(CACHE_FILE, $output_json);
        
        logMessage('INFO', "AI Demand Forecasting recalculation completed successfully.");
        return $results['results'];
        
    } catch (Exception $e) {
        logMessage('ERROR', "PHP AI execution failed: " . $e->getMessage());
        return false;
    }
}
