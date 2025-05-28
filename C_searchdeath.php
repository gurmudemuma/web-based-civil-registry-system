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
        // Search by death ID or name
        $sql = "SELECT * FROM deathregistration 
                WHERE death_id = ? 
                OR deceased_name LIKE ? 
                OR father_name LIKE ? 
                OR mother_name LIKE ?";
        
        $search_pattern = "%{$search_term}%";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$search_term, $search_pattern, $search_pattern, $search_pattern]);
        $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Log the search activity
        log_activity("Searched for: $search_term", 'search_death', 0);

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
                            <small>Search Death</small>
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
                                <label for="searchin">Search Death: </label>
                                <input type="text" id="searchin" placeholder="Enter Death ID or Name" 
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
                                    <th class="success">Death ID</th>
                                    <th class="success">Deceased Name</th>
                                    <th class="success">Father's Name</th>
                                    <th class="success">Mother's Name</th>
                                    <th class="success">Date of Death</th>
                                    <th class="success">Place of Death</th>
                                    <th class="success">Cause of Death</th>
                                    <th class="success">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($search_results)): ?>
                                <tr>
                                    <td colspan="8" class="text-center"><b>No Such Death Record Found!</b></td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach($search_results as $row): ?>
                                    <tr>
                                        <td class="warning"><?php echo htmlspecialchars($row['death_id']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['deceased_name']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['father_name']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['mother_name']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['date_of_death']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['place_of_death']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['cause_of_death']); ?></td>
                                        <td class="warning">
                                            <a href="deathreport.php?id=<?php echo $row['death_id']; ?>" class="btn btn-xs btn-info">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                            <a href="editdeath.php?id=<?php echo $row['death_id']; ?>" class="btn btn-xs btn-warning">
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