<?php
require_once '../includes/db.php';
SessionManager::start();

// Strict admin role check
if (!SessionManager::isLoggedIn() || !SessionManager::isAdmin()) {
    header("Location: ../index.php");
    exit();
}

// Get dashboard statistics
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Total users
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $stmt->execute();
    $total_users = $stmt->fetch()['total'];
    
    // Total products
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM products");
    $stmt->execute();
    $total_products = $stmt->fetch()['total'];
    
    // Total orders
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders");
    $stmt->execute();
    $total_orders = $stmt->fetch()['total'];
    
    // Total revenue
    $stmt = $conn->prepare("SELECT SUM(total_amount) as total FROM orders WHERE status = 'delivered'");
    $stmt->execute();
    $total_revenue = $stmt->fetch()['total'] ?? 0;
    
    // Recent orders
    $stmt = $conn->prepare("SELECT o.*, u.name as user_name, u.shop_name 
                          FROM orders o 
                          LEFT JOIN users u ON o.user_id = u.id 
                          ORDER BY o.created_at DESC 
                          LIMIT 5");
    $stmt->execute();
    $recent_orders = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>एडमिन डैशबोर्ड - Jindal Trader</title>
    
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
            --warning-color: #ffc107;
            --info-color: #0dcaf0;
            --dark-color: #212529;
            --light-color: #f8f9fa;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-color);
        }

        .sidebar {
            background: linear-gradient(135deg, var(--dark-color) 0%, #343a40 100%);
            min-height: 100vh;
            color: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-brand {
            padding: 20px;
            font-size: 1.5rem;
            font-weight: bold;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            padding: 15px 20px;
            transition: all 0.3s ease;
            border-radius: 0;
        }

        .nav-link:hover, .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white !important;
        }

        .nav-link i {
            margin-right: 10px;
        }

        .main-content {
            padding: 30px;
        }

        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .stat-icon.users { background-color: rgba(13, 110, 253, 0.1); color: var(--primary-color); }
        .stat-icon.products { background-color: rgba(25, 135, 84, 0.1); color: var(--success-color); }
        .stat-icon.orders { background-color: rgba(255, 193, 7, 0.1); color: var(--warning-color); }
        .stat-icon.revenue { background-color: rgba(220, 53, 69, 0.1); color: var(--danger-color); }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--dark-color);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--secondary-color);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .page-title {
            font-size: 2rem;
            font-weight: bold;
            color: var(--dark-color);
            margin-bottom: 30px;
        }

        .table {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .table thead {
            background: linear-gradient(135deg, var(--primary-color) 0%, #0b5ed7 100%);
            color: white;
        }

        .badge-status {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .badge-pending { background-color: var(--warning-color); color: var(--dark-color); }
        .badge-processing { background-color: var(--info-color); color: white; }
        .badge-shipped { background-color: var(--primary-color); color: white; }
        .badge-delivered { background-color: var(--success-color); color: white; }
        .badge-cancelled { background-color: var(--danger-color); color: white; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="sidebar-brand">
                    <i class="bi bi-shield-check"></i> एडमिन पैनल
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="bi bi-speedometer2"></i> डैशबोर्ड
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-products.php">
                            <i class="bi bi-box"></i> उत्पाद प्रबंधन
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-categories.php">
                            <i class="bi bi-grid"></i> श्रेणी प्रबंधन
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-users.php">
                            <i class="bi bi-people"></i> यूजर प्रबंधन
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-orders.php">
                            <i class="bi bi-receipt"></i> ऑर्डर प्रबंधन
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">
                            <i class="bi bi-gear"></i> सेटिंग्स
                        </a>
                    </li>
                    <li class="nav-item mt-4">
                        <a class="nav-link" href="../index.php">
                            <i class="bi bi-house-door"></i> वेबसाइट पर जाएं
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right"></i> लॉगआउट
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <h1 class="page-title">
                    <i class="bi bi-speedometer2"></i> एडमिन डैशबोर्ड
                </h1>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-icon users">
                                    <i class="bi bi-people"></i>
                                </div>
                                <div class="stat-number"><?php echo number_format($total_users); ?></div>
                                <div class="stat-label">कुल यूजर</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-icon products">
                                    <i class="bi bi-box"></i>
                                </div>
                                <div class="stat-number"><?php echo number_format($total_products); ?></div>
                                <div class="stat-label">कुल उत्पाद</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-icon orders">
                                    <i class="bi bi-receipt"></i>
                                </div>
                                <div class="stat-number"><?php echo number_format($total_orders); ?></div>
                                <div class="stat-label">कुल ऑर्डर</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-icon revenue">
                                    <i class="bi bi-currency-rupee"></i>
                                </div>
                                <div class="stat-number">₹<?php echo number_format($total_revenue, 2); ?></div>
                                <div class="stat-label">कुल आमदनी</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history"></i> हाल के ऑर्डर
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ऑर्डर ID</th>
                                        <th>यूजर</th>
                                        <th>दुकान</th>
                                        <th>राशि</th>
                                        <th>स्थिति</th>
                                        <th>तिथि</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_orders)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">कोई ऑर्डर नहीं मिली</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['id']; ?></td>
                                                <td><?php echo Security::cleanInput($order['user_name']); ?></td>
                                                <td><?php echo Security::cleanInput($order['shop_name']); ?></td>
                                                <td>₹<?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge badge-status badge-<?php echo $order['status']; ?>">
                                                        <?php 
                                                        $status_labels = [
                                                            'pending' => 'लंबित',
                                                            'processing' => 'प्रक्रिया में',
                                                            'shipped' => 'भेज दिया गया',
                                                            'delivered' => 'डिलीवर हुआ',
                                                            'cancelled' => 'रद्द किया गया'
                                                        ];
                                                        echo $status_labels[$order['status']] ?? $order['status'];
                                                        ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="manage-orders.php" class="btn btn-primary">
                                <i class="bi bi-eye"></i> सभी ऑर्डर देखें
                            </a>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
