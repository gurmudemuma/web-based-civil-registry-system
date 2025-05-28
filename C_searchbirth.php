<?php
require_once 'session_check.php';
require_once 'includes/security.php';
require_once 'db/connection.php';

// Initialize variables
$search_results = [];
$search_term = '';
$error_message = '';

// Process search form submission
if(isset($_POST['search']) && !empty($_POST['searchin'])) {
    $search_term = sanitize_input($_POST['searchin']);
    
    try {
        // Search by child ID or name
        $sql = "SELECT * FROM birthregistration 
                WHERE child_id = ? 
                OR fname LIKE ? 
                OR mname LIKE ? 
                OR lname LIKE ?";
        
        $search_pattern = "%{$search_term}%";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$search_term, $search_pattern, $search_pattern, $search_pattern]);
        $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Log the search activity
        log_activity("Searched for: $search_term", 'search_birth', 0);

    } catch (Exception $e) {
        $error_message = "An error occurred while searching. Please try again.";
        error_log("Search error: " . $e->getMessage());
    }
}

// Include header
include 'userhead.php';
?>

<body>
    <div id="wrapper">
        <!-- Navigation -->
        <?php include 'townnavbar.php'; ?>
        
        <div id="page-wrapper">
            <div class="container-fluid">
                <!-- Page Heading -->
                <div class="row">
                    <div class="col-lg-12">
                        <h1 class="page-header">
                            <small>Search Birth</small>
                        </h1>
                    </div>
                </div>
                <!-- /.row -->
                
                <!-- Search Form -->
                <div class="row">
                    <div class="col-lg-12">
                        <form name="search_form" method="post" class="form-inline">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                            <div class="form-group">
                                <label for="searchin">Search Birth: </label>
                                <input type="text" id="searchin" placeholder="Enter Child ID or Name" 
                                       name="searchin" class="form-control" required style="width:300px;" 
                                       value="<?php echo htmlspecialchars($search_term); ?>">
                                <button name="search" class="btn btn-primary" type="submit">
                                    <i class="fa fa-search"></i> Search
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if(!empty($error_message)): ?>
                <div class="alert alert-danger">
                    <?php echo $error_message; ?>
                </div>
                <?php endif; ?>
                
                <?php if(isset($_POST['search']) && !empty($search_term)): ?>
                <!-- Search Results -->
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-striped" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th class="success">Child ID</th>
                                    <th class="success">Name</th>
                                    <th class="success">Photo</th>
                                    <th class="success">Date of Birth</th>
                                    <th class="success">Place of Birth</th>
                                    <th class="success">Birth Weight</th>
                                    <th class="success">Sex</th>
                                    <th class="success">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($search_results)): ?>
                                <tr>
                                    <td colspan="8" class="text-center"><b>No Such Birth Record Found!</b></td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach($search_results as $row): ?>
                                    <tr>
                                        <td class="warning"><?php echo htmlspecialchars($row['child_id']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['fname']." ".$row['mname']." ".$row['lname']); ?></td>
                                        <td class="warning">
                                            <?php if(!empty($row['photo'])): ?>
                                                <img src="uploads/<?php echo htmlspecialchars($row['photo']); ?>" class="img-thumbnail" style="height:50px">
                                            <?php else: ?>
                                                <span class="text-muted">No photo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="warning"><?php echo htmlspecialchars($row['date_of_birth']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['place_of_birth']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['birth_weight']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['sex']); ?></td>
                                        <td class="warning">
                                            <a href="birthreport.php?id=<?php echo $row['child_id']; ?>" class="btn btn-xs btn-info">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                            <a href="editbirth.php?id=<?php echo $row['child_id']; ?>" class="btn btn-xs btn-warning">
                                                <i class="fa fa-edit"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- /.row -->
            </div>
            <!-- /.container-fluid -->
        </div>
        <!-- /#page-wrapper -->
    </div>
    <!-- /#wrapper -->
    
    <?php include 'footer.php'; ?>
</body>
</html>