<?php
error_reporting(E_ERROR | E_PARSE);
// Initialize JSON files
function init_db() {
    $files = ['patients', 'invoices', 'public_invoices'];
    foreach ($files as $f) {
        if (!file_exists("$f.json")) {
            file_put_contents("$f.json", json_encode([], JSON_PRETTY_PRINT));
        }
    }
}
init_db();
// --- JSON CRUD UTILS (robust, id-based) ---
function read_collection($db) {
    $json = @file_get_contents("$db.json");
    return $json ? json_decode($json, true) : [];
}
function write_collection($db, $entry) {
    $data = read_collection($db);
    $data[] = $entry;
    file_put_contents("$db.json", json_encode($data, JSON_PRETTY_PRINT));
}
function update_collection($db, $id_field, $id_value, $updated_entry) {
    $data = read_collection($db);
    foreach ($data as $i => $entry) {
        if (isset($entry[$id_field]) && $entry[$id_field] === $id_value) {
            $data[$i] = $updated_entry;
            file_put_contents("$db.json", json_encode($data, JSON_PRETTY_PRINT));
            return true;
        }
    }
    return false;
}
function delete_collection($db, $id_field, $id_value) {
    $data = read_collection($db);
    $filtered = array_filter($data, function($e) use ($id_field, $id_value) {
        return !isset($e[$id_field]) || $e[$id_field] !== $id_value;
    });
    file_put_contents("$db.json", json_encode(array_values($filtered), JSON_PRETTY_PRINT));
}
function find_collection($db, $id_field, $id_value) {
    $data = read_collection($db);
    foreach ($data as $entry) {
        if (isset($entry[$id_field]) && $entry[$id_field] === $id_value) {
            return $entry;
        }
    }
    return null;
}
function find_many_collections($db, $field, $value) {
    $data = read_collection($db);
    return array_filter($data, function($e) use ($field, $value) {
        return isset($e[$field]) && stripos($e[$field], $value) !== false;
    });
}
function find_all($db) {
    return read_collection($db);
}
// --- Handle AJAX requests ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    switch ($action) {
        case 'create_invoice':
        case 'update_invoice':
            $is_update = ($action === 'update_invoice');
            $id = $is_update ? trim($_POST['id']) : uniqid('inv_');
            $invoice = [
                'id' => $id,
                'patient_name' => trim($_POST['patient_name']),
                'age' => (int)$_POST['age'],
                'gender' => $_POST['gender'],
                'phone' => $_POST['phone'],
                'weight' => (float)$_POST['weight'],
                'symptoms' => array_filter(array_map('trim', explode(',', $_POST['symptoms'] ?? ''))),
                'medicines' => json_decode($_POST['medicines'], true) ?: [],
                'diagnoses' => array_filter(array_map('trim', explode(',', $_POST['diagnoses'] ?? ''))),
                'services' => json_decode($_POST['services'], true) ?: [],
                'discount_percent' => (float)$_POST['discount_percent'],
                'tax_percent' => (float)$_POST['tax_percent'],
                'created_at' => $is_update ? $_POST['created_at'] : date('c')
            ];

            // Force medicine price = 0 (as per requirement — no medicine cost in form)
            foreach ($invoice['medicines'] as &$med) {
                $med['price'] = 0.0;
            }

            // Calculate totals
            $med_total = 0;
            foreach ($invoice['medicines'] as &$med) {
                $med_total += $med['price'] * (int)($med['quantity'] ?? 1);
            }
            $serv_total = 0;
            foreach ($invoice['services'] as &$serv) {
                $serv['price'] = (float)($serv['price'] ?? 0);
                $serv_total += $serv['price'] * (int)($serv['quantity'] ?? 1);
            }
            $subtotal = $med_total + $serv_total;
            $discount = $subtotal * ($invoice['discount_percent'] / 100);
            $after_discount = $subtotal - $discount;
            $tax = $after_discount * ($invoice['tax_percent'] / 100);
            $grand_total = $after_discount + $tax;

            $invoice['medicines_total'] = $med_total;
            $invoice['services_total'] = $serv_total;
            $invoice['subtotal'] = $subtotal;
            $invoice['discount_amount'] = $discount;
            $invoice['tax_amount'] = $tax;
            $invoice['grand_total'] = $grand_total;

            if ($is_update) {
                $updated = update_collection('invoices', 'id', $id, $invoice);
                if (!$updated) {
                    echo json_encode(['error' => 'Invoice not found for update']);
                    exit;
                }
            } else {
                write_collection('invoices', $invoice);
                // Save/Update patient
                $patient = [
                    'phone' => $invoice['phone'],
                    'name' => $invoice['patient_name'],
                    'age' => $invoice['age'],
                    'gender' => $invoice['gender'],
                    'weight' => $invoice['weight'],
                    'last_visit' => $invoice['created_at'],
                    'total_visits' => 1
                ];
                $existing = find_collection('patients', 'phone', $invoice['phone']);
                if ($existing) {
                    $patient['total_visits'] = $existing['total_visits'] + 1;
                    update_collection('patients', 'phone', $invoice['phone'], $patient);
                } else {
                    write_collection('patients', $patient);
                }
            }
            echo json_encode(['success' => true, 'id' => $invoice['id']]);
            exit;

        case 'get_invoice':
            $id = $_POST['id'];
            $inv = find_collection('invoices', 'id', $id);
            echo json_encode($inv ?: []);
            exit;

        case 'delete_invoice':
            $id = $_POST['id'];
            delete_collection('invoices', 'id', $id);
            echo json_encode(['success' => true]);
            exit;

        case 'search_invoices':
            $term = trim($_POST['term']);
            $by = $_POST['by'] ?? 'name';
            $results = [];
            if ($term) {
                if ($by === 'phone') {
                    $results = find_many_collections('invoices', 'phone', $term);
                } else {
                    $results = find_many_collections('invoices', 'patient_name', $term);
                }
            } else {
                $results = find_all('invoices');
            }
            usort($results, fn($a, $b) => strtotime($b['created_at']) <=> strtotime($a['created_at']));
            echo json_encode(array_values($results));
            exit;

        case 'create_public_link':
            $id = $_POST['id'];
            $public_id = 'pub_' . substr(uniqid(), -8);
            $inv = find_collection('invoices', 'id', $id);
            if ($inv) {
                write_collection('public_invoices', [
                    'public_id' => $public_id,
                    'invoice_id' => $id,
                    'created_at' => date('c')
                ]);
                echo json_encode(['success' => true, 'link' => "?view=$public_id"]);
            } else {
                echo json_encode(['error' => 'Invoice not found']);
            }
            exit;

        case 'get_public_invoice':
            $public_id = $_POST['public_id'];
            $pub = find_collection('public_invoices', 'public_id', $public_id);
            if ($pub) {
                $inv = find_collection('invoices', 'id', $pub['invoice_id']);
                echo json_encode($inv ?: []);
            } else {
                echo json_encode([]);
            }
            exit;

        default:
            echo json_encode(['error' => 'Invalid action']);
            exit;
    }
}
// Handle public view
if (isset($_GET['view'])) {
    $public_id = $_GET['view'];
    $pub = find_collection('public_invoices', 'public_id', $public_id);
    $inv = $pub ? find_collection('invoices', 'id', $pub['invoice_id']) : null;
    if (!$inv) {
        die('<div style="padding:40px;text-align:center;font-family:sans-serif;color:#d32f2f">❌ Invalid or expired link</div>');
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Invoice - <?= htmlspecialchars($inv['patient_name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Source Sans Pro', sans-serif;
            background:#f8f9fa;
            color:#333;
            line-height:1.6;
            padding:20px;
        }
        .container {
            max-width:900px;
            margin:0 auto;
            background:white;
            border-radius:12px;
            box-shadow:0 5px 20px rgba(0,0,0,0.08);
            overflow:hidden;
        }
        .header {
            background:#1976d2;
            color:white;
            padding:25px 30px;
            text-align:center;
        }
        .header h1 { font-size:28px; font-weight:600; }
        .header p { opacity:0.9; margin-top:5px; }
        .content { padding:30px; }
        .section { margin-bottom:25px; }
        .section-title {
            font-size:18px;
            font-weight:600;
            color:#1976d2;
            margin-bottom:12px;
            padding-bottom:6px;
            border-bottom:2px solid #e0e0e0;
        }
        .row { display:flex; flex-wrap:wrap; gap:15px; margin-bottom:10px; }
        .col-6 { flex:1 1 45%; }
        .label { font-weight:600; color:#555; }
        .value { margin-top:3px; }
        .list-item { background:#f5f9ff; padding:10px; border-radius:6px; margin-bottom:8px; }
        .table { width:100%; border-collapse:collapse; margin-top:10px; }
        .table th,
        .table td { padding:10px; text-align:left; border-bottom:1px solid #eee; }
        .table th { background:#f0f7ff; font-weight:600; }
        .total-row { font-weight:600; }
        .footer {
            text-align:center;
            padding:20px;
            background:#f5f9ff;
            color:#666;
            font-size:14px;
        }
        @media (max-width:600px) {
            .row { flex-direction:column; }
            .col-6 { flex:1 1 100%; }
            .content { padding:15px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Medical Invoice</h1>
            <p><?= htmlspecialchars($inv['created_at']) ?></p>
        </div>
        <div class="content">
            <div class="section">
                <div class="section-title">Patient Information</div>
                <div class="row">
                    <div class="col-6">
                        <div class="label">Name</div>
                        <div class="value"><?= htmlspecialchars($inv['patient_name']) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="label">Age / Gender</div>
                        <div class="value"><?= $inv['age'] ?> / <?= $inv['gender'] ?></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="label">Phone</div>
                        <div class="value"><?= htmlspecialchars($inv['phone']) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="label">Weight</div>
                        <div class="value"><?= $inv['weight'] ?> kg</div>
                    </div>
                </div>
            </div>
            <?php if (!empty($inv['symptoms'])): ?>
            <div class="section">
                <div class="section-title">Symptoms Reported</div>
                <?php foreach ($inv['symptoms'] as $s): ?>
                <div class="list-item"><?= htmlspecialchars($s) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($inv['diagnoses'])): ?>
            <div class="section">
                <div class="section-title">Diagnoses</div>
                <?php foreach ($inv['diagnoses'] as $d): ?>
                <div class="list-item"><?= htmlspecialchars($d) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($inv['medicines'])): ?>
            <div class="section">
                <div class="section-title">Medicines Prescribed</div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Medicine</th>
                            <th>Qty</th>
                            <th>When</th>
                            <th>Timing</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inv['medicines'] as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars($m['name']) ?></td>
                            <td><?= $m['quantity'] ?></td>
                            <td><?= htmlspecialchars($m['food'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($m['timing'] ?? '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            <div class="section">
                <div class="section-title">Billing Summary</div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inv['services'] as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['name']) ?></td>
                            <td><?= $s['quantity'] ?></td>
                            <td>₹<?= number_format($s['price'], 2) ?></td>
                            <td>₹<?= number_format($s['price'] * $s['quantity'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php foreach ($inv['medicines'] as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars($m['name']) ?> (Med)</td>
                            <td><?= $m['quantity'] ?></td>
                            <td>—</td> <!-- No price shown for medicines -->
                            <td>—</td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="3">Subtotal</td>
                            <td>₹<?= number_format($inv['subtotal'], 2) ?></td>
                        </tr>
                        <tr>
                            <td colspan="3">Discount (<?= $inv['discount_percent'] ?>%)</td>
                            <td>-₹<?= number_format($inv['discount_amount'], 2) ?></td>
                        </tr>
                        <tr>
                            <td colspan="3">Tax (<?= $inv['tax_percent'] ?>%)</td>
                            <td>+₹<?= number_format($inv['tax_amount'], 2) ?></td>
                        </tr>
                        <tr class="total-row" style="background:#e3f2fd">
                            <td colspan="3">Grand Total</td>
                            <td>₹<?= number_format($inv['grand_total'], 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="footer">
            This is a digitally signed medical invoice. No physical signature required.
        </div>
    </div>
</body>
</html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <style>
        :root {
            --primary: #1976d2;
            --primary-dark: #1565c0;
            --secondary: #f5f9ff;
            --danger: #e53935;
            --success: #43a047;
            --light: #f8f9fa;
            --dark: #212121;
            --gray: #757575;
            --border: #e0e0e0;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f5f7fa;
            color: var(--dark);
            line-height: 1.5;
        }
        .dashboard {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }
        .sidebar {
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.08);
            padding: 20px 0;
            height: 100vh;
            position: fixed;
            width: 260px;
            z-index: 100;
        }
        .logo {
            padding: 0 20px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logo i { font-size: 28px; color: var(--primary); }
        .logo h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 20px;
            color: var(--primary);
        }
        .nav-links {
            padding: 15px 0;
        }
        .nav-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
        }
        .nav-item:hover, .nav-item.active {
            background: var(--secondary);
            color: var(--primary);
        }
        .nav-item i { font-size: 20px; }
        .main-content {
            margin-left: 260px;
            padding: 25px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .page-title {
            font-family: 'Poppins', sans-serif;
            font-size: 26px;
            font-weight: 600;
            color: var(--dark);
        }
        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            border: none;
            font-size: 14px;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        .btn-outline {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }
        .btn-outline:hover {
            background: var(--secondary);
        }
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        .btn-success {
            background: var(--success);
            color: white;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary);
        }
        .stat-card.danger { border-left-color: var(--danger); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-title {
            font-size: 14px;
            color: var(--gray);
            margin-bottom: 8px;
        }
        .stat-value {
            font-size: 28px;
            font-weight: 600;
            color: var(--dark);
        }
        .stat-change {
            font-size: 13px;
            margin-top: 5px;
        }
        .section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            overflow: hidden;
        }
        .section-header {
            padding: 18px 24px;
            background: var(--secondary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            font-size: 18px;
            border-bottom: 1px solid var(--border);
        }
        .section-body {
            padding: 20px 24px;
        }
        .search-box {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .search-input {
            flex: 1;
            min-width: 200px;
            padding: 10px 15px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 15px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        th {
            background-color: var(--secondary);
            font-weight: 600;
            color: var(--dark);
        }
        tr:hover td {
            background-color: rgba(25, 118, 210, 0.03);
        }
        .tag {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .tag-primary { background: var(--secondary); color: var(--primary); }
        .tag-danger { background: #ffebee; color: var(--danger); }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .modal-header {
            padding: 20px 24px;
            background: var(--primary);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-title {
            font-size: 20px;
            font-weight: 600;
        }
        .close-modal {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        .modal-body {
            padding: 24px;
            overflow-y: auto;
            flex: 1;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: var(--dark);
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 15px;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(25, 118, 210, 0.2);
        }
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .list-editor {
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 12px;
            background: #fafcff;
        }
        .list-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .list-items {
            max-height: 250px;
            overflow-y: auto;
            margin-bottom: 10px;
            padding-right: 5px;
        }
        .list-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            background: white;
            border-radius: 6px;
            margin-bottom: 8px;
            font-size: 14px;
            align-items: flex-start;
        }
        .list-actions button {
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            font-size: 18px;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .list-actions button:hover { color: var(--danger); }
        /* FIXED: Styled inputs inside lists */
        .list-item input[type="text"],
        .list-item input[type="number"],
        .list-item select {
            padding: 6px 10px;
            border: 1px solid var(--border);
            border-radius: 4px;
            font-size: 14px;
            background: #fcfdff;
            width: auto;
        }
        .list-item input[type="number"] {
            width: 70px;
        }
        .list-item select {
            padding: 6px 8px;
            background: white;
            min-width: 100px;
        }
        @media (max-width: 992px) {
            .dashboard { grid-template-columns: 1fr; }
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-left: 0; }
        }
        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: flex-start; }
            .stats-grid { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
    <div class="logo">
        <i class="material-icons">local_hospital</i>
        <h2>MediCare</h2>
    </div>
    <div class="nav-links">
        <div class="nav-item active" data-target="dashboard">
            <i class="material-icons">dashboard</i>
            <span>Dashboard</span>
        </div>
        <div class="nav-item" data-target="create-invoice">
            <i class="material-icons">add_circle</i>
            <span>New Invoice</span>
        </div>
        <div class="nav-item" data-target="history">
            <i class="material-icons">history</i>
            <span>History</span>
        </div>
        <div class="nav-item" data-target="insights">
            <i class="material-icons">insights</i>
            <span>Insights</span>
        </div>
        <div class="nav-item" onclick="window.location.href='/logout.php'">
            <i class="material-icons">logout</i>
            <span>Logout</span>
        </div>
    </div>
</div>
<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="header">
        <h1 class="page-title">Doctor Dashboard</h1>
        <button class="btn btn-primary" id="new-invoice-btn">
            <i class="material-icons">add</i>
            New Invoice
        </button>
    </div>
    <!-- STATS CARDS -->
    <div class="stats-grid" id="stats-cards">
        <!-- populated by JS -->
    </div>
    <!-- DASHBOARD SECTION -->
    <div class="section" id="dashboard-section">
        <div class="section-header">
            <span>Recent Invoices</span>
            <button class="btn btn-outline" id="view-all-history">
                <i class="material-icons">list</i> View All
            </button>
        </div>
        <div class="section-body">
            <div class="table-responsive">
                <table id="recent-invoices-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- populated by JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- CREATE/EDIT INVOICE MODAL -->
    <div class="modal" id="invoice-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modal-title">Create New Invoice</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="invoice-form">
                    <input type="hidden" name="id" id="invoice-id">
                    <input type="hidden" name="created_at" id="invoice-created-at">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Patient Name *</label>
                            <input type="text" class="form-control" name="patient_name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Age *</label>
                            <input type="number" class="form-control" name="age" min="0" max="150" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender *</label>
                            <select class="form-control" name="gender" required>
                                <option value="">Select</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone *</label>
                            <input type="tel" class="form-control" name="phone" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Weight (kg)</label>
                            <input type="number" step="0.1" class="form-control" name="weight">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Symptoms (comma separated)</label>
                        <div class="list-editor">
                            <div class="list-header">
                                <input type="text" class="form-control" id="symptom-input" placeholder="e.g., Fever, Cough">
                                <button type="button" class="btn btn-outline" id="add-symptom">Add</button>
                            </div>
                            <div class="list-items" id="symptoms-list"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Medicines Prescribed</label>
                        <div class="list-editor">
                            <div class="list-header">
                                <button type="button" class="btn btn-outline" id="add-medicine-btn">+ Add Medicine</button>
                            </div>
                            <div class="list-items" id="medicines-list"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Diagnoses (comma separated)</label>
                        <input type="text" class="form-control" name="diagnoses" placeholder="e.g., Viral Fever, Anemia">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Services & Charges</label>
                        <div class="list-editor">
                            <div class="list-header">
                                <button type="button" class="btn btn-outline" id="add-service-btn">+ Add Service</button>
                            </div>
                            <div class="list-items" id="services-list"></div>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Discount (%)</label>
                            <input type="number" step="0.1" class="form-control" name="discount_percent" value="0">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tax (%)</label>
                            <input type="number" step="0.1" class="form-control" name="tax_percent" value="5">
                        </div>
                    </div>
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary" id="save-invoice-btn">
                            <i class="material-icons">save</i> Save Invoice
                        </button>
                        <button type="button" class="btn btn-outline close-modal-btn">
                            <i class="material-icons">close</i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- VIEW INVOICE MODAL -->
    <div class="modal" id="view-invoice-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Invoice Details</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body" id="invoice-details">
                <!-- populated by JS -->
            </div>
        </div>
    </div>
    <!-- VIEW PATIENT MODAL -->
    <div class="modal" id="view-patient-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Patient History</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body" id="patient-details">
                <!-- populated by JS -->
            </div>
        </div>
    </div>
    <!-- SHARE LINK MODAL -->
    <div class="modal" id="share-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Share Invoice</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>Share this secure link with the patient:</p>
                <div class="form-group" style="margin-top:15px;">
                    <input type="text" class="form-control" id="share-link" readonly>
                </div>
                <div class="btn-group" style="margin-top:15px;">
                    <button class="btn btn-primary" id="copy-link-btn">
                        <i class="material-icons">content_copy</i> Copy Link
                    </button>
                    <button class="btn btn-outline close-modal-btn">
                        <i class="material-icons">close</i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- INSIGHTS SECTION -->
    <div class="section" id="insights-section" style="display:none;">
        <div class="section-header">
            <span>7-Day Insights</span>
        </div>
        <div class="section-body">
            <div class="form-grid">
                <div class="stat-card">
                    <div class="stat-title">Revenue (Last 7 Days)</div>
                    <div class="stat-value" id="revenue-7d">₹0.00</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-title">Top Symptoms</div>
                    <div class="stat-value" id="top-symptoms">—</div>
                    <div class="stat-change">Most frequent</div>
                </div>
                <div class="stat-card danger">
                    <div class="stat-title">Critical Patients</div>
                    <div class="stat-value" id="critical-patients">0</div>
                    <div class="stat-change">Requires urgent follow-up</div>
                </div>
            </div>
            <h3 style="margin:25px 0 15px; font-weight:600;">Top 5 Critical Patients (Last 7 Days)</h3>
            <div class="table-responsive">
                <table id="critical-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Symptoms</th>
                            <th>Diagnoses</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- populated by JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- HISTORY SECTION -->
    <div class="section" id="history-section" style="display:none;">
        <div class="section-header">
            <span>Invoice History</span>
        </div>
        <div class="section-body">
            <div class="search-box">
                <select class="form-control" id="search-by">
                    <option value="name">Search by Name</option>
                    <option value="phone">Search by Phone</option>
                </select>
                <input type="text" class="search-input" id="search-input" placeholder="Enter name or phone...">
                <button class="btn btn-primary" id="search-btn">
                    <i class="material-icons">search</i> Search
                </button>
                <button class="btn btn-outline" id="clear-search">
                    <i class="material-icons">refresh</i> Clear
                </button>
            </div>
            <div class="table-responsive">
                <table id="history-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Phone</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- populated by JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
// Global state
let symptomsList = [];
let medicinesList = [];
let servicesList = [];
let currentInvoiceId = null;
let isEditing = false;
// DOM Elements
const modals = {
    invoice: document.getElementById('invoice-modal'),
    view: document.getElementById('view-invoice-modal'),
    patient: document.getElementById('view-patient-modal'),
    share: document.getElementById('share-modal')
};
// Utility
function closeModal(modal) {
    modal.style.display = 'none';
}
function openModal(modal) {
    modal.style.display = 'flex';
}
function showToast(message, type = 'success') {
    let toast = document.getElementById('toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast';
        toast.style.cssText = `
            position:fixed; top:20px; right:20px; padding:12px 20px; border-radius:6px;
            color:white; font-weight:500; box-shadow:0 3px 10px rgba(0,0,0,0.2);
            z-index:9999; transform:translateX(200%); transition:transform 0.3s;
        `;
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.background = type === 'error' ? '#e53935' : '#43a047';
    toast.style.transform = 'translateX(0)';
    setTimeout(() => { toast.style.transform = 'translateX(200%)'; }, 3000);
}
// Data helpers
function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return isNaN(d.getTime()) ? 'Invalid' : d.toLocaleDateString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
}
function formatCurrency(amount) {
    if (typeof amount !== 'number' || isNaN(amount)) return '₹0.00';
    return '₹' + amount.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}
// API Requests
async function apiRequest(action, data = {}) {
    const formData = new FormData();
    formData.append('action', action);
    Object.keys(data).forEach(key => formData.append(key, data[key]));
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        return await res.json();
    } catch (e) {
        return { error: 'Network error' };
    }
}
// Initialize
document.addEventListener('DOMContentLoaded', async () => {
    await loadStats();
    await loadRecentInvoices();
    // Nav
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', async () => {
            document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
            item.classList.add('active');
            const target = item.dataset.target;
            document.getElementById('dashboard-section').style.display = target === 'dashboard' ? 'block' : 'none';
            document.getElementById('history-section').style.display = target === 'history' ? 'block' : 'none';
            document.getElementById('insights-section').style.display = target === 'insights' ? 'block' : 'none';
            
            if (target === 'history') {
                await loadHistory();
            } else if (target === 'create-invoice') {
                resetForm();
                openModal(modals.invoice);
            }
        });
    });
    // Buttons
    document.getElementById('new-invoice-btn').addEventListener('click', () => {
        resetForm();
        openModal(modals.invoice);
    });
    document.getElementById('view-all-history').addEventListener('click', () => {
        document.querySelectorAll('.nav-item[data-target="history"]')[0].click();
    });
    // Modal close
    document.querySelectorAll('.close-modal, .close-modal-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            closeModal(btn.closest('.modal'));
        });
    });
    // Form handling
    document.getElementById('invoice-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData);
        data.symptoms = symptomsList.join(',');
        data.medicines = JSON.stringify(medicinesList);
        data.services = JSON.stringify(servicesList);

        const action = isEditing ? 'update_invoice' : 'create_invoice';
        const res = await apiRequest(action, data);
        if (res.success) {
            showToast(isEditing ? 'Invoice updated successfully!' : 'Invoice created successfully!');
            closeModal(modals.invoice);
            resetForm();
            await loadStats();
            await loadRecentInvoices();
            if (document.getElementById('history-section').style.display === 'block') {
                await loadHistory();
            }
        } else {
            showToast('Error: ' + (res.error || 'Unknown'), 'error');
        }
    });
    // Symptom input
    document.getElementById('add-symptom').addEventListener('click', () => {
        const input = document.getElementById('symptom-input');
        const symptom = input.value.trim();
        if (symptom && !symptomsList.includes(symptom)) {
            symptomsList.push(symptom);
            renderSymptomsList();
            input.value = '';
        }
    });
    document.getElementById('symptom-input').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('add-symptom').click();
        }
    });
    // Medicine & Service add
    document.getElementById('add-medicine-btn').addEventListener('click', () => {
        medicinesList.push({ name: '', quantity: 1, food: 'after', timing: 'morning' }); // no price
        renderMedicinesList();
    });
    document.getElementById('add-service-btn').addEventListener('click', () => {
        servicesList.push({ name: '', quantity: 1, price: 0 });
        renderServicesList();
    });
    // Search
    document.getElementById('search-btn').addEventListener('click', loadHistory);
    document.getElementById('clear-search').addEventListener('click', () => {
        document.getElementById('search-input').value = '';
        loadHistory();
    });
    document.getElementById('search-input').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') loadHistory();
    });
    // Copy link
    document.getElementById('copy-link-btn').addEventListener('click', () => {
        const link = document.getElementById('share-link');
        link.select();
        document.execCommand('copy');
        showToast('Link copied to clipboard!');
    });
});
// Reset form
function resetForm() {
    isEditing = false;
    document.getElementById('invoice-id').value = '';
    document.getElementById('invoice-created-at').value = '';
    document.getElementById('modal-title').textContent = 'Create New Invoice';
    document.getElementById('save-invoice-btn').innerHTML = '<i class="material-icons">save</i> Save Invoice';

    symptomsList = [];
    medicinesList = [];
    servicesList = [];
    document.getElementById('invoice-form').reset();
    renderSymptomsList();
    renderMedicinesList();
    renderServicesList();
}
// Edit Invoice
async function editInvoice(id) {
    const inv = await apiRequest('get_invoice', { id });
    if (!inv || !inv.id) return showToast('Invoice not found', 'error');
    
    // Populate form
    document.getElementById('invoice-id').value = inv.id;
    document.getElementById('invoice-created-at').value = inv.created_at;
    document.querySelector('input[name="patient_name"]').value = inv.patient_name;
    document.querySelector('input[name="age"]').value = inv.age;
    document.querySelector('select[name="gender"]').value = inv.gender;
    document.querySelector('input[name="phone"]').value = inv.phone;
    document.querySelector('input[name="weight"]').value = inv.weight;
    document.querySelector('input[name="diagnoses"]').value = (inv.diagnoses || []).join(', ');

    // Lists
    symptomsList = inv.symptoms || [];
    medicinesList = inv.medicines.map(m => ({
        name: m.name,
        quantity: m.quantity,
        food: m.food || 'after',
        timing: m.timing || 'morning'
        // price omitted intentionally
    })) || [];
    servicesList = inv.services || [];
    
    renderSymptomsList();
    renderMedicinesList();
    renderServicesList();
    
    document.querySelector('input[name="discount_percent"]').value = inv.discount_percent;
    document.querySelector('input[name="tax_percent"]').value = inv.tax_percent;

    // Switch mode
    isEditing = true;
    document.getElementById('modal-title').textContent = 'Edit Invoice';
    document.getElementById('save-invoice-btn').innerHTML = '<i class="material-icons">edit</i> Update Invoice';

    openModal(modals.invoice);
}
// Render lists
function renderSymptomsList() {
    const container = document.getElementById('symptoms-list');
    container.innerHTML = symptomsList.map((s, i) => `
        <div class="list-item">
            <span>${s}</span>
            <div class="list-actions">
                <button onclick="removeSymptom(${i})">×</button>
            </div>
        </div>
    `).join('');
}
function removeSymptom(index) {
    symptomsList.splice(index, 1);
    renderSymptomsList();
}
function renderMedicinesList() {
    const container = document.getElementById('medicines-list');
    container.innerHTML = medicinesList.map((m, i) => `
        <div class="list-item">
            <div style="flex:1; min-width:0;">
                <div><strong>Name:</strong> 
                    <input type="text" value="${m.name}" onchange="updateMedicine(${i}, 'name', this.value)" class="form-control">
                </div>
                <div style="display:flex; gap:10px; margin-top:8px; flex-wrap:wrap;">
                    <div><strong>Qty:</strong> 
                        <input type="number" value="${m.quantity}" min="1" onchange="updateMedicine(${i}, 'quantity', this.value)" class="form-control">
                    </div>
                    <!-- No price input -->
                </div>
                <div style="display:flex; gap:10px; margin-top:8px; flex-wrap:wrap;">
                    <div>
                        <strong>Food:</strong>
                        <select class="form-control" onchange="updateMedicine(${i}, 'food', this.value)">
                            <option value="before" ${m.food === 'before' ? 'selected' : ''}>Before Food</option>
                            <option value="after" ${m.food === 'after' ? 'selected' : ''}>After Food</option>
                        </select>
                    </div>
                    <div>
                        <strong>Time:</strong>
                        <select class="form-control" onchange="updateMedicine(${i}, 'timing', this.value)">
                            <option value="morning" ${m.timing === 'morning' ? 'selected' : ''}>Morning</option>
                            <option value="afternoon" ${m.timing === 'afternoon' ? 'selected' : ''}>Afternoon</option>
                            <option value="evening" ${m.timing === 'evening' ? 'selected' : ''}>Evening</option>
                            <option value="night" ${m.timing === 'night' ? 'selected' : ''}>Night</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="list-actions">
                <button onclick="removeMedicine(${i})">×</button>
            </div>
        </div>
    `).join('');
}
function updateMedicine(index, field, value) {
    medicinesList[index][field] = field === 'quantity' ? parseInt(value) : value;
}
function removeMedicine(index) {
    medicinesList.splice(index, 1);
    renderMedicinesList();
}
function renderServicesList() {
    const container = document.getElementById('services-list');
    container.innerHTML = servicesList.map((s, i) => `
        <div class="list-item">
            <div style="flex:1; min-width:0;">
                <div><strong>Service:</strong> 
                    <input type="text" value="${s.name}" onchange="updateService(${i}, 'name', this.value)" class="form-control">
                </div>
                <div style="display:flex; gap:10px; margin-top:8px; flex-wrap:wrap;">
                    <div><strong>Qty:</strong> 
                        <input type="number" value="${s.quantity}" min="1" onchange="updateService(${i}, 'quantity', this.value)" class="form-control">
                    </div>
                    <div><strong>₹:</strong> 
                        <input type="number" step="0.01" value="${s.price}" onchange="updateService(${i}, 'price', this.value)" class="form-control">
                    </div>
                </div>
            </div>
            <div class="list-actions">
                <button onclick="removeService(${i})">×</button>
            </div>
        </div>
    `).join('');
}
function updateService(index, field, value) {
    servicesList[index][field] = field === 'quantity' ? parseInt(value) : parseFloat(value);
}
function removeService(index) {
    servicesList.splice(index, 1);
    renderServicesList();
}
// Load stats & invoices
async function loadStats() {
    const invoices = await apiRequest('search_invoices', { term: '' });
    const now = new Date();
    const cutoff = new Date(now);
    cutoff.setDate(now.getDate() - 7);
    cutoff.setHours(0, 0, 0, 0);
    const recentInvoices = invoices.filter(inv => {
        const invDate = new Date(inv.created_at);
        return !isNaN(invDate) && invDate >= cutoff;
    });
    const revenue7d = recentInvoices.reduce((sum, inv) => sum + (parseFloat(inv.grand_total) || 0), 0);
    const symptomCount = {};
    recentInvoices.forEach(inv => {
        (inv.symptoms || []).forEach(s => {
            const key = s.trim().toLowerCase();
            symptomCount[key] = (symptomCount[key] || 0) + 1;
        });
    });
    const topSymptoms = Object.entries(symptomCount)
        .sort((a, b) => b[1] - a[1])
        .slice(0, 3)
        .map(([s]) => s.charAt(0).toUpperCase() + s.slice(1))
        .join(', ') || '—';
    const criticalKeywords = ['breathing', 'chest pain', 'seizure', 'unconscious', 'bleeding', 'stroke', 'fainting'];
    const criticalList = recentInvoices.filter(inv =>
        (inv.symptoms || []).some(s => 
            criticalKeywords.some(kw => s.toLowerCase().includes(kw))
        )
    ).slice(0, 5);
    document.getElementById('revenue-7d').textContent = formatCurrency(revenue7d);
    document.getElementById('top-symptoms').textContent = topSymptoms;
    document.getElementById('critical-patients').textContent = criticalList.length;
    const tbody = document.querySelector('#critical-table tbody');
    tbody.innerHTML = criticalList.length ? criticalList.map(inv => `
        <tr>
            <td><strong>${inv.patient_name}</strong></td>
            <td>${(inv.symptoms || []).slice(0,2).join(', ')}${(inv.symptoms || []).length > 2 ? ' +more' : ''}</td>
            <td>${(inv.diagnoses || []).slice(0,1).join(', ') || '—'}</td>
            <td>${formatDate(inv.created_at)}</td>
        </tr>
    `).join('') : '<tr><td colspan="4" style="text-align:center;padding:15px;">No critical cases in last 7 days</td></tr>';
    const statsHtml = `
        <div class="stat-card">
            <div class="stat-title">Total Invoices</div>
            <div class="stat-value">${invoices.length}</div>
        </div>
        <div class="stat-card success">
            <div class="stat-title">Total Patients</div>
            <div class="stat-value">${new Set(invoices.map(i => i.phone)).size}</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Last 7 Days Revenue</div>
            <div class="stat-value">${formatCurrency(revenue7d)}</div>
        </div>
    `;
    document.getElementById('stats-cards').innerHTML = statsHtml;
}
async function loadRecentInvoices() {
    const invoices = await apiRequest('search_invoices', { term: '' });
    const recent = invoices.slice(0, 5);
    const tbody = document.querySelector('#recent-invoices-table tbody');
    tbody.innerHTML = recent.length ? recent.map(inv => `
        <tr>
            <td><strong>${inv.patient_name}</strong><br><small>${inv.age} • ${inv.gender}</small></td>
            <td>${formatDate(inv.created_at)}</td>
            <td>${formatCurrency(inv.grand_total)}</td>
            <td><span class="tag tag-primary">Completed</span></td>
            <td>
                <button class="btn btn-outline btn-sm" onclick="viewInvoice('${inv.id}')">
                    <i class="material-icons">visibility</i>
                </button>
                <button class="btn btn-outline btn-sm" onclick="shareInvoice('${inv.id}')">
                    <i class="material-icons">share</i>
                </button>
            </td>
        </tr>
    `).join('') : `
        <tr>
            <td colspan="5" style="text-align:center;padding:20px;">
                No invoices yet. Click <strong>New Invoice</strong> to start.
            </td>
        </tr>
    `;
}
async function loadHistory() {
    const term = document.getElementById('search-input').value.trim();
    const by = document.getElementById('search-by').value;
    const invoices = await apiRequest('search_invoices', { term, by });
    const tbody = document.querySelector('#history-table tbody');
    tbody.innerHTML = invoices.length ? invoices.map(inv => `
        <tr>
            <td><strong>${inv.patient_name}</strong><br><small>${inv.phone}</small></td>
            <td>${inv.phone}</td>
            <td>${formatDate(inv.created_at)}</td>
            <td>${formatCurrency(inv.grand_total)}</td>
            <td>
                <button class="btn btn-outline btn-sm" onclick="viewInvoice('${inv.id}')">
                    <i class="material-icons">visibility</i>
                </button>
                <button class="btn btn-outline btn-sm" onclick="editInvoice('${inv.id}')">
                    <i class="material-icons">edit</i>
                </button>
                <button class="btn btn-outline btn-sm" onclick="viewPatientHistory('${inv.phone}')">
                    <i class="material-icons">history</i>
                </button>
                <button class="btn btn-danger btn-sm" onclick="deleteInvoice('${inv.id}')">
                    <i class="material-icons">delete</i>
                </button>
            </td>
        </tr>
    `).join('') : `
        <tr>
            <td colspan="5" style="text-align:center;padding:20px;">
                ${term ? 'No matching invoices' : 'No invoices yet'}
            </td>
        </tr>
    `;
}
// Actions
async function viewInvoice(id) {
    const inv = await apiRequest('get_invoice', { id });
    if (!inv || !inv.id) return showToast('Invoice not found', 'error');
    currentInvoiceId = id;
    let html = `
        <div class="section">
            <div class="section-header">Patient Information</div>
            <div class="form-grid">
                <div><strong>Name:</strong> ${inv.patient_name}</div>
                <div><strong>Age/Gender:</strong> ${inv.age} / ${inv.gender}</div>
                <div><strong>Phone:</strong> ${inv.phone}</div>
                <div><strong>Weight:</strong> ${inv.weight} kg</div>
            </div>
        </div>
    `;
    if ((inv.symptoms || []).length) {
        html += `
        <div class="section">
            <div class="section-header">Symptoms</div>
            <ul style="padding-left:20px;">
                ${(inv.symptoms || []).map(s => `<li>${s}</li>`).join('')}
            </ul>
        </div>
        `;
    }
    if ((inv.diagnoses || []).length) {
        html += `
        <div class="section">
            <div class="section-header">Diagnoses</div>
            <ul style="padding-left:20px;">
                ${(inv.diagnoses || []).map(d => `<li>${d}</li>`).join('')}
            </ul>
        </div>
        `;
    }
    if ((inv.medicines || []).length) {
        html += `
        <div class="section">
            <div class="section-header">Medicines</div>
            <table class="table">
                <thead><tr><th>Name</th><th>Qty</th><th>When</th><th>Timing</th></tr></thead>
                <tbody>
                    ${(inv.medicines || []).map(m => `
                    <tr>
                        <td>${m.name}</td>
                        <td>${m.quantity}</td>
                        <td>${m.food || '—'}</td>
                        <td>${m.timing || '—'}</td>
                    </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
        `;
    }
    html += `
        <div class="section">
            <div class="section-header">Billing</div>
            <table class="table">
                <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
                <tbody>
    `;
    (inv.services || []).forEach(s => {
        const price = parseFloat(s.price) || 0;
        const qty = parseInt(s.quantity) || 1;
        html += `
            <tr>
                <td>${s.name}</td>
                <td>${qty}</td>
                <td>${formatCurrency(price)}</td>
                <td>${formatCurrency(price * qty)}</td>
            </tr>
        `;
    });
    html += `
                <tr style="font-weight:bold;">
                    <td colspan="3">Subtotal</td>
                    <td>${formatCurrency(inv.subtotal)}</td>
                </tr>
                <tr>
                    <td colspan="3">Discount (${inv.discount_percent}%)</td>
                    <td>-${formatCurrency(inv.discount_amount)}</td>
                </tr>
                <tr>
                    <td colspan="3">Tax (${inv.tax_percent}%)</td>
                    <td>+${formatCurrency(inv.tax_amount)}</td>
                </tr>
                <tr style="background:#f0f7ff;font-weight:bold;">
                    <td colspan="3">Grand Total</td>
                    <td>${formatCurrency(inv.grand_total)}</td>
                </tr>
            </tbody>
        </table>
    `;
    html += `
        <div class="btn-group">
            <button class="btn btn-primary" onclick="shareInvoice('${id}')">
                <i class="material-icons">share</i> Share with Patient
            </button>
            <button class="btn btn-outline" onclick="editInvoice('${id}')">
                <i class="material-icons">edit</i> Edit Invoice
            </button>
            <button class="btn btn-outline close-modal-btn">
                <i class="material-icons">close</i> Close
            </button>
        </div>
    `;
    document.getElementById('invoice-details').innerHTML = html;
    openModal(modals.view);
}
async function viewPatientHistory(phone) {
    const allInvoices = await apiRequest('search_invoices', { term: phone, by: 'phone' });
    if (!allInvoices.length) return showToast('Patient not found', 'error');
    const patient = allInvoices[0];
    let html = `
        <div class="section">
            <div class="section-header">Patient Profile</div>
            <div class="form-grid">
                <div><strong>Name:</strong> ${patient.patient_name}</div>
                <div><strong>Phone:</strong> ${patient.phone}</div>
                <div><strong>Age/Gender:</strong> ${patient.age} / ${patient.gender}</div>
                <div><strong>Total Visits:</strong> ${allInvoices.length}</div>
                <div><strong>Last Visit:</strong> ${formatDate(allInvoices[0].created_at)}</div>
            </div>
        </div>
    `;
    const symptomsAll = allInvoices.flatMap(inv => inv.symptoms || []);
    const symptomFreq = {};
    symptomsAll.forEach(s => {
        const key = s.trim().toLowerCase();
        symptomFreq[key] = (symptomFreq[key] || 0) + 1;
    });
    const recurring = Object.entries(symptomFreq)
        .filter(([s, count]) => count > 1)
        .map(([s]) => s.charAt(0).toUpperCase() + s.slice(1));
    html += `
        <div class="section">
            <div class="section-header">Predictions & Insights</div>
            <div style="background:#f0f7ff; padding:15px; border-radius:6px;">
                <h4 style="margin-top:0;">🔔 Follow-up Recommended</h4>
                <p>Based on recurring symptoms: <strong>${recurring.length ? recurring.join(', ') : 'None'}</strong></p>
                <h4 style="margin-top:15px;">⚠️ Condition Probability</h4>
                <p style="margin-bottom:0;">
                    ${recurring.some(s => /fever/i.test(s)) ? '• High chance of recurring infection<br>' : ''}
                    ${recurring.some(s => /cough|cold/i.test(s)) ? '• Possible chronic respiratory issue<br>' : ''}
                    ${recurring.some(s => /headache|dizziness/i.test(s)) ? '• May indicate stress or vision issues<br>' : ''}
                    ${recurring.length === 0 ? '• No recurring patterns detected' : ''}
                </p>
            </div>
        </div>
    `;
    if (allInvoices.length > 1) {
        html += `
            <div class="section">
                <div class="section-header">Visit History (${allInvoices.length})</div>
                <table class="table">
                    <thead><tr><th>Date</th><th>Symptoms</th><th>Diagnoses</th><th>Amount</th></tr></thead>
                    <tbody>
        `;
        allInvoices.forEach(inv => {
            html += `
                <tr>
                    <td>${formatDate(inv.created_at)}</td>
                    <td>${(inv.symptoms || []).slice(0,2).join(', ')}${(inv.symptoms || []).length > 2 ? ' +more' : ''}</td>
                    <td>${(inv.diagnoses || []).slice(0,1).join(', ') || '—'}</td>
                    <td>${formatCurrency(inv.grand_total)}</td>
                </tr>
            `;
        });
        html += '</tbody></table></div>';
    }
    html += `
        <div class="btn-group">
            <button class="btn btn-outline close-modal-btn">
                <i class="material-icons">close</i> Close
            </button>
        </div>
    `;
    document.getElementById('patient-details').innerHTML = html;
    openModal(modals.patient);
}
async function shareInvoice(id) {
    const res = await apiRequest('create_public_link', { id });
    if (res.success) {
        document.getElementById('share-link').value = window.location.origin + window.location.pathname + res.link;
        openModal(modals.share);
    } else {
        showToast('Error: ' + (res.error || 'Failed to create link'), 'error');
    }
}
async function deleteInvoice(id) {
    if (!confirm('Are you sure you want to delete this invoice?')) return;
    const res = await apiRequest('delete_invoice', { id });
    if (res.success) {
        showToast('Invoice deleted');
        await loadStats();
        await loadRecentInvoices();
        if (document.getElementById('history-section').style.display === 'block') {
            await loadHistory();
        }
    } else {
        showToast('Error deleting invoice', 'error');
    }
}
</script>
</body>
</html>