<?php
session_start();
// Suppress warnings to keep AJAX clean, but log fatal errors
error_reporting(E_ERROR | E_PARSE);

// ==========================================
// BACKEND LOGIC
// ==========================================

// Helper: Read JSON file safely
function read_collection($db) {
  $file = $db . ".json";
  if (!file_exists($file)) return [];
  $a = file_get_contents($file);
  return json_decode($a, true) ?? [];
}

// Helper: Write array to JSON file
function save_data($db, $data) {
  $file = fopen($db . ".json", "w");
  if ($file) {
    fwrite($file, json_encode($data, JSON_PRETTY_PRINT));
    fclose($file);
    return true;
  }
  return false;
}

// Helper: User specific DB prefix
function get_user_db($email) {
  return str_replace(['@', '.', '-'], '_', $email);
}

// Helper: Initialize files for new user
function initialize_user_files($email) {
  $db = get_user_db($email);
  if (!file_exists($db . "_food.json")) save_data($db . "_food", []);
  if (!file_exists($db . "_invoices.json")) save_data($db . "_invoices", []);
}

// Handle Authentication & POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  
  // --- AUTHENTICATION ---
  if (isset($_POST['signup'])) {
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    
    if (strlen($phone) !== 10 || strlen($password) <= 5) {
      $error = "Invalid phone number or password too short.";
    } else {
      $users = read_collection("users");
      $exists = false;
      foreach ($users as $u) if ($u['email'] === $email) $exists = true;
      
      if (!$exists) {
        $users[] = ['email' => $email, 'phone' => $phone, 'password' => $password];
        save_data("users", $users);
        initialize_user_files($email);
        $_SESSION['user'] = $email;
        header("Location: restaurent.php");
        exit;
      } else {
        $error = "Email already registered.";
      }
    }
  } elseif (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $users = read_collection("users");
    $authenticated = false;
    
    foreach ($users as $user) {
      if ($user['email'] === $email && $user['password'] === $password) {
        $_SESSION['user'] = $email;
        $authenticated = true;
        break;
      }
    }
    
    if ($authenticated) {
      header("Location: restaurent.php");
      exit;
    } else {
      $error = "Invalid credentials.";
    }
  } 
  
  // --- APP LOGIC (Only if logged in) ---
  elseif (isset($_SESSION['user'])) {
    $user_db = get_user_db($_SESSION['user']);
    
    // 1. ADD FOOD
    if (isset($_POST['add_food'])) {
      $data = read_collection($user_db . "_food");
      // Check for duplicates based on name
      $exists = false;
      foreach($data as $item) {
          if($item['name'] === $_POST['food_name']) $exists = true;
      }
      if(!$exists) {
          $data[] = [
            'name' => $_POST['food_name'], 
            'status' => $_POST['status'], 
            'price' => (float)$_POST['price']
          ];
          save_data($user_db . "_food", $data);
      }
    } 
    
    // 2. UPDATE FOOD (Fixed Logic)
    elseif (isset($_POST['update_food'])) {
      $data = read_collection($user_db . "_food");
      $old_name = $_POST['old_name'];
      $updated_data = [];
      
      foreach ($data as $item) {
        // Find by Old Name (Primary Key equivalent)
        if ($item['name'] === $old_name) {
          $updated_data[] = [
            'name' => $_POST['food_name'], // Allow name change
            'status' => $_POST['status'],
            'price' => (float)$_POST['price']
          ];
        } else {
          $updated_data[] = $item;
        }
      }
      save_data($user_db . "_food", $updated_data);
    } 
    
    // 3. DELETE FOOD (Fixed Logic)
    elseif (isset($_POST['delete_food'])) {
      $data = read_collection($user_db . "_food");
      $target_name = $_POST['food_name'];
      $new_data = [];
      
      foreach ($data as $item) {
        // Keep item if name does NOT match target
        if ($item['name'] !== $target_name) {
          $new_data[] = $item;
        }
      }
      save_data($user_db . "_food", $new_data);
    } 
    
    // 4. ADD INVOICE
    elseif (isset($_POST['add_invoice'])) {
      $items = json_decode($_POST['items'], true);
      $invoice = [
        'id' => uniqid(),
        'customer_name' => $_POST['customer_name'],
        'phone' => $_POST['phone'],
        'items' => $items,
        'gst_enabled' => $_POST['gst_enabled'] === 'true',
        'gst_value' => (float)$_POST['gst_value'],
        'discount_enabled' => $_POST['discount_enabled'] === 'true',
        'discount_value' => (float)$_POST['discount_value'],
        'grand_total' => (float)$_POST['grand_total'],
        'date' => date('Y-m-d H:i:s')
      ];
      $data = read_collection($user_db . "_invoices");
      $data[] = $invoice;
      save_data($user_db . "_invoices", $data);
    } 
    
    // 5. UPDATE INVOICE (Fixed Logic)
    elseif (isset($_POST['update_invoice'])) {
      $data = read_collection($user_db . "_invoices");
      $target_id = $_POST['old_id'];
      $updated_list = [];
      
      foreach ($data as $inv) {
        if ($inv['id'] === $target_id) {
          // Replace with new data, keeping ID and Date
          $updated_list[] = [
            'id' => $target_id,
            'customer_name' => $_POST['customer_name'],
            'phone' => $_POST['phone'],
            'items' => json_decode($_POST['items'], true),
            'gst_enabled' => $_POST['gst_enabled'] === 'true',
            'gst_value' => (float)$_POST['gst_value'],
            'discount_enabled' => $_POST['discount_enabled'] === 'true',
            'discount_value' => (float)$_POST['discount_value'],
            'grand_total' => (float)$_POST['grand_total'],
            'date' => $inv['date'] // Preserve original date
          ];
        } else {
          $updated_list[] = $inv;
        }
      }
      save_data($user_db . "_invoices", $updated_list);
    } 
    
    // 6. DELETE INVOICE (Fixed Logic)
    elseif (isset($_POST['delete_invoice'])) {
      $data = read_collection($user_db . "_invoices");
      $target_id = $_POST['invoice_id'];
      $new_data = [];
      
      foreach ($data as $inv) {
        if ($inv['id'] !== $target_id) {
          $new_data[] = $inv;
        }
      }
      save_data($user_db . "_invoices", $new_data);
    } 
    
    // 7. EXPORT CSV
    elseif (isset($_POST['export_csv'])) {
      header('Content-Type: text/csv');
      header('Content-Disposition: attachment; filename="transactions.csv"');
      $invoices = read_collection($user_db . "_invoices");
      $output = fopen('php://output', 'w');
      fputcsv($output, ['ID', 'Customer', 'Phone', 'Items', 'GST Enabled', 'GST Value', 'Discount Enabled', 'Discount Value', 'Grand Total', 'Date']);
      foreach ($invoices as $inv) {
        fputcsv($output, [
          $inv['id'],
          $inv['customer_name'],
          $inv['phone'],
          json_encode($inv['items']),
          $inv['gst_enabled'] ? 'Yes' : 'No',
          $inv['gst_value'],
          $inv['discount_enabled'] ? 'Yes' : 'No',
          $inv['discount_value'],
          $inv['grand_total'],
          $inv['date']
        ]);
      }
      fclose($output);
      exit;
    } 
    
    // 8. LOGOUT
    elseif (isset($_POST['logout'])) {
      session_destroy();
      exit;
    }
  }
}

