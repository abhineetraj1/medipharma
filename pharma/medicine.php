<?php
error_reporting(E_ERROR | E_PARSE);
date_default_timezone_set('UTC');
function read_collection($db) {
    if (!file_exists($db . ".json")) {
        file_put_contents($db . ".json", json_encode([], JSON_PRETTY_PRINT));
    }
    $a = file_get_contents($db . ".json");
    return json_decode($a, true);
}
function write_collection($db, $entry) {
    $data = read_collection($db);
    array_push($data, $entry);
    $file = fopen($db . ".json", "w");
    fwrite($file, json_encode($data, JSON_PRETTY_PRINT));
    fclose($file);
}
function update_collection_data($db, $data) {
    $file = fopen($db . ".json", "w");
    fwrite($file, json_encode($data, JSON_PRETTY_PRINT));
    fclose($file);
}
function find_collection($db, $criteria) {
    $data = read_collection($db);
    foreach ($data as $entry) {
        $match = true;
        foreach ($criteria as $key => $value) {
            if (!isset($entry[$key]) || $entry[$key] !== $value) {
                $match = false;
                break;
            }
        }
        if ($match) {
            return $entry;
        }
    }
    return null;
}
function find_many_collections($db, $criteria) {
    $data = read_collection($db);
    $results = [];
    foreach ($data as $entry) {
        $match = true;
        foreach ($criteria as $key => $value) {
            if (!isset($entry[$key]) || $entry[$key] !== $value) {
                $match = false;
                break;
            }
        }
        if ($match) {
            $results[] = $entry;
        }
    }
    return $results;
}
function update_collection_item($db, $identifierKey, $identifierValue, $updatedEntry) {
    $data = read_collection($db);
    $found = false;
    foreach ($data as $key => $entry) {
        if (isset($entry[$identifierKey]) && $entry[$identifierKey] === $identifierValue) {
            $data[$key] = $updatedEntry;
            $found = true;
            break;
        }
    }
    if ($found) {
        update_collection_data($db, $data);
        return true;
    }
    return false;
}
function delete_collection_item($db, $identifierKey, $identifierValue) {
    $data = read_collection($db);
    $newData = [];
    $found = false;
    foreach ($data as $entry) {
        if (isset($entry[$identifierKey]) && $entry[$identifierKey] === $identifierValue) {
            $found = true;
        } else {
            $newData[] = $entry;
        }
    }
    if ($found) {
        update_collection_data($db, $newData);
        return true;
    }
    return false;
}
$ACTION_SUCCESS = '';
$ACTION_ERROR = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'add_stock':
                $newItem = [
                    'id' => 'stock_' . uniqid(),
                    'name' => htmlspecialchars($_POST['name']),
                    'quantity' => (int)$_POST['quantity'],
                    'purchase_cost' => (float)$_POST['purchase_cost'],
                    'price_per_unit' => (float)$_POST['price_per_unit'],
                    'expiry' => htmlspecialchars($_POST['expiry']),
                ];
                write_collection('inventory', $newItem);
                $ACTION_SUCCESS = "Stock item '{$newItem['name']}' added successfully.";
                break;
            case 'add_expense':
                $newExpense = [
                    'id' => 'exp_' . uniqid(),
                    'name' => htmlspecialchars($_POST['name']),
                    'amount' => (float)$_POST['amount'],
                    'date' => date('Y-m-d'),
                ];
                write_collection('expenses', $newExpense);
                $ACTION_SUCCESS = "Expense '{$newExpense['name']}' added successfully.";
                break;
            case 'delete_expense':
                $expenseId = $_POST['id'];
                delete_collection_item('expenses', 'id', $expenseId);
                $ACTION_SUCCESS = "Expense deleted successfully.";
                break;
            case 'add_invoice':
                $items = $_POST['items'];
                $customerName = htmlspecialchars($_POST['customer_name']);
                $customerPhone = htmlspecialchars($_POST['customer_phone']);
                $customerAge = (int)$_POST['customer_age'];
                $discount = (float)$_POST['discount'];
                $tax = (float)$_POST['tax'];
                $invoiceItems = [];
                $subTotal = 0;
                $totalCost = 0;
                foreach ($items['name'] as $key => $name) {
                    $quantity = (int)$items['quantity'][$key];
                    if ($quantity <= 0) continue;
                    $stockItem = find_collection('inventory', ['name' => $name]);
                    if (!$stockItem) {
                        throw new Exception("Item '{$name}' not found in stock.");
                    }
                    if ($stockItem['quantity'] < $quantity) {
                        throw new Exception("Not enough stock for '{$name}'. Available: {$stockItem['quantity']}.");
                    }
                    $pricePerUnit = $stockItem['price_per_unit'];
                    $itemTotal = $pricePerUnit * $quantity;
                    $subTotal += $itemTotal;
                    $totalCost += $stockItem['purchase_cost'] * $quantity;
                    $invoiceItems[] = [
                        'name' => $name,
                        'quantity' => $quantity,
                        'price_per_unit' => $pricePerUnit,
                        'total' => $itemTotal,
                    ];
                }
                $taxAmount = ($subTotal - $discount) * ($tax / 100);
                $grandTotal = ($subTotal - $discount) + $taxAmount;
                foreach ($invoiceItems as $item) {
                    $stockItem = find_collection('inventory', ['name' => $item['name']]);
                    $stockItem['quantity'] -= $item['quantity'];
                    update_collection_item('inventory', 'id', $stockItem['id'], $stockItem);
                }
                $newInvoice = [
                    'id' => 'inv_' . uniqid(),
                    'date' => date('Y-m-d'),
                    'customer_name' => $customerName,
                    'customer_phone' => $customerPhone,
                    'customer_age' => $customerAge,
                    'items' => $invoiceItems,
                    'sub_total' => $subTotal,
                    'discount' => $discount,
                    'tax' => $tax,
                    'tax_amount' => $taxAmount,
                    'grand_total' => $grandTotal,
                    'total_cost' => $totalCost,
                    'profit' => $grandTotal - $totalCost,
                ];
                write_collection('invoices', $newInvoice);
                $customer = find_collection('customers', ['phone' => $customerPhone]);
                if (!$customer) {
                    $customer = [
                        'id' => 'cust_' . uniqid(),
                        'name' => $customerName,
                        'phone' => $customerPhone,
                        'age' => $customerAge,
                        'total_spent' => 0,
                        'order_count' => 0,
                        'history' => [],
                    ];
                }
                $customer['total_spent'] += $grandTotal;
                $customer['order_count'] += 1;
                $customer['history'][] = $newInvoice['id'];
                if (find_collection('customers', ['phone' => $customerPhone])) {
                    update_collection_item('customers', 'phone', $customerPhone, $customer);
                } else {
                    write_collection('customers', $customer);
                }
                $ACTION_SUCCESS = "Invoice {$newInvoice['id']} created successfully.";
                break;
        }
    } catch (Exception $e) {
        $ACTION_ERROR = $e->getMessage();
    }
    if ($ACTION_SUCCESS && !$ACTION_ERROR) {
        $view = $_GET['view'] ?? 'dashboard';
        header("Location: medicine.php?view=$view&success=" . urlencode($ACTION_SUCCESS));
        exit;
    }
}
if (isset($_GET['success'])) {
    $ACTION_SUCCESS = htmlspecialchars($_GET['success']);
}
if (isset($_GET['error'])) {
    $ACTION_ERROR = htmlspecialchars($_GET['error']);
}

