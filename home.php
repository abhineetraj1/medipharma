<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare+Pharma - Integrated Healthcare Solution</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        :root {
            --primary: #1976d2;
            --primary-dark: #1565c0;
            --secondary: #f5f9ff;
            --text: #333;
            --text-light: #666;
            --border: #e0e0e0;
            --success: #4caf50;
            --danger: #f44336;
            --warning: #ff9800;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            background: #f5f7fa;
            color: var(--text);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: var(--primary);
            color: white;
            padding: 20px 0;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 500;
        }
        
        .logo i {
            font-size: 32px;
        }
        
        .app-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .app-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }
        
        .app-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        
        .app-card.medicare {
            border-top: 5px solid var(--primary);
        }
        
        .app-card.pharma {
            border-top: 5px solid var(--success);
        }
        
        .app-icon {
            background: var(--secondary);
            padding: 30px;
            text-align: center;
            font-size: 50px;
            color: var(--primary);
        }
        
        .pharma .app-icon {
            color: var(--success);
        }
        
        .app-content {
            padding: 20px;
        }
        
        .app-title {
            font-size: 22px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .app-description {
            color: var(--text-light);
            margin-bottom: 20px;
            min-height: 60px;
        }
        
        .btn {
            display: inline-block;
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        
        .btn:hover {
            background: var(--primary-dark);
        }
        
        .pharma .btn {
            background: var(--success);
        }
        
        .pharma .btn:hover {
            background: #3d8b40;
        }
        
        .welcome-section {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .welcome-section h1 {
            font-size: 36px;
            margin-bottom: 15px;
            color: var(--primary);
        }
        
        .welcome-section p {
            font-size: 18px;
            color: var(--text-light);
            max-width: 700px;
            margin: 0 auto;
        }
        
        footer {
            text-align: center;
            margin-top: 80px;
            padding: 20px;
            color: var(--text-light);
            font-size: 14px;
            border-top: 1px solid var(--border);
        }
        
        @media (max-width: 768px) {
            .app-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-section h1 {
                font-size: 28px;
            }
            
            .welcome-section p {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">
                <i class="material-icons">medical_services</i>
                <span>MediCare+Pharma</span>
            </div>
        </div>
    </header>
    
    <div class="container">
        <div class="welcome-section">
            <h1>Welcome to Integrated Healthcare Solution</h1>
            <p>Seamlessly manage both medical consultations and pharmacy operations in one platform. Choose a module to get started.</p>
        </div>
        
        <div class="app-grid">
            <a href="doctor/doctor.php" class="app-card medicare">
                <div class="app-icon">
                    <i class="material-icons">medical_services</i>
                </div>
                <div class="app-content">
                    <h3 class="app-title">MediCare</h3>
                    <p class="app-description">Manage patient consultations, medical records, and prescriptions with our comprehensive healthcare management system.</p>
                    <div class="btn">Open MediCare</div>
                </div>
            </a>
            
            <a href="pharma/medicine.php" class="app-card pharma">
                <div class="app-icon">
                    <i class="material-icons">local_pharmacy</i>
                </div>
                <div class="app-content">
                    <h3 class="app-title">Pharma+</h3>
                    <p class="app-description">Efficiently manage your pharmacy inventory, sales, and prescriptions with our pharmacy management system.</p>
                    <div class="btn">Open Pharma+</div>
                </div>
            </a>
        </div>
    </div>
    
    <footer>
        <p>&copy; <?php echo date('Y'); ?> MediCare+Pharma. All rights reserved.</p>
    </footer>
</body>
</html>