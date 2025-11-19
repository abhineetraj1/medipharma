<?php
require_once __DIR__ . '/helpers.php';

// If already logged in, go to dashboard
if (!empty($_SESSION['user_email'])) {
        header('Location: dashboard.php');
        exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'signup') {
                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'doctor';

                if ($name === '' || $email === '' || $password === '') {
                        $errors[] = 'Please fill all required fields.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = 'Invalid email address.';
                } else {
                        $created = create_account($name, $email, $password, $role);
                        if ($created === null) {
                                $errors[] = 'An account with that email already exists.';
                        } else {
                                // login
                                $_SESSION['user_email'] = $email;
                                header('Location: dashboard.php');
                                exit;
                        }
                }

        } elseif ($action === 'signin') {
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                if ($email === '' || $password === '') {
                        $errors[] = 'Please provide email and password.';
                } else {
                        $acc = find_account_by_email($email);
                        if (!$acc || !password_verify($password, $acc['password'])) {
                                $errors[] = 'Invalid credentials.';
                        } else {
                                $_SESSION['user_email'] = $acc['email'];
                                header('Location: dashboard.php');
                                exit;
                        }
                }
        }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>MediPharma — Integrated Healthcare Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f8fafc;
            --primary: #0f62fe;
            --primary-hover: #0d55e0;
            --accent: #00a56a;
            --card: #ffffff;
            --text-dark: #0f172a;
            --text-light: #64748b;
            --border-color: #e2e8f0;
            --input-bg: #f8fafc;
            --error-bg: #fff1f1;
            --error-text: #b91c1c;
        }
        
        /* --- Base & Typography --- */
        * { box-sizing: border-box; }
        
        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            margin: 0;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        h1, h2, h3 { font-weight: 700; margin: 0; }
        p { margin: 0 0 16px; }

        /* --- Header & Navigation --- */
        header {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(8px);
            padding: 16px 32px;
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .nav {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .brand {
            display: flex;
            gap: 12px;
            align-items: center;
            text-decoration: none;
        }
        
        .brand svg { border-radius: 6px; }
        
        .brand h1 {
            font-size: 20px;
            color: var(--text-dark);
            font-weight: 600;
        }
        
        .links {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        
        .links a {
            text-decoration: none;
            font-weight: 500;
            color: var(--text-light);
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        
        .links a:hover {
            color: var(--text-dark);
            background-color: #f1f5f9;
        }
        
        .links a.button-primary {
            background: var(--primary);
            color: #fff;
        }
        .links a.button-primary:hover {
            background: var(--primary-hover);
            color: #fff;
        }

        /* --- Main Layout & Hero --- */
        .hero {
            max-width: 1200px;
            margin: 48px auto;
            display: grid;
            grid-template-columns: 1fr 440px;
            gap: 48px;
            padding: 0 32px;
        }
        
        .panel {
            background: var(--card);
            padding: 32px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03), 0 2px 4px -2px rgba(0, 0, 0, 0.03);
            border: 1px solid var(--border-color);
        }

        /* --- Left Panel (Features) --- */
        .lead {
            font-size: 30px;
            margin: 0 0 12px;
            font-weight: 700;
            line-height: 1.3;
        }
        
        .sub {
            color: var(--text-light);
            margin-bottom: 24px;
            font-size: 16px;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-top: 24px;
        }
        
        .feature {
            background: #f8fbff;
            border: 1px solid #eaf2ff;
            padding: 12px;
            border-radius: 8px;
            font-weight: 500;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .feature svg {
            flex-shrink: 0;
            color: var(--primary);
        }
        
        /* --- Right Panel (Auth) --- */
        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 24px;
        }
        
        .auth-tab-link {
            text-decoration: none;
            color: var(--text-light);
            font-weight: 600;
            padding: 12px;
            text-align: center;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px; /* Overlaps parent border */
            transition: color 0.2s ease;
        }
        
        .auth-tab-link:hover {
            color: var(--text-dark);
        }
        
        .auth-tab-link.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        /* --- Forms --- */
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .auth-form > div {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        
        label {
            font-size: 14px;
            font-weight: 500;
            color: #334155;
        }
        
        input, select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--input-bg);
            font-size: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(15, 98, 254, 0.1);
        }
        
        button {
            background: var(--primary);
            color: #fff;
            padding: 12px;
            border-radius: 8px;
            border: 0;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: background-color 0.2s ease;
        }
        
        button:hover {
            background: var(--primary-hover);
        }
        
        .muted {
            font-size: 13px;
            color: var(--text-light);
            margin: 0;
        }
        
        .muted a {
            color: var(--primary);
            font-weight: 500;
            text-decoration: none;
        }
        .muted a:hover {
            text-decoration: underline;
        }

        /* --- Alerts --- */
        .errors {
            background: var(--error-bg);
            color: var(--error-text);
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 16px;
        }

        /* --- Footer --- */
        footer {
            max-width: 1200px;
            margin: 48px auto;
            text-align: center;
            color: #94a3b8;
            font-size: 14px;
            padding: 0 32px;
        }

        /* --- Responsive Design --- */
        @media (max-width: 900px) {
            .hero {
                grid-template-columns: 1fr;
                gap: 32px;
                margin-top: 24px;
            }
            header, .hero, footer {
                padding-left: 16px;
                padding-right: 16px;
            }
            .lead {
                font-size: 24px;
            }
            .features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="nav">
            <a href="index.php" class="brand">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="24" height="24" rx="6" fill="var(--primary)"/>
                    <path d="M7 12h10M12 7v10" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <h1>MediPharma</h1>
            </a>
            <div class="links">
                <a href="#signin">Sign In</a>
                <a href="#signup" class="button-primary">Create Account</a>
            </div>
        </div>
    </header>

    <main class="hero">
        <div>
            <div class="panel">
                <h2 class="lead">An Integrated Workspace for Clinics and Pharmacies</h2>
                <p class="sub">Run consultations, prescriptions, inventory, and billing from a unified portal, designed for small clinics and pharmacies.</p>
                <div class="features">
                    <div class="feature">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                        Patient consultations & records
                    </div>
                    <div class="feature">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                        Prescription authoring
                    </div>
                    <div class="feature">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                        Inventory & stock control
                    </div>
                    <div class="feature">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                        Invoices & shareable receipts
                    </div>
                </div>
                <p style="margin-top:24px; margin-bottom: 0;" class="muted">New users get access to both Doctor and Pharmacy dashboards.</p>
            </div>
            <div style="margin-top:18px;text-align:center;color:#94a3b8; font-size: 14px;">Trusted by local clinics • Lightweight • Open files</div>
        </div>

        <aside>
            <div class="panel">
                
                <div class="auth-tabs">
                    <a href="#signin" class="auth-tab-link" data-tab="signin">Sign In</a>
                    <a href="#signup" class="auth-tab-link" data-tab="signup">Create Account</a>
                </div>

                <?php if (!empty($errors)): ?>
                        <div class="errors"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div>
                <?php endif; ?>

                <div id="signin-div">
                    <form method="post" id="signin-form" class="auth-form">
                        <input type="hidden" name="action" value="signin">
                        <div>
                            <label for="signin-email">Email</label>
                            <input type="email" name="email" id="signin-email" required>
                        </div>
                        <div>
                            <label for="signin-password">Password</label>
                            <input type="password" name="password" id="signin-password" required>
                        </div>
                        <button type="submit">Sign In</button>
                    </form>
                </div>

                <div id="signup-div">
                    <form method="post" id="signup-form" class="auth-form">
                        <input type="hidden" name="action" value="signup">
                        <div>
                            <label for="signup-name">Full name</label>
                            <input type="text" name="name" id="signup-name" required>
                        </div>
                        <div>
                            <label for="signup-email">Email</label>
                            <input type="email" name="email" id="signup-email" required>
                        </div>
                        <div>
                            <label for="signup-password">Password</label>
                            <input type="password" name="password" id="signup-password" required>
                        </div>
                        <div>
                            <label for="signup-role">Role (optional)</label>
                            <select name="role" id="signup-role">
                                <option value="doctor">Doctor (default)</option>
                                <option value="pharma">Pharmacy</option>
                            </select>
                        </div>
                        <button type="submit">Create account</button>
                        <p class="muted" style="margin-top:8px; text-align: center;">When you sign up you'll get access to both dashboards.</p>
                    </form>
                </div>

            </div>
        </aside>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> MediPharma — Built for small clinics and pharmacies
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabs = document.querySelectorAll('.auth-tab-link');
            const signinDiv = document.getElementById('signin-div');
            const signupDiv = document.getElementById('signup-div');
            const errorBox = document.querySelector('.errors');

            function showTab(targetTab) {
                // Determine which form to show
                if (targetTab === 'signup') {
                    signinDiv.style.display = 'none';
                    signupDiv.style.display = 'block';
                    document.querySelector('.auth-tab-link[data-tab="signup"]').classList.add('active');
                    document.querySelector('.auth-tab-link[data-tab="signin"]').classList.remove('active');
                } else { // Default to 'signin'
                    signinDiv.style.display = 'block';
                    signupDiv.style.display = 'none';
                    document.querySelector('.auth-tab-link[data-tab="signin"]').classList.add('active');
                    document.querySelector('.auth-tab-link[data-tab="signup"]').classList.remove('active');
                }
            }

            // Handle tab clicks
            tabs.forEach(tab => {
                tab.addEventListener('click', (e) => {
                    e.preventDefault();
                    const targetTab = e.target.getAttribute('data-tab');
                    showTab(targetTab);
                    window.location.hash = targetTab; // Update hash for navigation
                });
            });

            // Check for errors on load (PHP validation)
            let initialTab = 'signin';
            <?php if (!empty($errors) && $_POST['action'] === 'signup'): ?>
                initialTab = 'signup';
            <?php endif; ?>
            
            // Check hash in URL on load
            if (window.location.hash === '#signup') {
                initialTab = 'signup';
            }

            // Show the correct initial tab
            showTab(initialTab);
        });
    </script>
</body>
</html>