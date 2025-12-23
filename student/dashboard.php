<?php
session_start();
require_once "../config/db.php";

// Check if student is logged in
if(!isset($_SESSION["student_loggedin"]) || $_SESSION["student_loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Get student's orders
$orders_sql = "SELECT o.*, p.name as product_name FROM orders o 
               JOIN products p ON o.product_id = p.product_id 
               WHERE o.student_id = ? 
               ORDER BY o.date DESC";
$print_orders_sql = "SELECT * FROM printing_orders WHERE student_id = ? ORDER BY date DESC";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Campus Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Student Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="order_product.php">Order Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="printing_service.php">Printing Service</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="view_orders.php">View Orders</a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">Welcome, <?php echo htmlspecialchars($_SESSION["student_name"]); ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Recent Orders</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        if ($stmt = mysqli_prepare($conn, $orders_sql)) {
                            mysqli_stmt_bind_param($stmt, "i", $_SESSION["student_id"]);
                            if (mysqli_stmt_execute($stmt)) {
                                $result = mysqli_stmt_get_result($stmt);
                                if(mysqli_num_rows($result) > 0) {
                                    while($row = mysqli_fetch_array($result)) {
                                        echo '<div class="mb-3 p-2 border rounded">';
                                        echo '<p class="mb-1"><strong>Product:</strong> ' . htmlspecialchars($row['product_name']) . '</p>';
                                        echo '<p class="mb-1"><strong>Amount:</strong> $' . htmlspecialchars($row['total_price']) . '</p>';
                                        echo '<p class="mb-1"><strong>Status:</strong> ' . htmlspecialchars($row['status']) . '</p>';
                                        echo '<p class="mb-0"><strong>Payment:</strong> ' . htmlspecialchars($row['payment_status']) . '</p>';
                                        echo '</div>';
                                    }
                                } else {
                                    echo "<p>No orders found.</p>";
                                }
                            }
                            mysqli_stmt_close($stmt);
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Recent Print Orders</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        if ($stmt = mysqli_prepare($conn, $print_orders_sql)) {
                            mysqli_stmt_bind_param($stmt, "i", $_SESSION["student_id"]);
                            if (mysqli_stmt_execute($stmt)) {
                                $result = mysqli_stmt_get_result($stmt);
                                if(mysqli_num_rows($result) > 0) {
                                    while($row = mysqli_fetch_array($result)) {
                                        echo '<div class="mb-3 p-2 border rounded">';
                                        echo '<p class="mb-1"><strong>Pages:</strong> ' . htmlspecialchars($row['pages']) . '</p>';
                                        echo '<p class="mb-1"><strong>Cost:</strong> $' . htmlspecialchars($row['total_cost']) . '</p>';
                                        echo '<p class="mb-1"><strong>Status:</strong> ' . htmlspecialchars($row['status']) . '</p>';
                                        echo '<p class="mb-0"><strong>Payment:</strong> ' . htmlspecialchars($row['payment_status']) . '</p>';
                                        echo '</div>';
                                    }
                                } else {
                                    echo "<p>No print orders found.</p>";
                                }
                            }
                            mysqli_stmt_close($stmt);
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <a href="order_product.php" class="btn btn-primary">Place New Order</a>
                            <a href="printing_service.php" class="btn btn-primary">Request Printing Service</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>