if (isset($_GET['detail']) && isset($_GET['id'])) {
    $detailType = $_GET['detail'];
    $id = $_GET['id'];
    $record = null;
    if ($detailType === 'invoice') {
        $record = find_collection('invoices', ['id' => $id]);
    } elseif ($detailType === 'stock') {
        $record = find_collection('inventory', ['id' => $id]);
    } elseif ($detailType === 'customer') {
        $record = find_collection('customers', ['id' => $id]);
    }
    if ($record) {
        echo "<div id='detail-modal' class='modal' style='display:block;'>";
        echo "<div class='modal-content'>";
        echo "<div class='modal-header'>";
        if ($detailType === 'invoice') echo "<h2>Invoice Details</h2>";
        elseif ($detailType === 'stock') echo "<h2>Stock Item Details</h2>";
        else echo "<h2>Customer Details</h2>";
        echo "<button class='close-modal' onclick=\"document.getElementById('detail-modal').style.display='none';\">&times;</button>";
        echo "</div>";

        echo "<div style='line-height:1.6;'>";

        if ($detailType === 'invoice') {
            echo "<p><strong>Invoice ID:</strong> {$record['id']}</p>";
            echo "<p><strong>Date:</strong> {$record['date']}</p>";
            echo "<p><strong>Customer:</strong> {$record['customer_name']} ({$record['customer_phone']})</p>";
            if (!empty($record['customer_age'])) echo "<p><strong>Age:</strong> {$record['customer_age']}</p>";

            echo "<h3 style='margin-top:1.2rem;'>Items</h3><ul style='padding-left:1.2rem;'>";
            foreach ($record['items'] as $item) {
                echo "<li>{$item['name']} × {$item['quantity']} @ \${$item['price_per_unit']} = \${$item['total']}</li>";
            }
            echo "</ul>";

            echo "<div style='margin-top:1rem; padding-top:1rem; border-top:1px solid #eee;'>";
            echo "<p><strong>Subtotal:</strong> $" . number_format($record['sub_total'], 2) . "</p>";
            echo "<p><strong>Discount:</strong> $" . number_format($record['discount'], 2) . "</p>";
            echo "<p><strong>Tax ({$record['tax']}%):</strong> $" . number_format($record['tax_amount'], 2) . "</p>";
            echo "<p><strong>Grand Total:</strong> <strong style='color:#e76f51;'>$" . number_format($record['grand_total'], 2) . "</strong></p>";
            echo "<p><strong>Profit:</strong> <span style='color:" . ($record['profit'] >= 0 ? "#2a9d8f" : "#e76f51") . ";'>\$" . number_format($record['profit'], 2) . "</span></p>";
            echo "</div>";
        }

        elseif ($detailType === 'stock') {
            echo "<p><strong>Item Name:</strong> {$record['name']}</p>";
            echo "<p><strong>Current Quantity:</strong> {$record['quantity']}</p>";
            echo "<p><strong>Purchase Cost (per unit):</strong> $" . number_format($record['purchase_cost'], 2) . "</p>";
            echo "<p><strong>Sale Price (per unit):</strong> $" . number_format($record['price_per_unit'], 2) . "</p>";
            echo "<p><strong>Expiry Date:</strong> " . (!empty($record['expiry']) ? $record['expiry'] : "N/A") . "</p>";
        }

        elseif ($detailType === 'customer') {
            echo "<p><strong>Name:</strong> {$record['name']}</p>";
            echo "<p><strong>Phone:</strong> {$record['phone']}</p>";
            echo "<p><strong>Age:</strong> " . (!empty($record['age']) ? $record['age'] : "Not provided") . "</p>";
            echo "<p><strong>Total Orders:</strong> {$record['order_count']}</p>";
            echo "<p><strong>Total Spent:</strong> $" . number_format($record['total_spent'], 2) . "</p>";
            if (!empty($record['history'])) {
                echo "<h3 style='margin-top:1.2rem;'>Recent Invoices</h3><ul style='padding-left:1.2rem;'>";
                $recent = array_slice($record['history'], -3);
                foreach (array_reverse($recent) as $invId) {
                    echo "<li>{$invId}</li>";
                }
                if (count($record['history']) > 3) {
                    echo "<li style='color:#778da9;'>+ " . (count($record['history']) - 3) . " more</li>";
                }
                echo "</ul>";
            }
        }

        echo "</div>";
        echo "<button class='btn btn-primary' onclick=\"document.getElementById('detail-modal').style.display='none';\" style='margin-top:1.5rem;'>Close</button>";
        echo "</div></div>";
    }
}

