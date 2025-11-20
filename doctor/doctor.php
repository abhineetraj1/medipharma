<?php
session_start();

// --- 1. DATA LAYER (JSON HANDLING) ---
function read_collection($db) {
  if (!file_exists($db . ".json")) return [];
  $a = file_get_contents($db . ".json");
  return json_decode($a, true) ?? [];
}

function write_collection($db, $entry) {
  create_collection($db);
  $a = file_get_contents($db . ".json");
  $data = json_decode($a, true) ?? [];
  array_push($data, $entry);
  $file = fopen($db . ".json", "w");
  fwrite($file, json_encode($data, JSON_PRETTY_PRINT));
  fclose($file);
}

function update_collection($db, $old_entry, $new_entry) {
  // Read
  $a = file_get_contents($db . ".json");
  $data = json_decode($a, true);
  $newData = [];
  
  // Replace
  foreach ($data as $entry) {
      if ($entry['id'] === $old_entry['id']) {
          $newData[] = $new_entry;
      } else {
          $newData[] = $entry;
      }
  }
  
  // Write
  $file = fopen($db . ".json", "w");
  fwrite($file, json_encode($newData, JSON_PRETTY_PRINT));
  fclose($file);
}

function create_collection($db) {
  if (!file_exists($db . ".json")) {
    file_put_contents($db . ".json", json_encode([], JSON_PRETTY_PRINT));
  }
}

function find_collection($db, $criteria) {
  if (!file_exists($db . ".json")) return null;
  $a = file_get_contents($db . ".json");
  $data = json_decode($a, true);
  if (!$data) return null;
  foreach ($data as $entry) {
    $match = true;
    foreach ($criteria as $key => $value) {
      if (!isset($entry[$key]) || $entry[$key] !== $value) {
        $match = false;
        break;
      }
    }
    if ($match) return $entry;
  }
  return null;
}

function find_many_collections($db, $criteria) {
    if (!file_exists($db . ".json")) return [];
    $a = file_get_contents($db . ".json");
    $data = json_decode($a, true);
    if (!$data) return [];
    $results = [];
    foreach ($data as $entry) {
      $match = true;
      foreach ($criteria as $key => $value) {
        if (!isset($entry[$key]) || $entry[$key] !== $value) {
          $match = false;
          break;
        }
      }
      if ($match) $results[] = $entry;
    }
    return $results;
}

// --- 2. APP CONTROLLER ---

create_collection('users');
create_collection('invoices');

$error = '';
$success = '';

