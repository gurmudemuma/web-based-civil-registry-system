<?php
require_once 'session_check.php';
require_once 'includes/security.php';
require_once 'db/connection.php';

// Initialize variables
$error_message = '';
$deaths = [];

try {
    // Get death registration data
    $sql = "SELECT d.*, r.fname, r.mname, r.lname, r.photo
            FROM deathregistration d
            LEFT JOIN residentregistration r ON d.resident_id = r.resident_id
            ORDER BY d.death_date DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $deaths = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Log the activity
    log_user_activity($_SESSION['user_id'], 'view_deaths', "Viewed death report");
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Death Report - Gambella Town CVRS</title>
    <?php include 'head.php'; ?>
</head>
<body>
    <div id="wrapper">
        <?php include 'citynavbar.php'; ?>
        
        <div id="page-wrapper">
            <div class="container-fluid">
                <!-- Page Heading -->
                <div class="row">
                    <div class="col-lg-12">
                        <h1 class="page-header">
                            Death Report
                        </h1>
                    </div>
                </div>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-lg-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h3 class="panel-title">Death Records</h3>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover" id="dataTables-example">
                                        <thead>
                                            <tr>
                                                <th>Death ID</th>
                                                <th>Deceased Person</th>
                                                <th>Death Date</th>
                                                <th>Place of Death</th>
                                                <th>Cause of Death</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($deaths as $death): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($death['death_id']); ?></td>
                                                    <td>
                                                        <div class="media">
                                                            <?php if (!empty($death['photo'])): ?>
                                                                <img src="uploads/<?php echo htmlspecialchars($death['photo']); ?>" 
                                                                     class="img-thumbnail" alt="Deceased Photo" 
                                                                     style="max-height: 50px;">
                                                            <?php else: ?>
                                                                <img src="images/default-profile.png" 
                                                                     class="img-thumbnail" alt="Default Photo" 
                                                                     style="max-height: 50px;">
                                                            <?php endif; ?>
                                                            <div class="media-body">
                                                                <?php 
                                                                echo htmlspecialchars($death['fname'] . ' ' . 
                                                                     $death['mname'] . ' ' . 
                                                                     $death['lname']); 
                                                                ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($death['death_date']); ?></td>
                                                    <td><?php echo htmlspecialchars($death['place_of_death']); ?></td>
                                                    <td><?php echo htmlspecialchars($death['cause_of_death']); ?></td>
                                                    <td>
                                                        <a href="view_death.php?id=<?php echo $death['death_id']; ?>" 
                                                           class="btn btn-info btn-sm">
                                                            <i class="fa fa-eye"></i> View
                                                        </a>
                                                        <a href="edit_death.php?id=<?php echo $death['death_id']; ?>" 
                                                           class="btn btn-warning btn-sm">
                                                            <i class="fa fa-edit"></i> Edit
                                                        </a>
                                                        <a href="print_death_certificate.php?id=<?php echo $death['death_id']; ?>" 
                                                           class="btn btn-success btn-sm">
                                                            <i class="fa fa-print"></i> Print Certificate
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    
    <!-- DataTables JavaScript -->
    <script src="js/jquery.dataTables.min.js"></script>
    <script src="js/dataTables.bootstrap.min.js"></script>
    
    <script>
    $(document).ready(function() {
        $('#dataTables-example').DataTable({
            responsive: true,
            pageLength: 25
        });
    });
    </script>
</body>
</html>