// LOGIN PAGE UI
if (!isset($_SESSION['user'])) {
  // Ensure users DB exists
  if (!file_exists("users.json")) save_data("users", []);
  
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Medipharma | Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <style>
    body{font-family:"Plus Jakarta Sans",sans-serif;margin:0;background:#f3f4f6;color:#1f2937;display:flex;justify-content:center;align-items:center;height:100vh; background-image: radial-gradient(#e5e7eb 1px, transparent 1px); background-size: 20px 20px;}
    .login-card {background: white; padding: 2.5rem; border-radius: 16px; width: 90%; max-width: 400px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); border: 1px solid #e5e7eb;}
    h2 { margin-top:0; font-weight:700; text-align:center; color:#111827; font-size: 1.5rem; margin-bottom: 0.5rem;}
    p.subtitle { text-align: center; color: #6b7280; margin-bottom: 2rem; font-size: 0.9rem; }
    .input-group { margin-bottom: 1rem; position: relative; }
    .input-group i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #9ca3af; }
    input { width: 100%; padding: 0.75rem 1rem 0.75rem 2.5rem; border: 1px solid #e5e7eb; border-radius: 8px; outline: none; font-family: inherit; transition: all 0.2s; box-sizing: border-box; }
    input:focus { border-color: #6366f1; ring: 2px solid #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1); }
    button { width: 100%; padding: 0.75rem; background: #6366f1; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.2s; margin-bottom: 0.75rem; }
    button:hover { background: #4f46e5; }
    button.secondary { background: #f3f4f6; color: #1f2937; }
    button.secondary:hover { background: #e5e7eb; }
    .error { background: #fee2e2; color: #991b1b; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem; text-align: center; border: 1px solid #fecaca; }
  </style></head><body>
  <div class="login-card">
    <div style="text-align:center; margin-bottom:1rem;">
        <div style="width:48px; height:48px; background:#6366f1; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; color:white; font-size:24px;"><i class="ri-restaurant-2-fill"></i></div>
    </div>
    <h2>Welcome Back</h2>
    <p class="subtitle">Manage your restaurant efficiently.</p>
    <form method="POST">';
  if (isset($error)) echo "<div class='error'><i class='ri-error-warning-line'></i> $error</div>";
  echo '<div class="input-group"><i class="ri-mail-line"></i><input type="email" name="email" placeholder="Email address" required></div>
        <div class="input-group"><i class="ri-phone-line"></i><input type="tel" name="phone" placeholder="Phone (10 digits)" pattern="[0-9]{10}" title="10 digits required"></div>
        <div class="input-group"><i class="ri-lock-line"></i><input type="password" name="password" placeholder="Password (min 6 chars)" minlength="6" required></div>
        <button type="submit" name="login">Sign In</button>
        <button type="submit" name="signup" class="secondary">Create Account</button>
  </form></div></body></html>';
  exit;
}

// ==========================================
// DASHBOARD LOGIC & RENDER
// ==========================================

$user_db = get_user_db($_SESSION['user']);
$food_items = read_collection($user_db . "_food");
$invoices = read_collection($user_db . "_invoices");
$customers = [];
foreach ($invoices as $inv) {
  $customers[$inv['phone']] = $inv['customer_name'];
}

$thirty_days_ago = strtotime('-30 days');
$recent_invoices = array_filter($invoices, function($inv) use ($thirty_days_ago) {
  return strtotime($inv['date']) >= $thirty_days_ago;
});

$item_sales = [];
$revenue = 0;
$expenditure = 0; // Placeholder as logic for expenditure wasn't provided in original
foreach ($recent_invoices as $inv) {
  $revenue += $inv['grand_total'];
  foreach ($inv['items'] as $item) {
    if (!isset($item_sales[$item['name']])) $item_sales[$item['name']] = 0;
    $item_sales[$item['name']] += 1;
  }
}

arsort($item_sales);
$top5 = array_slice($item_sales, 0, 5, true);
$least5 = array_slice(array_reverse($item_sales, true), 0, 5, true);

$avg_daily_revenue = count($recent_invoices) > 0 ? $revenue / 30 : 0;
$predicted_revenue = $avg_daily_revenue * 30;
$predicted_top_item = !empty($top5) ? array_key_first($top5) : 'None';

// UI HELPER FUNCTIONS
function renderFoodTable($foods, $editable = true) {
  echo '<div class="table-responsive"><table><thead><tr><th>Item Name</th><th>Price</th><th>Status</th>';
  if ($editable) echo '<th class="text-right">Actions</th>';
  echo '</tr></thead><tbody>';
  if(empty($foods)){ echo '<tr><td colspan="4" class="empty-state">No food items added yet.</td></tr>'; }
  foreach ($foods as $food) {
    $statusClass = $food['status'] === 'available' ? 'badge-success' : 'badge-danger';
    $statusLabel = ucfirst($food['status']);
    
    // VITAL: Escape strings to prevent JS breaking on quotes/special chars
    $safeName = htmlspecialchars($food['name'], ENT_QUOTES);
    $safeStatus = htmlspecialchars($food['status'], ENT_QUOTES);
    $safePrice = (float)$food['price'];
    
    echo "<tr>
      <td class='fw-500'>{$safeName}</td>
      <td>₹{$safePrice}</td>
      <td><span class='badge $statusClass'>$statusLabel</span></td>";
    if ($editable) {
      echo "<td class='text-right'>
        <button onclick='editFood(\"{$safeName}\", \"{$safeStatus}\", {$safePrice})' class='btn-icon' title='Edit'><i class='ri-pencil-line'></i></button>
        <button onclick='deleteFood(\"{$safeName}\")' class='btn-icon text-danger' title='Delete'><i class='ri-delete-bin-line'></i></button>
      </td>";
    }
    echo '</tr>';
  }
  echo '</tbody></table></div>';
}

function renderInvoiceTable($invoices) {
  // Sort invoices by date descending for display
  usort($invoices, function($a, $b) { return strtotime($b['date']) - strtotime($a['date']); });
  
  echo '<div class="table-responsive"><table><thead><tr><th>Invoice ID</th><th>Customer</th><th>Total</th><th>Date</th><th class="text-right">Actions</th></tr></thead><tbody>';
  if(empty($invoices)){ echo '<tr><td colspan="5" class="empty-state">No invoices generated yet.</td></tr>'; }
  foreach ($invoices as $inv) {
    $dateObj = new DateTime($inv['date']);
    $formattedDate = $dateObj->format('M d, Y');
    $shortId = substr($inv['id'], 0, 8);
    $safeId = htmlspecialchars($inv['id'], ENT_QUOTES);
    $safeName = htmlspecialchars($inv['customer_name'], ENT_QUOTES);
    $firstLetter = strtoupper(substr($safeName, 0, 1));
    
    echo "<tr>
      <td><span class='mono'>#$shortId</span></td>
      <td>
        <div class='user-cell'>
            <div class='avatar-sm'>{$firstLetter}</div>
            <div>
                <div class='fw-500'>{$safeName}</div>
                <div class='text-muted text-xs'>{$inv['phone']}</div>
            </div>
        </div>
      </td>
      <td class='fw-600'>₹{$inv['grand_total']}</td>
      <td class='text-muted'>$formattedDate</td>
      <td class='text-right'>
        <button onclick='editInvoice(\"{$safeId}\")' class='btn-icon'><i class='ri-pencil-line'></i></button>
        <button onclick='deleteInvoice(\"{$safeId}\")' class='btn-icon text-danger'><i class='ri-delete-bin-line'></i></button>
      </td>
    </tr>";
  }
  echo '</tbody></table></div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | Medipharma</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  
  <style>
    /* === VARIABLES & RESET === */
    :root {
      --primary: #4f46e5; /* Indigo 600 */
      --primary-hover: #4338ca;
      --bg-body: #f9fafb;
      --bg-card: #ffffff;
      --bg-sidebar: #1e1b4b; /* Dark Indigo */
      --text-main: #111827;
      --text-muted: #6b7280;
      --border-color: #e5e7eb;
      --success: #10b981;
      --danger: #ef4444;
      --radius: 12px;
      --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
      --sidebar-width: 260px;
    }
    * { margin:0; padding:0; box-sizing:border-box; -webkit-font-smoothing: antialiased; }
    body { font-family:'Plus Jakarta Sans', sans-serif; background:var(--bg-body); color:var(--text-main); height: 100vh; overflow: hidden; display: flex;}
    
    /* === LAYOUT === */
    .sidebar { 
      width: var(--sidebar-width); 
      background: var(--bg-sidebar); 
      color: white; 
      display: flex; 
      flex-direction: column; 
      height: 100vh; 
      transition: transform 0.3s ease;
      z-index: 50;
    }
    .main-content { 
      flex: 1; 
      height: 100vh; 
      overflow-y: auto; 
      display: flex; 
      flex-direction: column; 
    }
    
    /* === SIDEBAR === */
    .brand { padding: 1.5rem; display: flex; align-items: center; gap: 0.75rem; font-size: 1.25rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .brand i { color: #818cf8; font-size: 1.5rem; }
    .nav-menu { padding: 1.5rem 1rem; flex: 1; display: flex; flex-direction: column; gap: 0.5rem; }
    .nav-item { 
      padding: 0.75rem 1rem; 
      border-radius: 8px; 
      cursor: pointer; 
      display: flex; 
      align-items: center; 
      gap: 0.75rem; 
      color: #c7d2fe; 
      transition: all 0.2s; 
      font-weight: 500; 
    }
    .nav-item:hover, .nav-item.active { background: rgba(255,255,255,0.1); color: white; }
    .nav-item i { font-size: 1.25rem; }
    .user-profile { padding: 1rem; margin: 1rem; background: rgba(0,0,0,0.2); border-radius: 8px; display: flex; align-items: center; gap: 0.75rem; }
    .user-avatar { width: 36px; height: 36px; background: #818cf8; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white; }

    /* === HEADER === */
    .top-bar { 
      background: var(--bg-card); 
      border-bottom: 1px solid var(--border-color); 
      padding: 1rem 2rem; 
      display: flex; 
      justify-content: space-between; 
      align-items: center; 
      position: sticky; 
      top: 0; 
      z-index: 40; 
    }
    .mobile-toggle { display: none; font-size: 1.5rem; cursor: pointer; margin-right: 1rem; }
    .page-title { font-size: 1.25rem; font-weight: 700; }

    /* === CONTENT === */
    .section-container { padding: 2rem; max-width: 1400px; margin: 0 auto; width: 100%; display: none; animation: fadeIn 0.3s ease; }
    .section-container.active { display: block; }
    
    /* === CARDS & GRID === */
    .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; }
    .card { background: var(--bg-card); border-radius: var(--radius); border: 1px solid var(--border-color); box-shadow: var(--shadow); padding: 1.5rem; overflow: hidden; }
    .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
    .card-title { font-size: 1.1rem; font-weight: 600; color: var(--text-main); }
    
    /* === STATS === */
    .stat-value { font-size: 1.8rem; font-weight: 700; color: var(--text-main); margin-top: 0.5rem; }
    .stat-label { color: var(--text-muted); font-size: 0.875rem; font-weight: 500; }
    .stat-icon { width: 48px; height: 48px; border-radius: 10px; background: #e0e7ff; color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 0.5rem; }

    /* === TABLES === */
    .table-responsive { overflow-x: auto; width: 100%; }
    table { width: 100%; border-collapse: collapse; font-size: 0.95rem; }
    th { text-align: left; color: var(--text-muted); font-weight: 600; padding: 1rem; border-bottom: 1px solid var(--border-color); background: #f9fafb; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; }
    td { padding: 1rem; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: #f9fafb; }
    .text-right { text-align: right; }
    .empty-state { text-align: center; padding: 3rem; color: var(--text-muted); font-style: italic; }
    
    /* === COMPONENTS === */
    .badge { padding: 0.25rem 0.75rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
    .badge-success { background: #dcfce7; color: #166534; }
    .badge-danger { background: #fee2e2; color: #991b1b; }
    .mono { font-family: 'JetBrains Mono', monospace; color: var(--text-muted); font-size: 0.85rem; }
    .user-cell { display: flex; align-items: center; gap: 0.75rem; }
    .avatar-sm { width: 32px; height: 32px; background: #f3f4f6; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.8rem; color: var(--text-muted); }
    
    .list-group { list-style: none; }
    .list-item { display: flex; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--border-color); }
    .list-item:last-child { border-bottom: none; }

    /* === BUTTONS & INPUTS === */
    .btn { background: var(--primary); color: white; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; transition: background 0.2s; font-size: 0.9rem; }
    .btn:hover { background: var(--primary-hover); }
    .btn-outline { background: white; border: 1px solid var(--border-color); color: var(--text-main); }
    .btn-outline:hover { background: #f9fafb; }
    .btn-icon { background: transparent; border: none; cursor: pointer; padding: 0.4rem; border-radius: 6px; color: var(--text-muted); transition: all 0.2s; font-size: 1.1rem; }
    .btn-icon:hover { background: #f3f4f6; color: var(--text-main); }
    .btn-icon.text-danger:hover { background: #fee2e2; color: #ef4444; }
    .btn-sm { padding: 0.4rem 0.8rem; font-size: 0.8rem; }

    input, select { width: 100%; padding: 0.65rem; background: white; border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-main); outline: none; transition: all 0.2s; font-family: inherit; }
    input:focus, select:focus { border-color: var(--primary); ring: 2px solid var(--primary); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1); }
    .form-group { margin-bottom: 1rem; }
    label { display: block; margin-bottom: 0.4rem; font-size: 0.875rem; font-weight: 500; color: var(--text-main); }

    /* === MODAL === */
    .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); z-index: 100; justify-content: center; align-items: center; opacity: 0; transition: opacity 0.3s; }
    .modal.show { opacity: 1; }
    .modal-content { background: white; padding: 2rem; border-radius: 16px; width: 90%; max-width: 500px; max-height: 85vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); transform: translateY(20px); transition: transform 0.3s; }
    .modal.show .modal-content { transform: translateY(0); }
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
    .close { font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }

    /* === HELPERS === */
    .text-muted { color: var(--text-muted); }
    .text-xs { font-size: 0.75rem; }
    .fw-500 { font-weight: 500; }
    .fw-600 { font-weight: 600; }
    .mt-1 { margin-top: 0.25rem; }

    /* === MOBILE === */
    @media (max-width: 768px) {
      .sidebar { position: fixed; left: -100%; width: 80%; max-width: 300px; }
      .sidebar.active { left: 0; transform: none; box-shadow: 0 0 20px rgba(0,0,0,0.5); }
      .mobile-toggle { display: block; }
      .grid-4 { grid-template-columns: 1fr; }
      .grid-2 { grid-template-columns: 1fr; }
      .page-title { font-size: 1.1rem; }
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    
    /* Invoice Creator Specific */
    .invoice-builder { display: grid; grid-template-columns: 300px 1fr; gap: 1.5rem; }
    @media(max-width: 900px) { .invoice-builder { grid-template-columns: 1fr; } }
    .food-item-row { background: #f9fafb; padding: 0.5rem; border-radius: 8px; border: 1px solid #f3f4f6; align-items: center; }
    .summary-card { background: #f8fafc; border-radius: 8px; padding: 1rem; margin-top: 1rem; border: 1px solid #e2e8f0; }
    .summary-row { display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem; }
    .grand-total { font-size: 1.2rem; font-weight: 700; border-top: 1px dashed var(--border-color); padding-top: 0.5rem; margin-top: 0.5rem; }
  </style>
</head>
<body>

  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <i class="ri-restaurant-2-fill"></i> Medipharma
    </div>
    <nav class="nav-menu">
      <div class="nav-item active" onclick="showSection('dashboard', this)">
        <i class="ri-dashboard-line"></i> <span>Dashboard</span>
      </div>
      <div class="nav-item" onclick="showSection('food', this)">
        <i class="ri-goblet-line"></i> <span>Food Items</span>
      </div>
      <div class="nav-item" onclick="showSection('invoices', this)">
        <i class="ri-file-list-3-line"></i> <span>Invoices</span>
      </div>
      <div class="nav-item" onclick="showSection('create-invoice', this)">
        <i class="ri-add-circle-line"></i> <span>New Invoice</span>
      </div>
    </nav>
    <div class="user-profile">
      <div class="user-avatar"><i class="ri-user-line"></i></div>
      <div style="flex:1; overflow:hidden;">
        <div class="text-xs text-muted">Signed in as</div>
        <div style="font-size:0.85rem; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($_SESSION['user']); ?></div>
      </div>
      <button onclick="logout()" class="btn-icon" style="color:#fff"><i class="ri-logout-box-r-line"></i></button>
    </div>
  </aside>

  <main class="main-content">
    <div class="top-bar">
      <div style="display:flex; align-items:center;">
        <i class="ri-menu-line mobile-toggle" onclick="toggleSidebar()"></i>
        <h1 class="page-title" id="pageTitle">Dashboard</h1>
      </div>
      <div>
        </div>
    </div>

    <div id="dashboard" class="section-container active">
      <div class="grid-4">
        <div class="card">
          <div class="card-body">
            <div class="stat-icon"><i class="ri-money-dollar-circle-line"></i></div>
            <div class="stat-label">Revenue (30d)</div>
            <div class="stat-value">₹<?= number_format($revenue, 2) ?></div>
          </div>
        </div>
        <div class="card">
          <div class="card-body">
             <div class="stat-icon" style="background:#fee2e2; color:#ef4444"><i class="ri-arrow-down-circle-line"></i></div>
             <div class="stat-label">Expenditure (30d)</div>
             <div class="stat-value">₹<?= number_format($expenditure, 2) ?></div>
          </div>
        </div>
        <div class="card">
          <div class="card-body">
             <div class="stat-icon" style="background:#dcfce7; color:#10b981"><i class="ri-line-chart-line"></i></div>
             <div class="stat-label">Forecast (Next 30d)</div>
             <div class="stat-value">₹<?= number_format($predicted_revenue, 2) ?></div>
          </div>
        </div>
        <div class="card">
           <div class="card-body">
             <div class="stat-icon" style="background:#fef3c7; color:#d97706"><i class="ri-star-line"></i></div>
             <div class="stat-label">Top Item</div>
             <div class="stat-value" style="font-size:1.2rem; margin-top:0.8rem"><?= htmlspecialchars($predicted_top_item) ?></div>
           </div>
        </div>
      </div>

      <div class="grid-2">
        <div class="card">
          <div class="card-header">
            <div class="card-title">Best Selling Items</div>
            <i class="ri-bar-chart-fill text-muted"></i>
          </div>
          <ul class="list-group">
            <?php 
            if(empty($top5)) echo "<li class='text-muted text-xs'>No data available</li>";
            foreach ($top5 as $item => $count) {
                $safeItem = htmlspecialchars($item);
                echo "<li class='list-item'>
                  <div class='fw-500'>$safeItem</div>
                  <div class='text-muted text-xs'>$count orders</div>
                </li>";
            } 
            ?>
          </ul>
        </div>
        <div class="card">
          <div class="card-header">
            <div class="card-title">Low Performing Items</div>
             <i class="ri-arrow-down-line text-muted"></i>
          </div>
           <ul class="list-group">
            <?php 
             if(empty($least5)) echo "<li class='text-muted text-xs'>No data available</li>";
             foreach ($least5 as $item => $count) {
                 $safeItem = htmlspecialchars($item);
                 echo "<li class='list-item'><div class='fw-500'>$safeItem</div><div class='text-muted text-xs'>$count orders</div></li>"; 
             }
            ?>
          </ul>
        </div>
      </div>
    </div>

    <div id="food" class="section-container">
      <div class="card">
        <div class="card-header">
          <div class="card-title">Menu Management</div>
          <button onclick="openFoodModal()" class="btn"><i class="ri-add-line"></i> Add Item</button>
        </div>
        <?php renderFoodTable($food_items); ?>
      </div>
    </div>

    <div id="invoices" class="section-container">
      <div class="card">
        <div class="card-header">
          <div class="card-title">Transaction History</div>
          <form method="POST" style="display:inline;">
            <button type="submit" name="export_csv" class="btn btn-outline"><i class="ri-download-line"></i> Export CSV</button>
          </form>
        </div>
        <?php renderInvoiceTable($invoices); ?>
      </div>
    </div>

    <div id="create-invoice" class="section-container">
      <div class="invoice-builder">
        <div class="card" style="height:fit-content;">
            <div class="card-header"><div class="card-title">Customer Info</div></div>
            <div class="form-group">
                <label>Phone Number</label>
                <div style="position:relative;">
                  <input type="tel" id="customerPhone" list="customerList" onchange="loadCustomer(this.value)" placeholder="Search or enter...">
                  <i class="ri-search-line" style="position:absolute; right:10px; top:10px; color:#9ca3af;"></i>
                </div>
                <datalist id="customerList"><?php foreach ($customers as $phone => $name) echo "<option value='".htmlspecialchars($phone)."'>".htmlspecialchars($name)."</option>"; ?></datalist>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="customerName" placeholder="Auto-filled if exists" readonly>
            </div>
        </div>

        <div class="card">
           <div class="card-header">
             <div class="card-title">Order Details</div>
             <button class="btn btn-sm btn-outline" onclick="addNewItemRow()">+ Add Row</button>
           </div>
           
           <div class="form-group">
             <div id="foodItemsContainer">
                <div class="food-item-row" style="display:flex;gap:0.5rem;margin-bottom:0.5rem;">
                    <select class="food-select" onchange="addItemRow(this)">
                        <option value="" selected disabled>Select Item...</option>
                        <?php foreach ($food_items as $f) {
                            if ($f['status'] === 'available') {
                                $val = htmlspecialchars($f['name']) . '|' . $f['price'];
                                echo "<option value='$val'>" . htmlspecialchars($f['name']) . " - ₹{$f['price']}</option>"; 
                            }
                        } ?>
                    </select>
                    <input type="number" class="food-qty" value="1" min="1" style="width:80px; text-align:center;">
                    <button type="button" class="btn-icon text-danger" onclick="removeItemRow(this)"><i class="ri-close-line"></i></button>
                </div>
             </div>
           </div>

           <div class="summary-card">
               <div class="summary-row">
                   <label style="display:flex; align-items:center; gap:5px; cursor:pointer;">
                       <input type="checkbox" id="gstToggle" style="width:auto;"> Apply GST (%)
                   </label>
                   <input type="number" id="gstValue" value="0" step="0.01" disabled style="width:80px; padding:0.3rem;">
               </div>
               <div class="summary-row">
                   <label style="display:flex; align-items:center; gap:5px; cursor:pointer;">
                       <input type="checkbox" id="discountToggle" style="width:auto;"> Apply Discount (%)
                   </label>
                   <input type="number" id="discountValue" value="0" step="0.01" disabled style="width:80px; padding:0.3rem;">
               </div>
               <div class="summary-row grand-total">
                   <span>Total Payable</span>
                   <span>₹<span id="grandTotal">0.00</span></span>
               </div>
           </div>

           <div style="margin-top:1.5rem; text-align:right;">
               <button class="btn" style="width:100%; justify-content:center; padding:1rem;" onclick="submitInvoice()">
                   Generate Invoice <i class="ri-arrow-right-line"></i>
               </button>
           </div>
        </div>
      </div>
    </div>
  </main>

  <div id="foodModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="foodModalTitle">Add Food Item</h3>
        <div class="close" onclick="closeModal('foodModal')">&times;</div>
      </div>
      <form id="foodForm">
        <input type="hidden" id="oldFoodName">
        <div class="form-group">
          <label>Item Name</label>
          <input type="text" id="foodName" required placeholder="e.g. Butter Chicken">
        </div>
        <div class="form-group">
          <label>Price (₹)</label>
          <input type="number" id="foodPrice" step="0.01" required placeholder="0.00">
        </div>
        <div class="form-group">
          <label>Availability Status</label>
          <select id="foodStatus" required>
              <option value="available">Available</option>
              <option value="unavailable">Unavailable</option>
          </select>
        </div>
        <button type="button" class="btn" style="width:100%" onclick="saveFood()">Save Item</button>
      </form>
    </div>
  </div>

  <div id="invoiceModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Edit Invoice</h3>
        <div class="close" onclick="closeModal('invoiceModal')">&times;</div>
      </div>
      <form id="invoiceForm">
        <input type="hidden" id="invoiceId">
        <div class="form-group"><label>Customer Name</label><input type="text" id="editCustomerName" required></div>
        <div class="form-group"><label>Phone</label><input type="tel" id="editPhone" required></div>
        
        <div class="form-group" style="max-height:200px; overflow-y:auto; border:1px solid #eee; padding:0.5rem; border-radius:8px;">
            <label>Items</label>
            <div id="editItemsContainer"></div>
        </div>
        
        <div class="summary-card">
            <div class="summary-row">
                <label><input type="checkbox" id="editGstToggle" style="width:auto"> GST (%)</label>
                <input type="number" id="editGstValue" step="0.01" style="width:70px; padding:2px;">
            </div>
            <div class="summary-row">
                 <label><input type="checkbox" id="editDiscountToggle" style="width:auto"> Discount (%)</label>
                 <input type="number" id="editDiscountValue" step="0.01" style="width:70px; padding:2px;">
            </div>
            <div class="summary-row grand-total">
                <span>Total</span>
                <span>₹<span id="editGrandTotal">0.00</span></span>
            </div>
        </div>
        <button type="button" class="btn" style="width:100%; margin-top:1rem;" onclick="saveInvoice()">Update Invoice</button>
      </form>
    </div>
  </div>

  <script>
    // === NAVIGATION ===
    function showSection(sectionId, navElement) {
      document.querySelectorAll('.section-container').forEach(el => el.classList.remove('active'));
      document.getElementById(sectionId).classList.add('active');
      const titles = {'dashboard':'Dashboard', 'food':'Food Items', 'invoices':'Invoices', 'create-invoice':'Create Invoice'};
      document.getElementById('pageTitle').innerText = titles[sectionId];
      if(navElement) {
        document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
        navElement.classList.add('active');
      }
      document.getElementById('sidebar').classList.remove('active');
    }

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }

    function logout() {
      fetch('restaurent.php', { method: 'POST', body: new URLSearchParams({ 'logout': '1' }) })
        .then(() => window.location.href = 'restaurent.php');
    }

    // === MODALS ===
    function openFoodModal(title = 'Add Food Item', food = null) {
      const modal = document.getElementById('foodModal');
      document.getElementById('foodModalTitle').textContent = title;
      modal.style.display = 'flex';
      setTimeout(() => modal.classList.add('show'), 10);

      if (food) {
        // Decode HTML entities for input values
        const decode = (str) => {
             const txt = document.createElement("textarea");
             txt.innerHTML = str;
             return txt.value;
        };
        
        document.getElementById('oldFoodName').value = decode(food.name);
        document.getElementById('foodName').value = decode(food.name);
        document.getElementById('foodPrice').value = food.price;
        document.getElementById('foodStatus').value = food.status;
      } else {
        document.getElementById('foodForm').reset();
        document.getElementById('oldFoodName').value = '';
      }
    }

    function closeModal(id) {
      const modal = document.getElementById(id);
      modal.classList.remove('show');
      setTimeout(() => modal.style.display = 'none', 300);
    }

    // === DATA OPERATIONS ===
    function saveFood() {
      const form = new FormData();
      const oldName = document.getElementById('oldFoodName').value;
      
      if (!oldName) {
        form.append('add_food', '1');
      } else {
        form.append('update_food', '1');
        form.append('old_name', oldName);
      }
      
      form.append('food_name', document.getElementById('foodName').value);
      form.append('price', document.getElementById('foodPrice').value);
      form.append('status', document.getElementById('foodStatus').value);

      fetch('restaurent.php', { method: 'POST', body: form }).then(() => location.reload());
    }

    function deleteFood(name) {
      if (confirm('Are you sure you want to delete "' + name + '"?')) {
        const form = new FormData();
        form.append('delete_food', '1');
        form.append('food_name', name); // Only name needed for delete now
        fetch('restaurent.php', { method: 'POST', body: form }).then(() => location.reload());
      }
    }

    function editFood(name, status, price) {
      openFoodModal('Edit Food Item', { name, status, price: price.toString() });
    }

    // === INVOICE CREATION ===
    function loadCustomer(phone) {
      const customers = <?= json_encode($customers) ?>;
      document.getElementById('customerName').value = customers[phone] || '';
    }

    function addNewItemRow() {
      const container = document.getElementById('foodItemsContainer');
      const newRow = document.createElement('div');
      newRow.className = 'food-item-row';
      newRow.style.display = 'flex';
      newRow.style.gap = '0.5rem';
      newRow.style.marginBottom = '0.5rem';
      newRow.innerHTML = `
        <select class="food-select" onchange="addItemRow(this)">
             <option value="" selected disabled>Select Item...</option>
             <?php foreach ($food_items as $f) {
                if ($f['status'] === 'available') {
                   $val = htmlspecialchars($f['name']) . '|' . $f['price'];
                   echo "<option value='$val'>" . htmlspecialchars($f['name']) . " - ₹{$f['price']}</option>";
                }
             } ?>
        </select>
        <input type="number" class="food-qty" value="1" min="1" style="width:80px; text-align:center;">
        <button type="button" class="btn-icon text-danger" onclick="removeItemRow(this)"><i class="ri-close-line"></i></button>
      `;
      container.appendChild(newRow);
      newRow.querySelectorAll('input, select').forEach(el => el.addEventListener('input', calculateTotal));
    }

    function addItemRow(select) { calculateTotal(); }

    function removeItemRow(button) {
      button.closest('.food-item-row').remove();
      calculateTotal();
    }

    function calculateTotal() {
      let subtotal = 0;
      document.querySelectorAll('#foodItemsContainer .food-item-row').forEach(row => {
        const select = row.querySelector('.food-select');
        const qty = parseFloat(row.querySelector('.food-qty').value) || 0;
        if (select && select.value) {
          const [name, price] = select.value.split('|');
          subtotal += parseFloat(price) * qty;
        }
      });
      const gstEnabled = document.getElementById('gstToggle').checked;
      const discountEnabled = document.getElementById('discountToggle').checked;
      const gst = gstEnabled ? parseFloat(document.getElementById('gstValue').value) || 0 : 0;
      const discount = discountEnabled ? parseFloat(document.getElementById('discountValue').value) || 0 : 0;
      
      let total = subtotal;
      if (gst > 0) total += (total * gst / 100);
      if (discount > 0) total -= (total * discount / 100);
      document.getElementById('grandTotal').textContent = total.toFixed(2);
    }

    document.getElementById('gstToggle').addEventListener('change', function() {
      document.getElementById('gstValue').disabled = !this.checked;
      calculateTotal();
    });
    document.getElementById('discountToggle').addEventListener('change', function() {
      document.getElementById('discountValue').disabled = !this.checked;
      calculateTotal();
    });
    document.getElementById('gstValue').addEventListener('input', calculateTotal);
    document.getElementById('discountValue').addEventListener('input', calculateTotal);
    
    document.querySelectorAll('#foodItemsContainer input, #foodItemsContainer select').forEach(el => el.addEventListener('input', calculateTotal));

    function submitInvoice() {
      const items = [];
      document.querySelectorAll('#foodItemsContainer .food-item-row').forEach(row => {
        const select = row.querySelector('.food-select');
        const qty = parseInt(row.querySelector('.food-qty').value) || 0;
        if (select.value && qty > 0) {
          const [name, price] = select.value.split('|');
          // Important: Decode name if needed, but usually sending strict value is fine. 
          // Since value was encoded in PHP, it might contain entities. 
          // Best to rely on clean values or handle on backend. 
          // For now, simple split works as we just need name reference.
          for (let i = 0; i < qty; i++) items.push({ name: name, price: parseFloat(price) });
        }
      });
      if (items.length === 0) { alert('Please add at least one food item.'); return; }
      
      const form = new FormData();
      form.append('add_invoice', '1');
      form.append('customer_name', document.getElementById('customerName').value);
      form.append('phone', document.getElementById('customerPhone').value);
      form.append('items', JSON.stringify(items));
      form.append('gst_enabled', document.getElementById('gstToggle').checked);
      form.append('gst_value', document.getElementById('gstValue').value || '0');
      form.append('discount_enabled', document.getElementById('discountToggle').checked);
      form.append('discount_value', document.getElementById('discountValue').value || '0');
      form.append('grand_total', document.getElementById('grandTotal').textContent);
      fetch('restaurent.php', { method: 'POST', body: form })
        .then(() => { location.reload(); });
    }

    // === EDIT INVOICE ===
    function editInvoice(id) {
      const invoices = <?= json_encode($invoices) ?>;
      const invoice = invoices.find(inv => inv.id === id);
      if (!invoice) return;
      
      document.getElementById('invoiceId').value = invoice.id;
      document.getElementById('editCustomerName').value = invoice.customer_name;
      document.getElementById('editPhone').value = invoice.phone;
      
      const container = document.getElementById('editItemsContainer');
      container.innerHTML = '';
      
      const itemMap = {};
      invoice.items.forEach(item => {
        if (!itemMap[item.name]) itemMap[item.name] = { price: item.price, qty: 0 };
        itemMap[item.name].qty++;
      });

      Object.entries(itemMap).forEach(([name, data]) => {
        const row = document.createElement('div');
        row.className = 'food-item-row';
        row.style.display = 'flex';
        row.style.gap = '0.5rem';
        row.style.marginBottom = '0.5rem';
        // Note: Values in invoice history are raw names, so we can display them directly
        row.innerHTML = `
          <select class="food-select" disabled style="background:#eee"><option value="${name}|${data.price}" selected>${name} - ₹${data.price}</option></select>
          <input type="number" class="food-qty" value="${data.qty}" min="1" style="width:80px;" oninput="calculateEditTotal()">
          <button type="button" class="btn-icon text-danger" onclick="removeItemRow(this)"><i class="ri-close-line"></i></button>
        `;
        container.appendChild(row);
      });

      document.getElementById('editGstToggle').checked = invoice.gst_enabled;
      document.getElementById('editGstValue').value = invoice.gst_value;
      document.getElementById('editGstValue').disabled = !invoice.gst_enabled;
      document.getElementById('editDiscountToggle').checked = invoice.discount_enabled;
      document.getElementById('editDiscountValue').value = invoice.discount_value;
      document.getElementById('editDiscountValue').disabled = !invoice.discount_enabled;
      document.getElementById('editGrandTotal').textContent = invoice.grand_total.toFixed(2);
      
      const modal = document.getElementById('invoiceModal');
      modal.style.display = 'flex';
      setTimeout(() => modal.classList.add('show'), 10);
    }

    function calculateEditTotal() {
      let subtotal = 0;
      document.querySelectorAll('#editItemsContainer .food-item-row').forEach(row => {
        const price = parseFloat(row.querySelector('.food-select').value.split('|')[1]);
        const qty = parseInt(row.querySelector('.food-qty').value) || 0;
        subtotal += price * qty;
      });
      const gstEnabled = document.getElementById('editGstToggle').checked;
      const discountEnabled = document.getElementById('editDiscountToggle').checked;
      const gst = gstEnabled ? parseFloat(document.getElementById('editGstValue').value) || 0 : 0;
      const discount = discountEnabled ? parseFloat(document.getElementById('editDiscountValue').value) || 0 : 0;
      let total = subtotal;
      if (gst > 0) total += (total * gst / 100);
      if (discount > 0) total -= (total * discount / 100);
      document.getElementById('editGrandTotal').textContent = total.toFixed(2);
    }

    document.getElementById('editGstToggle').addEventListener('change', function() {
      document.getElementById('editGstValue').disabled = !this.checked;
      calculateEditTotal();
    });
    document.getElementById('editDiscountToggle').addEventListener('change', function() {
      document.getElementById('editDiscountValue').disabled = !this.checked;
      calculateEditTotal();
    });
    document.getElementById('editGstValue').addEventListener('input', calculateEditTotal);
    document.getElementById('editDiscountValue').addEventListener('input', calculateEditTotal);

    function saveInvoice() {
      const items = [];
      document.querySelectorAll('#editItemsContainer .food-item-row').forEach(row => {
        const val = row.querySelector('.food-select').value;
        const [name, price] = val.split('|');
        const qty = parseInt(row.querySelector('.food-qty').value) || 0;
        for (let i = 0; i < qty; i++) items.push({ name, price: parseFloat(price) });
      });
      
      const form = new FormData();
      form.append('update_invoice', '1');
      form.append('old_id', document.getElementById('invoiceId').value);
      form.append('customer_name', document.getElementById('editCustomerName').value);
      form.append('phone', document.getElementById('editPhone').value);
      form.append('items', JSON.stringify(items));
      form.append('gst_enabled', document.getElementById('editGstToggle').checked);
      form.append('gst_value', document.getElementById('editGstValue').value || '0');
      form.append('discount_enabled', document.getElementById('editDiscountToggle').checked);
      form.append('discount_value', document.getElementById('editDiscountValue').value || '0');
      form.append('grand_total', document.getElementById('editGrandTotal').textContent);
      
      fetch('restaurent.php', { method: 'POST', body: form }).then(() => location.reload());
    }

    function deleteInvoice(id) {
      if (confirm('Delete this invoice permanently?')) {
        const form = new FormData();
        form.append('delete_invoice', '1');
        form.append('invoice_id', id);
        fetch('restaurent.php', { method: 'POST', body: form }).then(() => location.reload());
      }
    }

    window.onclick = function(event) {
      if (event.target.classList.contains('modal')) closeModal(event.target.id);
    }
  </script>
</body>
</html>