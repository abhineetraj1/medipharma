<?php
require_once __DIR__ . '/helpers.php';
require_login();

$user = current_user();
if (!$user) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '') {
        $errors[] = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email.';
    } else {
        // check if email already used by someone else
        $all = load_accounts();
        foreach ($all as $acc) {
            if (strtolower($acc['email']) === strtolower($email) && $acc['id'] !== $user['id']) {
                $errors[] = 'Email is already taken by another account.';
                break;
            }
        }
        if (empty($errors)) {
            $newData = ['name' => $name, 'email' => $email];
            if ($password !== '') {
                $newData['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $updated = update_account($user['email'], $newData);
            if ($updated) {
                // if email changed, update session
                $_SESSION['user_email'] = $updated['email'];
                $user = $updated;
                $success = 'Profile updated.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard - <?php echo htmlspecialchars($user['name']); ?></title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#f7f8fa;color:#222}
        .wrap{max-width:900px;margin:30px auto;padding:20px}
        .card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
        input{width:100%;padding:10px;margin:6px 0 12px;border:1px solid #ddd;border-radius:4px}
        button{background:#1976d2;color:#fff;padding:8px 12px;border:none;border-radius:4px;cursor:pointer}
        .muted{color:#666}
        .actions{display:flex;gap:10px;align-items:center}
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?></h2>
        <p class="muted">Role: <strong><?php echo htmlspecialchars($user['role']); ?></strong> — Username: <strong><?php echo htmlspecialchars($user['username']); ?></strong></p>

        <?php if (!empty($errors)): ?>
            <div style="background:#ffebee;color:#b00020;padding:8px;border-radius:4px;margin-bottom:8px"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div style="background:#e8f5e9;color:#2e7d32;padding:8px;border-radius:4px;margin-bottom:8px"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <h3>Edit profile</h3>
        <form method="post">
            <input type="hidden" name="action" value="update">
            <label>Full name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            <label>New password (leave blank to keep current)</label>
            <input type="password" name="password">
            <div class="actions" style="margin-top:8px">
                <button type="submit">Save</button>
                <a href="logout.php" style="margin-left:auto;color:#1976d2">Sign out</a>
            </div>
        </form>

        <hr>
        <h3>Your module</h3>
        <?php
            // Show links to both module folders (doctor and pharma) so every user has integrated access
            $doctorUrl = 'doctor/' . $user['username'] . '/';
            $pharmaUrl = 'pharma/' . $user['username'] . '/';
        ?>
        <p>Access your modules:</p>
        <ul>
            <li><a target="_blank" href="<?php echo htmlspecialchars($doctorUrl); ?>">Doctor Dashboard — <?php echo htmlspecialchars($doctorUrl); ?></a></li>
            <li><a target="_blank" href="<?php echo htmlspecialchars($pharmaUrl); ?>">Pharmacy Dashboard — <?php echo htmlspecialchars($pharmaUrl); ?></a></li>
        </ul>

    </div>
    <p style="text-align:center;margin-top:10px;color:#666;font-size:13px">You can later add module-specific pages inside your per-user folder.</p>
</div>
</body>
</html>
