<?php
session_start();
require_once "../config/db.php";

// Check if student is logged in
if(!isset($_SESSION["student_loggedin"]) || $_SESSION["student_loggedin"] !== true){
    header("location: login.php");
    exit;
}

$success = $error = "";

// Handle order submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    
    // Validate product and stock
    $check_sql = "SELECT price, quantity as stock FROM products WHERE product_id = ?";
    if ($stmt = mysqli_prepare($conn, $check_sql)) {
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                if ($row['stock'] >= $quantity) {
                    $total_price = $row['price'] * $quantity;
                    
                    // Start transaction
                    mysqli_begin_transaction($conn);
                    
                    try {
                        // Create order
                        $order_sql = "INSERT INTO orders (student_id, product_id, quantity, total_price) VALUES (?, ?, ?, ?)";
                        $stmt = mysqli_prepare($conn, $order_sql);
                        mysqli_stmt_bind_param($stmt, "iiid", $_SESSION["student_id"], $product_id, $quantity, $total_price);
                        mysqli_stmt_execute($stmt);
                        
                        // Update stock
                        $update_sql = "UPDATE products SET quantity = quantity - ? WHERE product_id = ?";
                        $stmt = mysqli_prepare($conn, $update_sql);
                        mysqli_stmt_bind_param($stmt, "ii", $quantity, $product_id);
                        mysqli_stmt_execute($stmt);
                        
                        mysqli_commit($conn);
                        $success = "Order placed successfully!";
                    } catch (Exception $e) {
                        mysqli_rollback($conn);
                        $error = "Error placing order. Please try again.";
                    }
                } else {
                    $error = "Insufficient stock available.";
                }
            } else {
                $error = "Product not found.";
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// Get available products
$products_sql = "SELECT * FROM products WHERE quantity > 0 ORDER BY name";
$products = mysqli_query($conn, $products_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Products - Campus Store</title>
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
                        <a class="nav-link active" href="order_product.php">Order Products</a>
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

        <h2 class="mb-4">Available Products</h2>
        
        <div class="product-grid">
            <?php
            if (mysqli_num_rows($products) > 0) {
                while($product = mysqli_fetch_assoc($products)) {
                    ?>
                    <div class="product-card">
                        <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="text-primary">$<?php echo htmlspecialchars($product['price']); ?></p>
                        <p class="text-muted">Stock: <?php echo htmlspecialchars($product['quantity']); ?></p>
                        
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                            <div class="form-group mb-2">
                                <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?php echo $product['quantity']; ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Order Now</button>
                        </form>
                    </div>
                    <?php
                }
            } else {
                echo '<div class="alert alert-info">No products available at the moment.</div>';
            }
            ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>