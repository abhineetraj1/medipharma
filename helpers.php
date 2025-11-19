<?php
// helpers.php - small helpers for accounts storage and user folder creation
session_start();

function accounts_path() {
    return __DIR__ . DIRECTORY_SEPARATOR . 'accounts.json';
}

function load_accounts() {
    $path = accounts_path();
    if (!file_exists($path)) return [];
    $json = file_get_contents($path);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function save_accounts($accounts) {
    $path = accounts_path();
    $json = json_encode($accounts, JSON_PRETTY_PRINT);
    // atomic write
    $tmp = $path . '.tmp';
    file_put_contents($tmp, $json, LOCK_EX);
    rename($tmp, $path);
}

function find_account_by_email($email) {
    $accounts = load_accounts();
    foreach ($accounts as $acc) {
        if (isset($acc['email']) && strtolower($acc['email']) === strtolower($email)) return $acc;
    }
    return null;
}

function update_account($email, $newData) {
    $accounts = load_accounts();
    foreach ($accounts as $i => $acc) {
        if (isset($acc['email']) && strtolower($acc['email']) === strtolower($email)) {
            $accounts[$i] = array_merge($acc, $newData);
            save_accounts($accounts);
            return $accounts[$i];
        }
    }
    return null;
}

function create_account($name, $email, $password, $role) {
    $accounts = load_accounts();
    // check uniqueness
    foreach ($accounts as $acc) {
        if (isset($acc['email']) && strtolower($acc['email']) === strtolower($email)) return null;
    }

    $username = generate_username($name, $email, $accounts);
    $id = uniqid();
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $account = [
        'id' => $id,
        'name' => $name,
        'email' => $email,
        'username' => $username,
        'password' => $hashed,
        'role' => $role,
        'created_at' => date('c')
    ];

    $accounts[] = $account;
    save_accounts($accounts);


    // create per-user dirs for both doctor and pharma to provide integrated access
    // (even if user selected one role, give access to both modules)
    create_user_dirs('doctor', $username);
    create_user_dirs('pharma', $username);

    return $account;
}

function generate_username($name, $email, $accounts) {
    // try use local part of email, else sanitized name
    $parts = explode('@', $email);
    $base = preg_replace('/[^a-z0-9._-]/', '', strtolower($parts[0] ?? 'user')) ?: 'user';
    $candidate = $base;
    $i = 1;
    $exists = function($candidate) use ($accounts) {
        foreach ($accounts as $acc) {
            if (isset($acc['username']) && $acc['username'] === $candidate) return true;
        }
        return false;
    };
    while ($exists($candidate)) {
        $candidate = $base . $i;
        $i++;
    }
    return $candidate;
}

function create_user_dirs($role, $username) {
    $role = strtolower($role);
    $allowed = ['doctor', 'pharma'];
    if (!in_array($role, $allowed)) return false;

    $baseDir = __DIR__ . DIRECTORY_SEPARATOR . $role;
    if (!is_dir($baseDir)) return false;

    $userDir = $baseDir . DIRECTORY_SEPARATOR . $username;
    if (!is_dir($userDir)) {
        mkdir($userDir, 0755, true);
    }

    // create a simple index.php that includes the module starter file
    $indexFile = $userDir . DIRECTORY_SEPARATOR . 'index.php';
    if (!file_exists($indexFile)) {
        $moduleFile = $baseDir . DIRECTORY_SEPARATOR . ($role === 'doctor' ? 'doctor.php' : 'medicine.php');
        $rel = '..' . DIRECTORY_SEPARATOR . ($role === 'doctor' ? 'doctor.php' : 'medicine.php');
        $content = "<?php\n// Per-user module entry - includes shared module\nrequire_once __DIR__ . DIRECTORY_SEPARATOR . '" . $rel . "';\n";
        file_put_contents($indexFile, $content, LOCK_EX);
    }

    return true;
}

function require_login() {
    if (empty($_SESSION['user_email'])) {
        header('Location: index.php');
        exit;
    }
}

function current_user() {
    if (empty($_SESSION['user_email'])) return null;
    return find_account_by_email($_SESSION['user_email']);
}

?>
