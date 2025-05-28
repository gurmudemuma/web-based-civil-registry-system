<?php
require_once 'session_check.php';
require_once 'includes/security.php';

// Initialize variables
$search_results = [];
$error_message = '';
$search_term = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $search_term = sanitize_input($_POST['search_term']);
        
        if (empty($search_term)) {
            throw new Exception("Please enter a search term");
        }
        
        // Prepare the search query
        $sql = "SELECT * FROM birthregistration WHERE 
                child_id LIKE ? OR 
                fname LIKE ? OR 
                mname LIKE ? OR 
                lname LIKE ? OR 
                mother_name LIKE ?
                ORDER BY child_id DESC";
                
        $search_pattern = "%$search_term%";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $search_pattern,
            $search_pattern,
            $search_pattern,
            $search_pattern,
            $search_pattern
        ]);
        
        $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Log the search activity
        log_activity("Searched for: $search_term", 'birth_search', 0);

} catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search Birth Records - Gambella Town CVRS</title>
    <?php include 'head.php'; ?>
    <style>
        .search-result {
            margin-bottom: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .search-result:hover {
            background-color: #f9f9f9;
        }
        .result-image {
            max-width: 100px;
            max-height: 100px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div id="wrapper">
        <?php include 'townnavbar.php'; ?>
        
        <div id="page-wrapper">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-12">
                        <h1 class="page-header">Search Birth Records</h1>
                    </div>
                </div>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-12">
                        <form method="post" class="form-inline">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                            <div class="form-group">
                                <input type="text" name="search_term" class="form-control" 
                                       placeholder="Enter Child ID or Name" 
                                       value="<?php echo htmlspecialchars($search_term); ?>" 
                                       style="width: 300px;">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Search
                            </button>
                        </form>
                    </div>
                </div>
                
                <?php if (!empty($search_results)): ?>
                    <div class="row">
                        <div class="col-md-12">
                            <h3>Search Results</h3>
                            <?php foreach ($search_results as $result): ?>
                                <div class="search-result">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <?php if (!empty($result['photo'])): ?>
                                                <img src="uploads/<?php echo htmlspecialchars($result['photo']); ?>" 
                                                     class="result-image" alt="Child Photo">
                                            <?php else: ?>
                                                <img src="images/default-profile.png" 
                                                     class="result-image" alt="Default Photo">
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-10">
                                            <h4>
                                                <?php echo htmlspecialchars($result['fname'] . ' ' . 
                                                                         $result['mname'] . ' ' . 
                                                                         $result['lname']); ?>
                                            </h4>
                                            <p>
                                                <strong>Child ID:</strong> <?php echo htmlspecialchars($result['child_id']); ?><br>
                                                <strong>Date of Birth:</strong> <?php echo htmlspecialchars($result['place_of_birth']); ?><br>
                                                <strong>Sex:</strong> <?php echo htmlspecialchars($result['sex']); ?><br>
                                                <strong>Mother's Name:</strong> <?php echo htmlspecialchars($result['mother_name']); ?>
                                            </p>
                                            <div class="btn-group">
                                                <a href="view_birth.php?id=<?php echo $result['child_id']; ?>" 
                                                   class="btn btn-info btn-sm">
                                                    <i class="fa fa-eye"></i> View Details
                                                </a>
                                                <?php if ($_SESSION['user_type'] == 'admin'): ?>
                                                    <a href="edit_birth.php?id=<?php echo $result['child_id']; ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </a>
                                                    <a href="print_birth_certificate.php?id=<?php echo $result['child_id']; ?>" 
                                                       class="btn btn-success btn-sm">
                                                        <i class="fa fa-print"></i> Print Certificate
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST"): ?>
                    <div class="alert alert-info">No records found matching your search criteria.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html> 