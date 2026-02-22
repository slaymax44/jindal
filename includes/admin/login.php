<?php
require_once '../includes/db.php';
SessionManager::start();

// Redirect if already logged in
if (SessionManager::isLoggedIn()) {
    if (SessionManager::isAdmin()) {
        header('Location: index.php');
    } else {
        header('Location: ../index.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = Security::cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'कृपया सभी फील्ड भरें';
    } else {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $query = "SELECT id, name, shop_name, email, password, role FROM users WHERE email = :email LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($user = $stmt->fetch()) {
                if (Security::verifyPassword($password, $user['password'])) {
                    // Check if user is admin
                    if ($user['role'] === 'admin') {
                        // Set session
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['name'] = $user['name'];
                        $_SESSION['shop_name'] = $user['shop_name'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['role'] = $user['role'];
                        
                        header('Location: index.php');
                        exit();
                    } else {
                        $error = 'एडमिन पहुंच केवल एडमिन कर सकते हैं';
                    }
                } else {
                    $error = 'गलत ईमेल या पासवर्ड';
                }
            } else {
                $error = 'गलत ईमेल या पासवर्ड';
            }
        } catch(PDOException $e) {
            $error = 'लॉगिन त्रुटि। कृपया बाद में प्रयास करें।';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>एडमिन लॉगिन - Jindal Trader</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #6c757d;
            --success-color: #198754;
            --danger-color: #dc3545;
            --dark-color: #212529;
            --light-color: #f8f9fa;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
        }

        .login-header {
            background: linear-gradient(135deg, var(--dark-color) 0%, #343a40 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h2 {
            margin: 0;
            font-weight: bold;
        }

        .login-header .shield-icon {
            font-size: 3rem;
            margin-bottom: 10px;
        }

        .login-body {
            padding: 40px 30px;
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }

        .btn-login {
            background: linear-gradient(135deg, var(--dark-color) 0%, #343a40 100%);
            border: none;
            border-radius: 25px;
            padding: 12px;
            font-weight: bold;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(33, 37, 41, 0.3);
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .input-group-text {
            background-color: var(--light-color);
            border: 2px solid #e9ecef;
            border-right: none;
        }

        .form-control.with-icon {
            border-left: none;
        }

        .back-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .admin-badge {
            background-color: var(--danger-color);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <i class="bi bi-shield-check shield-icon"></i>
            <h2>एडमिन लॉगिन</h2>
            <p class="mb-0">Jindal Trader एडमिन पैनल</p>
            <span class="admin-badge">
                <i class="bi bi-lock"></i> सुरक्षित क्षेत्र
            </span>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">ईमेल पता</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input type="email" class="form-control with-icon" id="email" name="email" 
                               value="<?php echo Security::cleanInput($_POST['email'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label">पासवर्ड</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" class="form-control with-icon" id="password" name="password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-login">
                    <i class="bi bi-shield-check"></i> एडमिन लॉगिन
                </button>
            </form>
            
            <div class="text-center mt-4">
                <p class="mb-2">यूजर लॉगिन के लिए?</p>
                <a href="../login.php" class="back-link">
                    <i class="bi bi-person"></i> यूजर लॉगिन
                </a>
            </div>
            
            <div class="text-center mt-3">
                <a href="../index.php" class="back-link">
                    <i class="bi bi-house-door"></i> होम पेज पर वापस
                </a>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
