<?php
session_start();
require_once "../config/db.php";

// Check if student is logged in
if(!isset($_SESSION["student_loggedin"]) || $_SESSION["student_loggedin"] !== true){
    header("location: login.php");
    exit;
}

$success = $error = "";
$cost_per_page = 0.10; // $0.10 per page

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pages = $_POST['pages'];
    $total_cost = $pages * $cost_per_page;
    
    // File upload handling
    if(isset($_FILES["file"]) && $_FILES["file"]["error"] == 0) {
        $allowed = array("pdf" => "application/pdf", "doc" => "application/msword", "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document");
        $filename = $_FILES["file"]["name"];
        $filetype = $_FILES["file"]["type"];
        $filesize = $_FILES["file"]["size"];
        
        // Verify file extension
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) {
            $error = "Error: Please select a valid file format (PDF, DOC, DOCX).";
        }
        
        // Verify file size - 5MB maximum
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) {
            $error = "Error: File size is larger than the allowed limit (5MB).";
        }
        
        // Verify MIME type
        if(empty($error) && in_array($filetype, $allowed)) {
            // Generate unique filename
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = "../uploads/" . $new_filename;
            
            if(move_uploaded_file($_FILES["file"]["tmp_name"], $upload_path)) {
                // Create print order
                $sql = "INSERT INTO printing_orders (student_id, file_path, pages, total_cost) VALUES (?, ?, ?, ?)";
                
                if($stmt = mysqli_prepare($conn, $sql)) {
                    mysqli_stmt_bind_param($stmt, "isid", $_SESSION["student_id"], $new_filename, $pages, $total_cost);
                    
                    if(mysqli_stmt_execute($stmt)) {
                        $success = "Print order placed successfully!";
                    } else {
                        $error = "Error placing print order. Please try again.";
                        // Delete uploaded file if order creation fails
                        unlink($upload_path);
                    }
                    mysqli_stmt_close($stmt);
                }
            } else {
                $error = "Error uploading file. Please try again.";
            }
        } else {
            $error = "Error: There was a problem with your file. Please try again.";
        }
    } else {
        $error = "Error: No file uploaded. Please select a file.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printing Service - Campus Store</title>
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
                        <a class="nav-link active" href="printing_service.php">Printing Service</a>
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

        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Request Printing Service</h4>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                            <div class="form-group mb-3">
                                <label>Upload File (PDF, DOC, DOCX - Max 5MB)</label>
                                <input type="file" name="file" class="form-control" required accept=".pdf,.doc,.docx">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label>Number of Pages</label>
                                <input type="number" name="pages" class="form-control" required min="1">
                                <small class="text-muted">Cost per page: $<?php echo number_format($cost_per_page, 2); ?></small>
                            </div>

                            <div class="alert alert-info">
                                Total cost will be calculated based on the number of pages ($<?php echo number_format($cost_per_page, 2); ?> per page).
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Submit Print Request</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.querySelector('input[name="pages"]').addEventListener('input', function() {
        const pages = this.value;
        const cost = (pages * <?php echo $cost_per_page; ?>).toFixed(2);
        document.querySelector('.alert-info').textContent = 
            `Total cost will be: $${cost} (${pages} pages × $<?php echo number_format($cost_per_page, 2); ?> per page)`;
    });
    </script>
</body>
</html>