function handle_export($type) {
    $data = read_collection($type);
    if (empty($data)) {
        return;
    }
    $filename = "export_{$type}_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    if ($type === 'inventory') {
        fputcsv($output, ['ID', 'Name', 'Quantity', 'Purchase Cost', 'Price Per Unit', 'Expiry']);
        foreach ($data as $row) {
            fputcsv($output, [$row['id'], $row['name'], $row['quantity'], $row['purchase_cost'], $row['price_per_unit'], $row['expiry']]);
        }
    } elseif ($type === 'sales') {
        $invoices = read_collection('invoices');
        fputcsv($output, ['Invoice ID', 'Date', 'Customer Name', 'Customer Phone', 'Sub Total', 'Discount', 'Tax', 'Grand Total', 'Profit']);
        foreach ($invoices as $row) {
            fputcsv($output, [$row['id'], $row['date'], $row['customer_name'], $row['customer_phone'], $row['sub_total'], $row['discount'], $row['tax'], $row['grand_total'], $row['profit']]);
        }
    } elseif ($type === 'financial') {
        $expenses = read_collection('expenses');
        fputcsv($output, ['ID', 'Name', 'Amount', 'Date']);
        foreach ($expenses as $row) {
            fputcsv($output, [$row['id'], $row['name'], $row['amount'], $row['date']]);
        }
    }
    fclose($output);
    exit;
}
if (isset($_GET['export'])) {
    handle_export($_GET['export']);
}
$view = $_GET['view'] ?? 'dashboard';
$inventory = read_collection('inventory');
$invoices = read_collection('invoices');
$expenses = read_collection('expenses');
$customers = read_collection('customers');
function predict_next_week_sales($invoices) {
    $dailyTotals = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dailyTotals[$date] = 0;
    }
    $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
    foreach ($invoices as $invoice) {
        if ($invoice['date'] >= $sevenDaysAgo) {
            $dailyTotals[$invoice['date']] += $invoice['grand_total'];
        }
    }
    $values = array_values($dailyTotals);
    $avg = count($values) > 0 ? array_sum($values) / count($values) : 0;
    $trend = 0;
    if (count($values) >= 2) {
        $trend = ($values[count($values)-1] - $values[0]) / max(1, count($values)-1);
    }
    $prediction = ($avg + $trend) * 7;
    return round(max(0, $prediction), 2);
}
function predict_low_stock_items($inventory, $invoices) {
    $itemUsage = [];
    $thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
    foreach ($invoices as $invoice) {
        if ($invoice['date'] >= $thirtyDaysAgo) {
            foreach ($invoice['items'] as $item) {
                $name = $item['name'];
                $itemUsage[$name] = ($itemUsage[$name] ?? 0) + $item['quantity'];
            }
        }
    }
    $lowRisk = [];
    foreach ($inventory as $item) {
        $name = $item['name'];
        $usedLast30 = $itemUsage[$name] ?? 0;
        $dailyAvg = $usedLast30 / 30;
        $daysUntilEmpty = $dailyAvg > 0 ? $item['quantity'] / $dailyAvg : 999;
        if ($daysUntilEmpty < 14) {
            $lowRisk[] = array_merge($item, ['days_until_empty' => round($daysUntilEmpty)]);
        }
    }
    usort($lowRisk, fn($a, $b) => $a['days_until_empty'] <=> $b['days_until_empty']);
    return $lowRisk;
}
function getDashboardStats($invoices, $expenses, $inventory) {
    $stats = [
        'total_revenue' => 0,
        'profit' => 0,
        'misc_expenditure' => 0,
        'total_purchase_cost' => 0,
        'expiring_soon' => [],
        'low_stock' => [],
        'item_sales' => [],
        'sales_last_7_days' => [],
        'predicted_next_week_sales' => predict_next_week_sales($invoices),
        'predicted_low_stock_items' => predict_low_stock_items($inventory, $invoices),
    ];
    $thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
    $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
    foreach ($invoices as $invoice) {
        if ($invoice['date'] >= $thirtyDaysAgo) {
            $stats['total_revenue'] += $invoice['grand_total'];
            $stats['profit'] += $invoice['profit'];
        }
        foreach ($invoice['items'] as $item) {
            $stats['item_sales'][$item['name']] = ($stats['item_sales'][$item['name']] ?? 0) + $item['quantity'];
        }
    }
    foreach ($expenses as $expense) {
        if ($expense['date'] >= $thirtyDaysAgo) {
            $stats['misc_expenditure'] += $expense['amount'];
        }
    }
    $stats['profit'] -= $stats['misc_expenditure'];
    foreach ($inventory as $item) {
        $stats['total_purchase_cost'] += $item['purchase_cost'] * $item['quantity'];
        if ($item['quantity'] > 0 && $item['quantity'] < 10) {
            $stats['low_stock'][] = $item;
        }
        $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));
        if ($item['expiry'] <= $thirtyDaysFromNow && $item['expiry'] >= date('Y-m-d')) {
            $stats['expiring_soon'][] = $item;
        }
    }
    arsort($stats['item_sales']);
    $dailySales = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dailySales[$date] = 0;
    }
    foreach ($invoices as $invoice) {
        if ($invoice['date'] >= $sevenDaysAgo) {
            $dailySales[$invoice['date']] = ($dailySales[$invoice['date']] ?? 0) + $invoice['grand_total'];
        }
    }
    $stats['sales_last_7_days'] = $dailySales;
    return $stats;
}
$dashboardData = getDashboardStats($invoices, $expenses, $inventory);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <style>
        :root {
            --color-dark-blue: #0d1b2a;
            --color-blue: #1b263b;
            --color-mid-blue: #415a77;
            --color-light-blue: #778da9;
            --color-white: #ffffff;
            --color-bg: #f5f7fa;
            --color-grey: #e0e1dd;
            --color-text: #333;
            --color-success: #2a9d8f;
            --color-warning: #e9c46a;
            --color-danger: #e76f51;
            --font-header: 'Playfair Display', serif;
            --font-body: 'Inter', sans-serif;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            --radius: 12px;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: var(--font-body);
            background-color: var(--color-bg);
            color: var(--color-text);
            display: flex;
            min-height: 100vh;
            font-size: 16px;
        }
        .sidebar {
            width: 250px;
            background-color: var(--color-dark-blue);
            color: var(--color-white);
            padding: 2rem 1rem;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100%;
            top: 0;
            left: 0;
            transition: transform 0.3s ease;
        }
        .sidebar-header {
            font-family: var(--font-header);
            font-size: 2rem;
            text-align: center;
            margin-bottom: 2rem;
            color: var(--color-white);
        }
        .sidebar-nav {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            text-decoration: none;
            color: var(--color-light-blue);
            border-radius: 8px;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active {
            background-color: var(--color-blue);
            color: var(--color-white);
        }
        .sidebar-nav a .material-icons-sharp {
            font-size: 1.5rem;
        }
        .main-content {
            flex-grow: 1;
            margin-left: 250px;
            padding: 2rem 3rem;
            transition: margin-left 0.3s ease;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .page-header h1 {
            font-family: var(--font-header);
            font-size: 2.5rem;
            color: var(--color-dark-blue);
        }
        .btn {
            padding: 0.75rem 1.5rem;
            font-family: var(--font-body);
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-primary {
            background-color: var(--color-mid-blue);
            color: var(--color-white);
        }
        .btn-primary:hover {
            background-color: var(--color-blue);
        }
        .btn-danger {
            background-color: var(--color-danger);
            color: var(--color-white);
        }
        .btn-danger:hover {
            opacity: 0.8;
        }
        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .card {
            background-color: var(--color-white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .card-header h3 {
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--color-mid-blue);
        }
        .card-body h2 {
            font-family: var(--font-body);
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--color-dark-blue);
        }
        .card-body .change {
            font-size: 0.9rem;
            font-weight: 500;
            margin-top: 0.5rem;
        }
        .change.positive { color: var(--color-success); }
        .change.negative { color: var(--color-danger); }
        .card.full-width {
            grid-column: 1 / -1;
        }
        .alert-list .alert-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--color-grey);
            flex-wrap: wrap;
        }
        .alert-list .alert-item:last-child {
            border-bottom: none;
        }
        .alert-item .name { font-weight: 600; }
        .alert-item .value { font-weight: 500; padding: 0.25rem 0.5rem; border-radius: 6px; }
        .alert-item .value.low { background-color: #fef2f2; color: #b91c1c; }
        .alert-item .value.expiring { background-color: #fffbeb; color: #b45309; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .data-table th, .data-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--color-grey);
            white-space: nowrap;
        }
        .data-table th {
            font-weight: 600;
            color: var(--color-mid-blue);
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        .data-table tr:last-child td {
            border-bottom: none;
        }
        .data-table tr:hover {
            background-color: var(--color-bg);
        }
        .data-table .actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .data-table .actions .btn {
            padding: 0.5rem;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
        }
        .modal-content {
            background-color: var(--color-white);
            margin: 10% auto;
            padding: 2rem;
            border-radius: var(--radius);
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .modal-header h2 {
            font-family: var(--font-header);
            font-size: 1.8rem;
            color: var(--color-dark-blue);
        }
        .close-modal {
            font-size: 2rem;
            color: var(--color-mid-blue);
            cursor: pointer;
            border: none;
            background: none;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--color-mid-blue);
        }
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--color-grey);
            border-radius: 8px;
            font-size: 1rem;
            font-family: var(--font-body);
        }
        .form-row {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .form-row .form-group {
            flex: 1;
            min-width: 200px;
        }
        #invoice-items-container .invoice-item {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        #invoice-items-container .invoice-item .form-group {
            margin-bottom: 0;
            flex: 1;
            min-width: 150px;
        }
        #invoice-items-container .item-name { flex: 3; }
        #invoice-items-container .item-qty { flex: 1; }
        .btn-sm {
            padding: 0.5rem;
            font-size: 0.8rem;
        }
        .notification {
            position: fixed;
            top: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            z-index: 1000;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            opacity: 0;
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }
        .notification.show {
            opacity: 1;
            transform: translateY(0);
        }
        .notification.success { background-color: var(--color-success); color: var(--color-white); }
        .notification.error { background-color: var(--color-danger); color: var(--color-white); }
        .hamburger {
            display: none;
            background: none;
            border: none;
            color: var(--color-dark-blue);
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 10;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            .hamburger {
                display: block;
            }
            .page-header {
                gap: 1rem;
            }
            .page-header h1 {
                font-size: 1.8rem;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            .modal-content {
                margin: 5% auto;
                width: 95%;
                padding: 1.5rem;
            }
            .data-table th, .data-table td {
                padding: 0.75rem;
                font-size: 0.9rem;
            }
            .btn {
                padding: 0.6rem 1rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <nav class="sidebar" id="sidebar">
        <h2 class="sidebar-header">Pharma.</h2>
        <ul class="sidebar-nav">
            <li>
                <a href="?view=dashboard" class="<?php echo $view === 'dashboard' ? 'active' : ''; ?>">
                    <span class="material-icons-sharp">dashboard</span>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="?view=invoices" class="<?php echo $view === 'invoices' ? 'active' : ''; ?>">
                    <span class="material-icons-sharp">receipt_long</span>
                    Invoices
                </a>
            </li>
            <li>
                <a href="?view=inventory" class="<?php echo $view === 'inventory' ? 'active' : ''; ?>">
                    <span class="material-icons-sharp">inventory_2</span>
                    Stock
                </a>
            </li>
            <li>
                <a href="?view=expenses" class="<?php echo $view === 'expenses' ? 'active' : ''; ?>">
                    <span class="material-icons-sharp">account_balance_wallet</span>
                    Expenses
                </a>
            </li>
            <li>
                <a href="?view=customers" class="<?php echo $view === 'customers' ? 'active' : ''; ?>">
                    <span class="material-icons-sharp">people</span>
                    Customers
                </a>
            </li>
            <li>
                <a href="/logout.php" class="<?php echo $view === 'customers' ? 'active' : ''; ?>">
                    <span class="material-icons-sharp">logout</span>
                    logout
                </a>
            </li>
        </ul>
    </nav>
    <main class="main-content">
        <?php if ($view === 'dashboard'): ?>
            <div class="page-header">
                <h1>Dashboard</h1>
                <button class="hamburger" id="menu-toggle"><span class="material-icons-sharp">menu</span></button>
            </div>
            <div class="grid-container">
                <div class="card">
                    <div class="card-header"><h3>Total Revenue (30 Days)</h3></div>
                    <div class="card-body">
                        <h2>$<?php echo number_format($dashboardData['total_revenue'], 2); ?></h2>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Profit / Loss (30 Days)</h3></div>
                    <div class="card-body">
                        <h2 class="<?php echo $dashboardData['profit'] >= 0 ? 'positive' : 'negative'; ?>">
                            $<?php echo number_format($dashboardData['profit'], 2); ?>
                        </h2>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Misc. Expenses (30 Days)</h3></div>
                    <div class="card-body">
                        <h2>$<?php echo number_format($dashboardData['misc_expenditure'], 2); ?></h2>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Total Stock Value</h3></div>
                    <div class="card-body">
                        <h2>$<?php echo number_format($dashboardData['total_purchase_cost'], 2); ?></h2>
                    </div>
                </div>
                <div class="card full-width">
                    <div class="card-header"><h3>Sales (Last 7 Days)</h3></div>
                    <div class="card-body">
                        <canvas id="salesChart" style="height: 200px;"></canvas>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Quick Alerts</h3></div>
                    <div class="card-body alert-list">
                        <?php if (empty($dashboardData['low_stock'])): ?>
                            <p>No low stock alerts.</p>
                        <?php else: ?>
                            <?php foreach ($dashboardData['low_stock'] as $item): ?>
                                <div class="alert-item">
                                    <span class="name"><?php echo $item['name']; ?></span>
                                    <span class="value low">Low Stock (<?php echo $item['quantity']; ?>)</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (empty($dashboardData['expiring_soon'])): ?>
                            <p style="margin-top: 1rem;">No items expiring soon.</p>
                        <?php else: ?>
                            <?php foreach ($dashboardData['expiring_soon'] as $item): ?>
                                <div class="alert-item">
                                    <span class="name"><?php echo $item['name']; ?></span>
                                    <span class="value expiring">Expires <?php echo $item['expiry']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Top Selling Items (All Time)</h3></div>
                    <div class="card-body alert-list">
                        <?php $topItems = array_slice($dashboardData['item_sales'], 0, 5, true); ?>
                        <?php if (empty($topItems)): ?>
                            <p>No sales data yet.</p>
                        <?php else: ?>
                            <?php foreach ($topItems as $name => $qty): ?>
                                <div class="alert-item">
                                    <span class="name"><?php echo $name; ?></span>
                                    <span class="value"><?php echo $qty; ?> Sold</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Predictive Analytics</h3></div>
                    <div class="card-body">
                        <div style="margin-bottom:1rem;">
                            <strong>Projected Sales (Next 7 Days):</strong><br/>
                            <span style="font-size:1.2rem;">$<?php echo number_format($dashboardData['predicted_next_week_sales'], 2); ?></span>
                        </div>
                        <div>
                            <strong>Items at Risk of Stock-Out (Next 14 Days):</strong><br/>
                            <?php if (empty($dashboardData['predicted_low_stock_items'])): ?>
                                <span>No items predicted to run low.</span>
                            <?php else: ?>
                                <ul style="padding-left:1.2rem; margin-top:0.5rem;">
                                    <?php foreach ($dashboardData['predicted_low_stock_items'] as $item): ?>
                                        <li><?php echo $item['name']; ?> (<?php echo $item['days_until_empty']; ?> days left)</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card full-width">
                    <div class="card-header">
                        <h3>Recent Invoices</h3>
                        <a href="?view=invoices" class="btn btn-primary" style="padding: 0.5rem 1rem;">View All</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Invoice ID</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $recentInvoices = array_slice(array_reverse($invoices), 0, 5); ?>
                                <?php if (empty($recentInvoices)): ?>
                                    <tr><td colspan="5" style="text-align: center;">No invoices found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentInvoices as $invoice): ?>
                                    <tr>
                                        <td><?php echo $invoice['id']; ?></td>
                                        <td><?php echo $invoice['customer_name']; ?></td>
                                        <td><?php echo $invoice['date']; ?></td>
                                        <td>$<?php echo number_format($invoice['grand_total'], 2); ?></td>
                                        <td class="actions">
                                            <a href="?detail=invoice&id=<?php echo $invoice['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($view === 'inventory'): ?>
            <div class="page-header">
                <h1>Stock / Inventory</h1>
                <div>
                    <a href="?export=inventory" class="btn btn-primary" style="background-color: var(--color-success);">
                        <span class="material-icons-sharp">download</span> Export CSV
                    </a>
                    <button class="btn btn-primary" data-modal-target="#addStockModal">
                        <span class="material-icons-sharp">add</span> Add Stock
                    </button>
                </div>
            </div>
            <div class="card full-width">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Quantity</th>
                            <th>Purchase Cost (Unit)</th>
                            <th>Sale Price (Unit)</th>
                            <th>Expiry Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($inventory)): ?>
                            <tr><td colspan="6" style="text-align: center;">No stock items found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($inventory as $item): ?>
                            <tr>
                                <td><?php echo $item['name']; ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>$<?php echo number_format($item['purchase_cost'], 2); ?></td>
                                <td>$<?php echo number_format($item['price_per_unit'], 2); ?></td>
                                <td><?php echo $item['expiry']; ?></td>
                                <td class="actions">
                                    <a href="?detail=stock&id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($view === 'invoices'): ?>
            <div class="page-header">
                <h1>Invoices</h1>
                <div>
                    <a href="?export=sales" class="btn btn-primary" style="background-color: var(--color-success);">
                        <span class="material-icons-sharp">download</span> Export Sales CSV
                    </a>
                    <button class="btn btn-primary" data-modal-target="#addInvoiceModal">
                        <span class="material-icons-sharp">add</span> Create Invoice
                    </button>
                </div>
            </div>
            <div class="card full-width">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Profit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($invoices)): ?>
                            <tr><td colspan="6" style="text-align: center;">No invoices found.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_reverse($invoices) as $invoice): ?>
                            <tr>
                                <td><?php echo $invoice['id']; ?></td>
                                <td><?php echo $invoice['date']; ?></td>
                                <td><?php echo $invoice['customer_name']; ?></td>
                                <td>$<?php echo number_format($invoice['grand_total'], 2); ?></td>
                                <td class="<?php echo $invoice['profit'] >= 0 ? 'positive' : 'negative'; ?>">
                                    $<?php echo number_format($invoice['profit'], 2); ?>
                                </td>
                                <td class="actions">
                                    <a href="?detail=invoice&id=<?php echo $invoice['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($view === 'expenses'): ?>
            <div class="page-header">
                <h1>Expenses</h1>
                <div>
                     <a href="?export=financial" class="btn btn-primary" style="background-color: var(--color-success);">
                        <span class="material-icons-sharp">download</span> Export CSV
                    </a>
                    <button class="btn btn-primary" data-modal-target="#addExpenseModal">
                        <span class="material-icons-sharp">add</span> Add Expense
                    </button>
                </div>
            </div>
            <div class="card full-width">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Expense Name</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($expenses)): ?>
                            <tr><td colspan="4" style="text-align: center;">No expenses found.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_reverse($expenses) as $expense): ?>
                            <tr>
                                <td><?php echo $expense['date']; ?></td>
                                <td><?php echo $expense['name']; ?></td>
                                <td>$<?php echo number_format($expense['amount'], 2); ?></td>
                                <td class="actions">
                                    <form method="POST" action="?view=expenses" onsubmit="return confirm('Are you sure?');">
                                        <input type="hidden" name="action" value="delete_expense">
                                        <input type="hidden" name="id" value="<?php echo $expense['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <span class="material-icons-sharp">delete</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($view === 'customers'): ?>
            <div class="page-header">
                <h1>Customers</h1>
            </div>
            <div class="card full-width">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Age</th>
                            <th>Total Orders</th>
                            <th>Total Spent</th>
                            <th>Purchasing Power</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                            <tr><td colspan="7" style="text-align: center;">No customers found.</td></tr>
                        <?php else: ?>
                            <?php 
                                usort($customers, function($a, $b) {
                                    return $b['total_spent'] <=> $a['total_spent'];
                                });
                                $maxSpent = $customers[0]['total_spent'] > 0 ? $customers[0]['total_spent'] : 1;
                            ?>
                            <?php foreach ($customers as $customer): ?>
                            <?php 
                                $power = ($customer['total_spent'] / $maxSpent) * 100;
                                $powerLabel = 'Low';
                                if ($power > 70) $powerLabel = 'High';
                                elseif ($power > 30) $powerLabel = 'Medium';
                            ?>
                            <tr>
                                <td><?php echo $customer['name']; ?></td>
                                <td><?php echo $customer['phone']; ?></td>
                                <td><?php echo $customer['age']; ?></td>
                                <td><?php echo $customer['order_count']; ?></td>
                                <td>$<?php echo number_format($customer['total_spent'], 2); ?></td>
                                <td><?php echo $powerLabel; ?></td>
                                <td class="actions">
                                    <a href="?detail=customer&id=<?php echo $customer['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
    <div id="addStockModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Stock</h2>
                <button class="close-modal" data-modal-target="#addStockModal">&times;</button>
            </div>
            <form method="POST" action="?view=inventory">
                <input type="hidden" name="action" value="add_stock">
                <div class="form-group">
                    <label for="stockName">Medicine Name</label>
                    <input type="text" class="form-control" id="stockName" name="name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="stockQty">Quantity</label>
                        <input type="number" class="form-control" id="stockQty" name="quantity" required min="1">
                    </div>
                    <div class="form-group">
                        <label for="stockExpiry">Expiry Date</label>
                        <input type="date" class="form-control" id="stockExpiry" name="expiry" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="stockCost">Purchase Cost (per unit)</label>
                        <input type="number" class="form-control" id="stockCost" name="purchase_cost" required step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label for="stockPrice">Sale Price (per unit)</label>
                        <input type="number" class="form-control" id="stockPrice" name="price_per_unit" required step="0.01" min="0">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Add Stock</button>
            </form>
        </div>
    </div>
    <div id="addExpenseModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Expense</h2>
                <button class="close-modal" data-modal-target="#addExpenseModal">&times;</button>
            </div>
            <form method="POST" action="?view=expenses">
                <input type="hidden" name="action" value="add_expense">
                <div class="form-group">
                    <label for="expenseName">Expense Name</label>
                    <input type="text" class="form-control" id="expenseName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="expenseAmount">Amount</label>
                    <input type="number" class="form-control" id="expenseAmount" name="amount" required step="0.01" min="0">
                </div>
                <button type="submit" class="btn btn-primary">Add Expense</button>
            </form>
        </div>
    </div>
    <div id="addInvoiceModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h2>Create New Invoice</h2>
                <button class="close-modal" data-modal-target="#addInvoiceModal">&times;</button>
            </div>
            <form method="POST" action="?view=invoices">
                <input type="hidden" name="action" value="add_invoice">
                <h3>Customer Details</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="custName">Customer Name</label>
                        <input type="text" class="form-control" id="custName" name="customer_name" required>
                    </div>
                    <div class="form-group">
                        <label for="custPhone">Phone</label>
                        <input type="tel" class="form-control" id="custPhone" name="customer_phone" required>
                    </div>
                    <div class="form-group">
                        <label for="custAge">Age</label>
                        <input type="number" class="form-control" id="custAge" name="customer_age">
                    </div>
                </div>
                <h3 style="margin-top: 1.5rem;">Items</h3>
                <div id="invoice-items-container">
                    <div class="invoice-item">
                        <div class="form-group item-name">
                            <label>Item Name</label>
                            <select name="items[name][]" class="form-control" required>
                                <option value="">Select Item</option>
                                <?php foreach ($inventory as $item): ?>
                                    <?php if ($item['quantity'] > 0): ?>
                                        <option value="<?php echo $item['name']; ?>"><?php echo $item['name']; ?> (In Stock: <?php echo $item['quantity']; ?>)</option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group item-qty">
                            <label>Quantity</label>
                            <input type="number" name="items[quantity][]" class="form-control" min="1" required>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeInvoiceItem(this)">
                            <span class="material-icons-sharp">remove</span>
                        </button>
                    </div>
                </div>
                <button type="button" id="add-invoice-item" class="btn btn-primary" style="margin-top: 1rem;">
                    <span class="material-icons-sharp">add</span> Add Item
                </button>
                <h3 style="margin-top: 1.5rem;">Totals</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="invDiscount">Discount ($)</label>
                        <input type="number" class="form-control" id="invDiscount" name="discount" value="0" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label for="invTax">Tax (%)</label>
                        <input type="number" class="form-control" id="invTax" name="tax" value="0" step="0.01" min="0">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Create Invoice</button>
            </form>
        </div>
    </div>
    <?php if ($ACTION_SUCCESS): ?>
        <div class="notification success show" id="notification-bar"><?php echo $ACTION_SUCCESS; ?></div>
    <?php endif; ?>
    <?php if ($ACTION_ERROR): ?>
        <div class="notification error show" id="notification-bar"><?php echo $ACTION_ERROR; ?></div>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalTriggers = document.querySelectorAll('[data-modal-target]');
            const modalCloses = document.querySelectorAll('.close-modal');
            modalTriggers.forEach(trigger => {
                trigger.addEventListener('click', () => {
                    const modal = document.querySelector(trigger.dataset.modalTarget);
                    if (modal) {
                        modal.style.display = 'block';
                    }
                });
            });
            modalCloses.forEach(close => {
                close.addEventListener('click', () => {
                    const modal = document.querySelector(close.dataset.modalTarget);
                    if (modal) {
                        modal.style.display = 'none';
                    }
                });
            });
            window.addEventListener('click', (event) => {
                if (event.target.classList.contains('modal')) {
                    event.target.style.display = 'none';
                }
            });
            const notification = document.getElementById('notification-bar');
            if (notification) {
                setTimeout(() => {
                    notification.classList.remove('show');
                }, 3000);
            }
            const menuToggle = document.getElementById('menu-toggle');
            const sidebar = document.getElementById('sidebar');
            if (menuToggle) {
                menuToggle.addEventListener('click', () => {
                    sidebar.classList.toggle('open');
                });
            }
            const addInvoiceItemBtn = document.getElementById('add-invoice-item');
            if (addInvoiceItemBtn) {
                addInvoiceItemBtn.addEventListener('click', addInvoiceItemRow);
            }
            <?php if ($view === 'dashboard'): ?>
            const salesChartCtx = document.getElementById('salesChart');
            if (salesChartCtx) {
                const salesData = <?php echo json_encode($dashboardData['sales_last_7_days']); ?>;
                new Chart(salesChartCtx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(salesData),
                        datasets: [{
                            label: 'Sales',
                            data: Object.values(salesData),
                            backgroundColor: 'rgba(65, 90, 119, 0.1)',
                            borderColor: 'rgba(65, 90, 119, 1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }
            <?php endif; ?>
            async function editInvoice(id) {
                const inv = await apiRequest('get_invoice', { id });
                if (!inv) return showToast('Invoice not found', 'error');
                
                // Set form values
                document.getElementById('patient_name').value = inv.patient_name || '';
                document.getElementById('age').value = inv.age || '';
                document.getElementById('gender').value = inv.gender || '';
                document.getElementById('phone').value = inv.phone || '';
                document.getElementById('weight').value = inv.weight || '';
                document.getElementById('symptoms').value = (inv.symptoms || []).join(', ');
                document.getElementById('diagnoses').value = (inv.diagnoses || []).join(', ');
                document.getElementById('discount_percent').value = inv.discount_percent || 0;
                document.getElementById('tax_percent').value = inv.tax_percent || 0;
                
                // Set medicines and services
                medicinesList = Array.isArray(inv.medicines) ? inv.medicines : [];
                servicesList = Array.isArray(inv.services) ? inv.services : [];
                
                renderMedicinesList();
                renderServicesList();
                
                // Store the invoice ID for update
                currentInvoiceId = id;
                
                // Change form title and submit button
                document.querySelector('#invoice-modal .modal-title').textContent = 'Edit Invoice';
                const submitBtn = document.querySelector('#invoice-form [type="submit"]');
                submitBtn.textContent = 'Update Invoice';
                submitBtn.dataset.action = 'update_invoice';
                
                // Show the form
                openModal(modals.invoice);
            }
            const invoiceItemTemplate = `
                <div class="invoice-item">
                    <div class="form-group item-name">
                        <label>Item Name</label>
                        <select name="items[name][]" class="form-control" required>
                            <option value="">Select Item</option>
                            <?php foreach ($inventory as $item): ?>
                                <?php if ($item['quantity'] > 0): ?>
                                    <option value="<?php echo $item['name']; ?>"><?php echo $item['name']; ?> (In Stock: <?php echo $item['quantity']; ?>)</option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group item-qty">
                        <label>Quantity</label>
                        <input type="number" name="items[quantity][]" class="form-control" min="1" required>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeInvoiceItem(this)">
                        <span class="material-icons-sharp">remove</span>
                    </button>
                </div>`;
            function addInvoiceItemRow() {
                const container = document.getElementById('invoice-items-container');
                container.insertAdjacentHTML('beforeend', invoiceItemTemplate);
            }
            function removeInvoiceItem(button) {
                const itemRow = button.closest('.invoice-item');
                const container = document.getElementById('invoice-items-container');
                if (container.children.length > 1) {
                    itemRow.remove();
                } else {
                    alert("You must have at least one item in the invoice.");
                }
            }
        });
    </script>
</body>
</html>