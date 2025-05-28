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
        // Search by marriage ID
        $sql = "SELECT d.*, m.marriage_id, m.husband_name, m.wife_name 
                FROM divorceregistration d 
                JOIN marriageregistration m ON d.marriage_id = m.marriage_id 
                WHERE d.marriage_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$search_term]);
        $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Log the search activity
        log_activity("Searched for marriage ID: $search_term", 'search_divorce', 0);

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
                            <small>Search Divorce</small>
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
                                <label for="searchin">Search Divorce: </label>
                                <input type="text" id="searchin" placeholder="Enter Marriage ID" 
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
                                    <th class="success">Marriage ID</th>
                                    <th class="success">Husband Name</th>
                                    <th class="success">Wife Name</th>
                                    <th class="success">Divorce Date</th>
                                    <th class="success">Divorce Place</th>
                                    <th class="success">Reason</th>
                                    <th class="success">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($search_results)): ?>
                                <tr>
                                    <td colspan="7" class="text-center"><b>No Such Divorce Record Found!</b></td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach($search_results as $row): ?>
                                    <tr>
                                        <td class="warning"><?php echo htmlspecialchars($row['marriage_id']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['husband_name']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['wife_name']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['divorce_date']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['divorce_place']); ?></td>
                                        <td class="warning"><?php echo htmlspecialchars($row['reason']); ?></td>
                                        <td class="warning">
                                            <a href="divorcereport.php?id=<?php echo $row['marriage_id']; ?>" class="btn btn-xs btn-info">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                            <a href="editdivorce.php?id=<?php echo $row['marriage_id']; ?>" class="btn btn-xs btn-warning">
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