// Form Handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // REGISTER
    if ($action === 'register') {
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $pass = $_POST['password'];
        
        if (strlen($phone) < 10) $error = "Phone number invalid.";
        elseif (strlen($pass) <= 5) $error = "Password must be > 5 chars.";
        elseif (find_collection('users', ['email' => $email])) $error = "Email already exists.";
        else {
            $user = [
                'id' => uniqid(),
                'name' => $_POST['name'],
                'email' => $email,
                'phone' => $phone,
                'address' => $_POST['address'],
                'password' => password_hash($pass, PASSWORD_DEFAULT)
            ];
            write_collection('users', $user);
            $_SESSION['user_id'] = $user['id'];
            header("Location: doctor3.php");
            exit;
        }
    }

    // LOGIN
    if ($action === 'login') {
        $user = find_collection('users', ['email' => $_POST['email']]);
        if ($user && password_verify($_POST['password'], $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            header("Location: doctor3.php");
            exit;
        } else {
            $error = "Invalid credentials.";
        }
    }

    // SAVE INVOICE (CREATE OR UPDATE)
    if ($action === 'save_invoice' && isset($_SESSION['user_id'])) {
        $existing_id = $_POST['invoice_id'];
        $inv_id = $existing_id ?: uniqid();
        
        $data = [
            'id' => $inv_id,
            'doctor_id' => $_SESSION['user_id'],
            'date' => $_POST['date'],
            'created_at' => date('Y-m-d H:i:s'),
            'patient' => [
                'name' => $_POST['p_name'],
                'phone' => $_POST['p_phone'],
                'age' => $_POST['p_age'],
                'gender' => $_POST['p_gender'],
                'weight' => $_POST['p_weight'],
            ],
            'symptoms' => json_decode($_POST['symptoms_json'], true),
            'diagnosis' => json_decode($_POST['diagnosis_json'], true),
            'medicines' => json_decode($_POST['medicines_json'], true),
            'services' => json_decode($_POST['services_json'], true),
            'financials' => [
                'gst_enabled' => isset($_POST['gst_enabled']),
                'gst_percent' => $_POST['gst_percent'] ?? 0,
                'discount_enabled' => isset($_POST['discount_enabled']),
                'discount_percent' => $_POST['discount_percent'] ?? 0,
                'total' => $_POST['final_total'] ?? 0
            ]
        ];

        if ($existing_id) {
            $old = find_collection('invoices', ['id' => $existing_id]);
            update_collection('invoices', $old, $data);
        } else {
            write_collection('invoices', $data);
        }
        
        header("Location: doctor3.php?view=history");
        exit;
    }

    // UPDATE PROFILE
    if ($action === 'update_profile' && isset($_SESSION['user_id'])) {
        $old = find_collection('users', ['id' => $_SESSION['user_id']]);
        $new = $old;
        $new['name'] = $_POST['name'];
        $new['email'] = $_POST['email'];
        $new['phone'] = $_POST['phone'];
        $new['address'] = $_POST['address'];
        if (!empty($_POST['password']) && strlen($_POST['password']) > 5) {
            $new['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        update_collection('users', $old, $new);
        $success = "Profile updated.";
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: doctor3.php");
    exit;
}

// Data Loading
$currentUser = null;
$dashboardData = ['income' => 0, 'viral' => []];
$history = [];
$unique_patients = []; 
$unique_medicines = [];

if (isset($_SESSION['user_id'])) {
    $currentUser = find_collection('users', ['id' => $_SESSION['user_id']]);
    $all_invoices = find_many_collections('invoices', ['doctor_id' => $_SESSION['user_id']]);
    
    $thirty_days_ago = strtotime('-30 days');
    $symptom_counts = [];

    foreach ($all_invoices as $inv) {
        // Auto Suggest Indexes
        $unique_patients[$inv['patient']['phone']] = $inv['patient']; 
        if(isset($inv['medicines'])) {
            foreach($inv['medicines'] as $m) $unique_medicines[$m['name']] = $m['name'];
        }

        // Stats
        $invDate = strtotime($inv['date']);
        if ($invDate >= $thirty_days_ago) {
            $dashboardData['income'] += floatval($inv['financials']['total']);
            if (isset($inv['symptoms'])) {
                foreach ($inv['symptoms'] as $sym) {
                    $name = strtolower(trim($sym['name']));
                    if($name) $symptom_counts[$name] = ($symptom_counts[$name] ?? 0) + 1;
                }
            }
        }
    }
    arsort($symptom_counts);
    $dashboardData['viral'] = array_slice($symptom_counts, 0, 5);
    $history = array_reverse($all_invoices);
}

// Public Share View
$publicInvoice = null;
$doctorDetails = null;
if (isset($_GET['share_id'])) {
    $publicInvoice = find_collection('invoices', ['id' => $_GET['share_id']]);
    if ($publicInvoice) {
        $doctorDetails = find_collection('users', ['id' => $publicInvoice['doctor_id']]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medipharma</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; color: #1a1a1a; }
        .sidebar-link.active { background-color: #000; color: #fff; }
        @media print { .no-print { display: none !important; } body { background: white; } }
    </style>
</head>
<body>


<?php if ($publicInvoice && $doctorDetails): ?>
    <div class="max-w-3xl mx-auto p-8 bg-white min-h-screen print-area">
        <div class="flex justify-between items-start border-b-2 border-black pb-6 mb-6">
            <div>
                <h1 class="text-4xl font-bold tracking-tighter">INVOICE</h1>
                <p class="text-gray-500 mt-1">#<?= $publicInvoice['id'] ?></p>
                <p class="text-sm text-gray-500"><?= $publicInvoice['date'] ?></p>
            </div>
            <div class="text-right">
                <h2 class="text-xl font-bold uppercase"><?= htmlspecialchars($doctorDetails['name']) ?></h2>
                <p><?= htmlspecialchars($doctorDetails['email']) ?></p>
                <p><?= htmlspecialchars($doctorDetails['phone']) ?></p>
                <p class="text-sm w-48 ml-auto"><?= htmlspecialchars($doctorDetails['address']) ?></p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-8 text-sm bg-gray-50 p-4 rounded">
            <div>
                <span class="block text-gray-500 text-xs uppercase font-bold">Patient Name</span>
                <span class="font-medium text-lg"><?= htmlspecialchars($publicInvoice['patient']['name']) ?></span>
            </div>
            <div class="text-right">
                <span class="block text-gray-500 text-xs uppercase font-bold">Details</span>
                <span><?= $publicInvoice['patient']['age'] ?> Y / <?= $publicInvoice['patient']['gender'] ?> / <?= $publicInvoice['patient']['weight'] ?>kg</span>
                <br>
                <span><?= htmlspecialchars($publicInvoice['patient']['phone']) ?></span>
            </div>
        </div>

        <?php if(!empty($publicInvoice['diagnosis'])): ?>
        <div class="mb-6">
            <h3 class="font-bold border-b border-gray-300 mb-2 pb-1">Diagnosis</h3>
            <div class="flex flex-wrap gap-2">
                <?php foreach($publicInvoice['diagnosis'] as $d): ?>
                    <span class="bg-gray-100 px-2 py-1 rounded text-sm"><?= htmlspecialchars($d['name']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="mb-6">
            <h3 class="font-bold border-b border-gray-300 mb-2 pb-1">Medicines</h3>
            <table class="w-full text-sm text-left">
                <thead><tr class="text-gray-500"><th class="pb-2">Medicine</th><th class="pb-2">Dosage</th><th class="pb-2">Timing</th><th class="pb-2">Duration</th></tr></thead>
                <tbody>
                <?php foreach($publicInvoice['medicines'] as $m): ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-2 font-medium"><?= htmlspecialchars($m['name']) ?></td>
                        <td class="py-2"><?= htmlspecialchars($m['quantity']) ?></td>
                        <td class="py-2"><?= htmlspecialchars($m['when']) ?> (<?= htmlspecialchars($m['time']) ?>)</td>
                        <td class="py-2"><?= htmlspecialchars($m['days']) ?> Days</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mb-6">
            <h3 class="font-bold border-b border-gray-300 mb-2 pb-1">Services</h3>
            <table class="w-full text-sm text-left">
                <thead><tr class="text-gray-500"><th class="pb-2">Service</th><th class="pb-2 text-right">Cost</th></tr></thead>
                <tbody>
                <?php $subtotal = 0; foreach($publicInvoice['services'] as $s): $subtotal += ($s['cost']*$s['qty']); ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-2"><?= htmlspecialchars($s['name']) ?> <span class="text-xs text-gray-400">x<?= $s['qty'] ?></span></td>
                        <td class="py-2 text-right"><?= number_format($s['cost']*$s['qty'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="flex justify-end border-t-2 border-black pt-4">
            <div class="w-64">
                <div class="flex justify-between mb-1"><span>Subtotal</span> <span><?= number_format($subtotal, 2) ?></span></div>
                <?php if($publicInvoice['financials']['gst_enabled']): ?>
                    <div class="flex justify-between mb-1 text-sm text-gray-600"><span>GST (<?= $publicInvoice['financials']['gst_percent'] ?>%)</span> <span>+</span></div>
                <?php endif; ?>
                <?php if($publicInvoice['financials']['discount_enabled']): ?>
                    <div class="flex justify-between mb-1 text-sm text-gray-600"><span>Discount (<?= $publicInvoice['financials']['discount_percent'] ?>%)</span> <span>-</span></div>
                <?php endif; ?>
                <div class="flex justify-between font-bold text-xl mt-2 pt-2 border-t border-gray-200">
                    <span>Total</span> <span><?= number_format($publicInvoice['financials']['total'], 2) ?></span>
                </div>
            </div>
        </div>
        <div class="mt-12 text-center text-xs text-gray-400 no-print">
            <button onclick="window.print()" class="bg-black text-white px-6 py-2 rounded hover:bg-gray-800">Print Invoice</button>
            <a href="doctor3.php" class="block mt-2 underline">Go to Home</a>
        </div>
    </div>
    </body></html>
<?php exit; endif; ?>


<?php if (!isset($_SESSION['user_id'])): ?>
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md p-8 rounded-xl shadow-2xl border">
            <h1 class="text-3xl font-bold mb-6 text-center">Doctor Portal</h1>
            <?php if($error): ?><div class="bg-red-50 text-red-600 p-3 rounded mb-4 text-sm text-center"><?= $error ?></div><?php endif; ?>
            <div class="flex mb-6 border-b">
                <button onclick="toggleAuth('login')" id="tab-login" class="w-1/2 pb-2 border-b-2 border-black font-medium">Login</button>
                <button onclick="toggleAuth('register')" id="tab-register" class="w-1/2 pb-2 text-gray-400">Register</button>
            </div>
            <form id="form-login" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="login">
                <input type="email" name="email" placeholder="Email" required class="w-full p-3 border rounded">
                <input type="password" name="password" placeholder="Password" required class="w-full p-3 border rounded">
                <button class="w-full bg-black text-white py-3 rounded">Login</button>
            </form>
            <form id="form-register" method="POST" class="hidden space-y-3">
                <input type="hidden" name="action" value="register">
                <input type="text" name="name" placeholder="Full Name" required class="w-full p-3 border rounded">
                <input type="email" name="email" placeholder="Email" required class="w-full p-3 border rounded">
                <input type="tel" name="phone" placeholder="Phone (10+ digits)" required class="w-full p-3 border rounded">
                <input type="text" name="address" placeholder="Address" required class="w-full p-3 border rounded">
                <input type="password" name="password" placeholder="Password (>5 chars)" required class="w-full p-3 border rounded">
                <button class="w-full bg-black text-white py-3 rounded">Register</button>
            </form>
        </div>
    </div>
    <script>
        function toggleAuth(type) {
            document.getElementById('form-login').classList.toggle('hidden', type !== 'login');
            document.getElementById('form-register').classList.toggle('hidden', type !== 'register');
            document.getElementById('tab-login').className = type === 'login' ? 'w-1/2 pb-2 border-b-2 border-black font-medium' : 'w-1/2 pb-2 text-gray-400';
            document.getElementById('tab-register').className = type === 'register' ? 'w-1/2 pb-2 border-b-2 border-black font-medium' : 'w-1/2 pb-2 text-gray-400';
        }
    </script>
<?php else: ?>
    <div class="flex flex-col md:flex-row min-h-screen bg-gray-50">
        <aside class="hidden md:flex flex-col w-64 bg-white border-r h-screen sticky top-0">
            <div class="p-6 border-b"><h2 class="text-xl font-bold">Medipharma</h2></div>
            <nav class="p-4 space-y-2">
                <a href="?view=dashboard" class="sidebar-link block p-3 rounded hover:bg-gray-100 <?= (!isset($_GET['view']) || $_GET['view']=='dashboard')?'active':'' ?>"><i class="ri-dashboard-line mr-2"></i> Dashboard</a>
                <a href="?view=create" class="sidebar-link block p-3 rounded hover:bg-gray-100 <?= (isset($_GET['view']) && $_GET['view']=='create')?'active':'' ?>"><i class="ri-file-add-line mr-2"></i> New Invoice</a>
                <a href="?view=history" class="sidebar-link block p-3 rounded hover:bg-gray-100 <?= (isset($_GET['view']) && $_GET['view']=='history')?'active':'' ?>"><i class="ri-history-line mr-2"></i> History</a>
                <a href="?view=settings" class="sidebar-link block p-3 rounded hover:bg-gray-100 <?= (isset($_GET['view']) && $_GET['view']=='settings')?'active':'' ?>"><i class="ri-user-settings-line mr-2"></i> Settings</a>
            </nav>
            <div class="mt-auto p-4 border-t"><a href="?logout=true" class="text-red-500 flex items-center"><i class="ri-logout-box-line mr-2"></i> Logout</a></div>
        </aside>
        
        <div class="md:hidden bg-white p-4 border-b flex justify-between items-center">
            <span class="font-bold">Dr. <?= htmlspecialchars($currentUser['name']) ?></span>
            <div class="space-x-4">
                <a href="?view=create"><i class="ri-add-circle-line text-xl"></i></a>
                <a href="?view=history"><i class="ri-history-line text-xl"></i></a>
                <a href="?logout=true"><i class="ri-logout-box-r-line text-xl text-red-500"></i></a>
            </div>
        </div>

        <main class="flex-1 p-4 md:p-8 overflow-y-auto">
            
            <?php if (!isset($_GET['view']) || $_GET['view'] === 'dashboard'): ?>
                <h1 class="text-2xl font-bold mb-6">Overview</h1>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="bg-white p-6 rounded-xl border shadow-sm">
                        <div class="text-gray-500 mb-2">Income (30 Days)</div>
                        <div class="text-4xl font-bold text-green-600">$<?= number_format($dashboardData['income'], 2) ?></div>
                    </div>
                    <div class="bg-white p-6 rounded-xl border shadow-sm">
                        <h3 class="font-bold mb-4 border-b pb-2">Viral Symptoms (Top 5)</h3>
                        <?php foreach($dashboardData['viral'] as $sym => $count): ?>
                            <div class="flex justify-between py-1 border-b border-dashed last:border-0">
                                <span class="capitalize"><?= htmlspecialchars($sym) ?></span>
                                <span class="font-bold"><?= $count ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['view']) && $_GET['view'] === 'history'): ?>
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold">History</h1>
                    <a href="?view=create" class="bg-black text-white px-4 py-2 rounded text-sm">New Invoice</a>
                </div>
                <div class="bg-white rounded-xl border shadow-sm overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 border-b"><tr><th class="p-4">Date</th><th class="p-4">Patient</th><th class="p-4 text-right">Total</th><th class="p-4 text-center">Actions</th></tr></thead>
                        <tbody class="divide-y">
                            <?php foreach($history as $inv): ?>
                            <tr>
                                <td class="p-4"><?= $inv['date'] ?></td>
                                <td class="p-4 font-medium"><?= htmlspecialchars($inv['patient']['name']) ?><br><span class="text-gray-400 text-xs"><?= $inv['patient']['phone'] ?></span></td>
                                <td class="p-4 text-right font-bold">$<?= number_format($inv['financials']['total'], 2) ?></td>
                                <td class="p-4 text-center space-x-2">
                                    <a href="?view=create&edit_id=<?= $inv['id'] ?>" class="text-black hover:underline" title="Edit"><i class="ri-pencil-line text-lg"></i></a>
                                    <a href="?share_id=<?= $inv['id'] ?>" target="_blank" class="text-blue-600 hover:underline" title="View"><i class="ri-eye-line text-lg"></i></a>
                                    <button onclick="prompt('Copy Link:', '<?= 'http://'.$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'].'?share_id='.$inv['id'] ?>')" class="text-gray-500"><i class="ri-share-line text-lg"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['view']) && $_GET['view'] === 'create'): 
                $editData = null;
                if(isset($_GET['edit_id'])) {
                    $editData = find_collection('invoices', ['id' => $_GET['edit_id'], 'doctor_id' => $_SESSION['user_id']]);
                }
            ?>
                <form method="POST" onsubmit="prepareSubmission()" class="max-w-5xl mx-auto">
                    <input type="hidden" name="action" value="save_invoice">
                    <input type="hidden" name="invoice_id" value="<?= $editData['id'] ?? '' ?>">
                    
                    <div class="flex justify-between items-center mb-6">
                        <h1 class="text-2xl font-bold"><?= $editData ? 'Edit Invoice' : 'New Invoice' ?></h1>
                        <button type="submit" class="bg-black text-white px-6 py-2 rounded hover:bg-gray-800 shadow-lg">Save</button>
                    </div>

                    <div class="bg-white p-6 rounded-xl border shadow-sm mb-6">
                        <h3 class="font-bold mb-4 text-xs uppercase tracking-wider text-gray-500">Patient Details</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs mb-1">Phone</label>
                                <input type="tel" name="p_phone" list="list-phones" onchange="fillPatient(this.value)" value="<?= $editData['patient']['phone'] ?? '' ?>" class="w-full border p-2 rounded bg-gray-50" required placeholder="Search...">
                                <datalist id="list-phones"><?php foreach($unique_patients as $p) echo "<option value='{$p['phone']}'>{$p['name']}</option>"; ?></datalist>
                            </div>
                            <div><label class="block text-xs mb-1">Name</label><input type="text" name="p_name" id="p_name" value="<?= $editData['patient']['name'] ?? '' ?>" class="w-full border p-2 rounded" required></div>
                            <div class="grid grid-cols-3 gap-2">
                                <div><label class="block text-xs mb-1">Age</label><input type="number" name="p_age" id="p_age" value="<?= $editData['patient']['age'] ?? '' ?>" class="w-full border p-2 rounded"></div>
                                <div><label class="block text-xs mb-1">Sex</label><input type="text" name="p_gender" id="p_gender" value="<?= $editData['patient']['gender'] ?? '' ?>" class="w-full border p-2 rounded" placeholder="M/F"></div>
                                <div><label class="block text-xs mb-1">Wt</label><input type="number" name="p_weight" id="p_weight" value="<?= $editData['patient']['weight'] ?? '' ?>" class="w-full border p-2 rounded"></div>
                            </div>
                            <div><label class="block text-xs mb-1">Date</label><input type="date" name="date" value="<?= $editData['date'] ?? date('Y-m-d') ?>" class="w-full border p-2 rounded"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                        <div class="bg-white p-4 rounded-xl border shadow-sm">
                            <div class="flex justify-between mb-2"><h3 class="font-bold text-sm">Symptoms</h3><button type="button" onclick="addRow('symptom')" class="text-xs bg-gray-100 px-2 py-1 rounded">+ Add</button></div>
                            <div id="symptoms-container" class="space-y-2"></div>
                        </div>
                        <div class="bg-white p-4 rounded-xl border shadow-sm">
                            <div class="flex justify-between mb-2"><h3 class="font-bold text-sm">Diagnosis</h3><button type="button" onclick="addRow('diagnosis')" class="text-xs bg-gray-100 px-2 py-1 rounded">+ Add</button></div>
                            <div id="diagnosis-container" class="space-y-2"></div>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-xl border shadow-sm mb-6">
                        <div class="flex justify-between mb-2"><h3 class="font-bold text-sm">Prescription</h3><button type="button" onclick="addRow('medicine')" class="text-xs bg-black text-white px-3 py-1 rounded">+ Add</button></div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead><tr class="text-gray-500 text-xs"><th class="p-2">Name</th><th class="p-2">Qty</th><th class="p-2">Food</th><th class="p-2">Time</th><th class="p-2">Days</th><th></th></tr></thead>
                                <tbody id="medicines-container"></tbody>
                            </table>
                        </div>
                        <datalist id="list-meds"><?php foreach($unique_medicines as $m) echo "<option value='$m'>"; ?></datalist>
                    </div>

                    <div class="bg-white p-6 rounded-xl border shadow-sm">
                         <div class="flex justify-between mb-2"><h3 class="font-bold text-sm">Services</h3><button type="button" onclick="addRow('service')" class="text-xs bg-gray-100 px-2 py-1 rounded">+ Add</button></div>
                        <div id="services-container" class="space-y-2 mb-6"></div>

                        <div class="border-t pt-4 flex flex-col items-end space-y-2">
                            <div class="flex items-center gap-4">
                                <label class="text-sm"><input type="checkbox" name="gst_enabled" id="gst_check" onchange="calculateTotal()" <?= ($editData['financials']['gst_enabled'] ?? false) ? 'checked' : '' ?>> GST</label>
                                <input type="number" name="gst_percent" id="gst_val" value="<?= $editData['financials']['gst_percent'] ?? 18 ?>" class="w-16 border p-1 text-right text-sm" oninput="calculateTotal()"> %
                            </div>
                            <div class="flex items-center gap-4">
                                <label class="text-sm"><input type="checkbox" name="discount_enabled" id="disc_check" onchange="calculateTotal()" <?= ($editData['financials']['discount_enabled'] ?? false) ? 'checked' : '' ?>> Discount</label>
                                <input type="number" name="discount_percent" id="disc_val" value="<?= $editData['financials']['discount_percent'] ?? 0 ?>" class="w-16 border p-1 text-right text-sm" oninput="calculateTotal()"> %
                            </div>
                            <div class="text-xl font-bold mt-2">Total: $<span id="display_total">0.00</span></div>
                            <input type="hidden" name="final_total" id="final_total_input">
                        </div>
                    </div>

                    <input type="hidden" name="symptoms_json" id="sym_json">
                    <input type="hidden" name="diagnosis_json" id="dia_json">
                    <input type="hidden" name="medicines_json" id="med_json">
                    <input type="hidden" name="services_json" id="ser_json">
                </form>

                <script>
                    const patientsDB = <?= json_encode($unique_patients) ?>;
                    
                    // Edit Data Injection
                    const existingSymptoms = <?= json_encode($editData['symptoms'] ?? []) ?>;
                    const existingDiagnosis = <?= json_encode($editData['diagnosis'] ?? []) ?>;
                    const existingMedicines = <?= json_encode($editData['medicines'] ?? []) ?>;
                    const existingServices = <?= json_encode($editData['services'] ?? []) ?>;

                    function fillPatient(phone) {
                        if(patientsDB[phone]) {
                            document.getElementById('p_name').value = patientsDB[phone].name;
                            document.getElementById('p_age').value = patientsDB[phone].age;
                            document.getElementById('p_gender').value = patientsDB[phone].gender;
                            document.getElementById('p_weight').value = patientsDB[phone].weight;
                        }
                    }

                    function addRow(type, data = null) {
                        const id = Date.now() + Math.random();
                        let html = '';
                        
                        // Helpers for value injection
                        const v = (key) => data ? data[key] : ''; 
                        
                        if(type === 'symptom') {
                            html = `<div class="flex gap-2" id="${id}">
                                <input type="text" value="${v('name')}" class="sym-name flex-1 border p-2 rounded text-sm" placeholder="Symptom">
                                <input type="number" value="${v('days')}" class="sym-days w-16 border p-2 rounded text-sm" placeholder="Days">
                                <select class="sym-type border p-2 rounded text-sm">
                                    <option ${v('type')=='Mild'?'selected':''}>Mild</option>
                                    <option ${v('type')=='Medium'?'selected':''}>Medium</option>
                                    <option ${v('type')=='Severe'?'selected':''}>Severe</option>
                                </select>
                                <button type="button" onclick="removeRow('${id}')" class="text-red-500"><i class="ri-close-circle-line"></i></button>
                            </div>`;
                            document.getElementById('symptoms-container').insertAdjacentHTML('beforeend', html);
                        } else if (type === 'diagnosis') {
                            html = `<div class="flex gap-2" id="${id}">
                                <input type="text" value="${v('name')}" class="dia-name flex-1 border p-2 rounded text-sm" placeholder="Condition">
                                <button type="button" onclick="removeRow('${id}')" class="text-red-500"><i class="ri-close-circle-line"></i></button>
                            </div>`;
                            document.getElementById('diagnosis-container').insertAdjacentHTML('beforeend', html);
                        } else if (type === 'medicine') {
                            html = `<tr id="${id}" class="border-b">
                                <td class="p-2"><input value="${v('name')}" list="list-meds" class="med-name w-full border p-1 rounded"></td>
                                <td class="p-2"><input value="${v('quantity')}" class="med-qty w-full border p-1 rounded"></td>
                                <td class="p-2"><select class="med-food w-full border p-1 rounded"><option ${v('when')=='After Food'?'selected':''}>After Food</option><option ${v('when')=='Before Food'?'selected':''}>Before Food</option></select></td>
                                <td class="p-2"><input value="${v('time')}" class="med-time w-full border p-1 rounded" placeholder="1-0-1"></td>
                                <td class="p-2"><input value="${v('days')}" class="med-days w-full border p-1 rounded"></td>
                                <td class="p-2"><button type="button" onclick="removeRow('${id}')" class="text-red-500"><i class="ri-close-circle-line"></i></button></td>
                            </tr>`;
                            document.getElementById('medicines-container').insertAdjacentHTML('beforeend', html);
                        } else if (type === 'service') {
                            html = `<div class="flex gap-2 items-center" id="${id}">
                                <input type="datetime-local" value="${v('datetime')}" class="ser-date border p-2 rounded text-sm text-gray-500">
                                <input type="text" value="${v('name')}" class="ser-name flex-1 border p-2 rounded text-sm" placeholder="Service">
                                <input type="number" value="${v('cost')}" class="ser-cost w-24 border p-2 rounded text-sm" placeholder="Cost" oninput="calculateTotal()">
                                <input type="number" value="${v('qty')||1}" class="ser-qty w-16 border p-2 rounded text-sm" oninput="calculateTotal()">
                                <button type="button" onclick="removeRow('${id}')" class="text-red-500"><i class="ri-close-circle-line"></i></button>
                            </div>`;
                            document.getElementById('services-container').insertAdjacentHTML('beforeend', html);
                        }
                    }

                    function removeRow(id) { document.getElementById(id).remove(); calculateTotal(); }

                    function calculateTotal() {
                        let subtotal = 0;
                        document.querySelectorAll('#services-container > div').forEach(row => {
                            subtotal += (parseFloat(row.querySelector('.ser-cost').value)||0) * (parseFloat(row.querySelector('.ser-qty').value)||1);
                        });

                        let final = subtotal;
                        if(document.getElementById('gst_check').checked) final += subtotal * (parseFloat(document.getElementById('gst_val').value)/100);
                        if(document.getElementById('disc_check').checked) final -= subtotal * (parseFloat(document.getElementById('disc_val').value)/100);
                        
                        document.getElementById('display_total').innerText = final.toFixed(2);
                        document.getElementById('final_total_input').value = final.toFixed(2);
                    }

                    function prepareSubmission() {
                        const collect = (sel, fn) => Array.from(document.querySelectorAll(sel)).map(fn);
                        
                        document.getElementById('sym_json').value = JSON.stringify(collect('#symptoms-container > div', r => ({
                            name: r.querySelector('.sym-name').value, days: r.querySelector('.sym-days').value, type: r.querySelector('.sym-type').value
                        })));
                        
                        document.getElementById('dia_json').value = JSON.stringify(collect('#diagnosis-container > div', r => ({ name: r.querySelector('.dia-name').value })));
                        
                        document.getElementById('med_json').value = JSON.stringify(collect('#medicines-container tr', r => ({
                            name: r.querySelector('.med-name').value, quantity: r.querySelector('.med-qty').value, when: r.querySelector('.med-food').value, time: r.querySelector('.med-time').value, days: r.querySelector('.med-days').value
                        })));
                        
                        document.getElementById('ser_json').value = JSON.stringify(collect('#services-container > div', r => ({
                            datetime: r.querySelector('.ser-date').value, name: r.querySelector('.ser-name').value, cost: r.querySelector('.ser-cost').value, qty: r.querySelector('.ser-qty').value
                        })));
                    }

                    window.onload = function() {
                        // Load existing data or add empty rows
                        existingSymptoms.length ? existingSymptoms.forEach(d => addRow('symptom', d)) : addRow('symptom');
                        existingDiagnosis.length ? existingDiagnosis.forEach(d => addRow('diagnosis', d)) : addRow('diagnosis');
                        existingMedicines.length ? existingMedicines.forEach(d => addRow('medicine', d)) : addRow('medicine');
                        existingServices.length ? existingServices.forEach(d => addRow('service', d)) : addRow('service');
                        
                        calculateTotal(); // Recalculate totals based on loaded data
                    }
                </script>
            <?php endif; ?>

            <?php if (isset($_GET['view']) && $_GET['view'] === 'settings'): ?>
                <h1 class="text-2xl font-bold mb-6">Profile</h1>
                <form method="POST" class="bg-white p-6 rounded-xl border shadow-sm max-w-2xl">
                    <input type="hidden" name="action" value="update_profile">
                    <?php if($success): ?><div class="bg-green-100 text-green-800 p-2 rounded mb-4"><?= $success ?></div><?php endif; ?>
                    <div class="space-y-4">
                        <div><label class="block text-sm font-bold mb-1">Name</label><input type="text" name="name" value="<?= htmlspecialchars($currentUser['name']) ?>" class="w-full border p-2 rounded"></div>
                        <div><label class="block text-sm font-bold mb-1">Email</label><input type="email" name="email" value="<?= htmlspecialchars($currentUser['email']) ?>" class="w-full border p-2 rounded"></div>
                        <div><label class="block text-sm font-bold mb-1">Phone</label><input type="tel" name="phone" value="<?= htmlspecialchars($currentUser['phone']) ?>" class="w-full border p-2 rounded"></div>
                        <div><label class="block text-sm font-bold mb-1">Address</label><input type="text" name="address" value="<?= htmlspecialchars($currentUser['address']) ?>" class="w-full border p-2 rounded"></div>
                        <div><label class="block text-sm font-bold mb-1">Password</label><input type="password" name="password" placeholder="New Password (Optional)" class="w-full border p-2 rounded"></div>
                    </div>
                    <button class="mt-6 bg-black text-white px-6 py-2 rounded">Update</button>
                </form>
            <?php endif; ?>
        </main>
    </div>
<?php endif; ?>
</body>
</html>