<?php
session_start();
require_once "../config/db.php";

// Check if student is logged in
if(!isset($_SESSION["student_loggedin"]) || $_SESSION["student_loggedin"] !== true){
    header("location: login.php");
    exit;
}

$success = $error = "";

// Handle order cancellation
if(isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    
    mysqli_begin_transaction($conn);
    
    try {
        // Update order status
        $update_order = "UPDATE orders SET status = 'Cancelled' WHERE order_id = ? AND student_id = ? AND status = 'Pending'";
        $stmt = mysqli_prepare($conn, $update_order);
        mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION["student_id"]);
        mysqli_stmt_execute($stmt);
        
        if(mysqli_stmt_affected_rows($stmt) > 0) {
            // Restore stock
            $update_stock = "UPDATE products SET quantity = quantity + ? WHERE product_id = ?";
            $stmt = mysqli_prepare($conn, $update_stock);
            mysqli_stmt_bind_param($stmt, "ii", $quantity, $product_id);
            mysqli_stmt_execute($stmt);
            
            mysqli_commit($conn);
            $success = "Order cancelled successfully.";
        } else {
            throw new Exception("Order cannot be cancelled.");
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = $e->getMessage();
    }
}

// Handle print order cancellation
if(isset($_POST['cancel_print'])) {
    $print_id = $_POST['print_id'];
    
    $update_sql = "UPDATE printing_orders SET status = 'Cancelled' 
                   WHERE print_id = ? AND student_id = ? AND status = 'Pending'";
    
    if($stmt = mysqli_prepare($conn, $update_sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $print_id, $_SESSION["student_id"]);
        if(mysqli_stmt_execute($stmt)) {
            if(mysqli_stmt_affected_rows($stmt) > 0) {
                $success = "Print order cancelled successfully.";
            } else {
                $error = "Print order cannot be cancelled.";
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// Get all orders
$orders_sql = "SELECT o.*, p.name as product_name 
               FROM orders o 
               JOIN products p ON o.product_id = p.product_id 
               WHERE o.student_id = ? 
               ORDER BY o.date DESC";

// Get all print orders
$print_orders_sql = "SELECT * FROM printing_orders 
                     WHERE student_id = ? 
                     ORDER BY date DESC";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Orders - Campus Store</title>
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
                        <a class="nav-link active" href="view_orders.php">View Orders</a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php 
        if(!empty($success)){
            echo '<div class="alert alert-success">' . $success . '</div>';
        }
        if(!empty($error)){
            echo '<div class="alert alert-danger">' . $error . '</div>';
        }
        ?>

        <div class="row">
            <div class="col-md-12">
                <h3>Product Orders</h3>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Total Price</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if($stmt = mysqli_prepare($conn, $orders_sql)) {
                                mysqli_stmt_bind_param($stmt, "i", $_SESSION["student_id"]);
                                if(mysqli_stmt_execute($stmt)) {
                                    $result = mysqli_stmt_get_result($stmt);
                                    if(mysqli_num_rows($result) > 0) {
                                        while($row = mysqli_fetch_array($result)) {
                                            echo "<tr>";
                                            echo "<td>" . htmlspecialchars($row['order_id']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
                                            echo "<td>$" . htmlspecialchars($row['total_price']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['payment_status']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                                            echo "<td>";
                                            if($row['status'] == 'Pending') {
                                                echo "<form method='post' style='display:inline;'>";
                                                echo "<input type='hidden' name='order_id' value='" . $row['order_id'] . "'>";
                                                echo "<input type='hidden' name='product_id' value='" . $row['product_id'] . "'>";
                                                echo "<input type='hidden' name='quantity' value='" . $row['quantity'] . "'>";
                                                echo "<button type='submit' name='cancel_order' class='btn btn-danger btn-sm'>Cancel</button>";
                                                echo "</form>";
                                            }
                                            echo "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='8' class='text-center'>No orders found.</td></tr>";
                                    }
                                }
                                mysqli_stmt_close($stmt);
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <h3>Print Orders</h3>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Print ID</th>
                                <th>File</th>
                                <th>Pages</th>
                                <th>Total Cost</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if($stmt = mysqli_prepare($conn, $print_orders_sql)) {
                                mysqli_stmt_bind_param($stmt, "i", $_SESSION["student_id"]);
                                if(mysqli_stmt_execute($stmt)) {
                                    $result = mysqli_stmt_get_result($stmt);
                                    if(mysqli_num_rows($result) > 0) {
                                        while($row = mysqli_fetch_array($result)) {
                                            echo "<tr>";
                                            echo "<td>" . htmlspecialchars($row['print_id']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['file_path']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['pages']) . "</td>";
                                            echo "<td>$" . htmlspecialchars($row['total_cost']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['payment_status']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                                            echo "<td>";
                                            if($row['status'] == 'Pending') {
                                                echo "<form method='post' style='display:inline;'>";
                                                echo "<input type='hidden' name='print_id' value='" . $row['print_id'] . "'>";
                                                echo "<button type='submit' name='cancel_print' class='btn btn-danger btn-sm'>Cancel</button>";
                                                echo "</form>";
                                            }
                                            echo "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='8' class='text-center'>No print orders found.</td></tr>";
                                    }
                                }
                                mysqli_stmt_close($stmt);
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>