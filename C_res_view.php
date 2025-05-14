<?php
require_once 'session_check.php';
require_once 'includes/security.php';
require_once 'db/connection.php';

// Initialize variables
$error_message = '';
$residents = [];

try {
    // Get resident data
    $sql = "SELECT * FROM residentregistration ORDER BY resident_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Log the activity
    log_user_activity($_SESSION['user_id'], 'view_residents', "Viewed resident report");
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Resident Report - Gambella Town CVRS</title>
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
                            Resident Report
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
                                <h3 class="panel-title">Registered Residents</h3>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover" id="dataTables-example">
                                        <thead>
                                            <tr>
                                                <th>Resident ID</th>
                                                <th>Name</th>
                                                <th>Photo</th>
                                                <th>House No</th>
                                                <th>Age</th>
                                                <th>Gender</th>
                                                <th>Occupation</th>
                                                <th>Religion</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($residents as $resident): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($resident['resident_id']); ?></td>
                                                    <td>
                                                        <?php 
                                                        echo htmlspecialchars($resident['fname'] . ' ' . 
                                                             $resident['mname'] . ' ' . 
                                                             $resident['lname']); 
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($resident['photo'])): ?>
                                                            <img src="uploads/<?php echo htmlspecialchars($resident['photo']); ?>" 
                                                                 class="img-thumbnail" alt="Resident Photo" 
                                                                 style="max-height: 50px;">
                                                        <?php else: ?>
                                                            <img src="images/default-profile.png" 
                                                                 class="img-thumbnail" alt="Default Photo" 
                                                                 style="max-height: 50px;">
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($resident['house_no']); ?></td>
                                                    <td><?php echo htmlspecialchars($resident['age']); ?></td>
                                                    <td><?php echo htmlspecialchars($resident['sex']); ?></td>
                                                    <td><?php echo htmlspecialchars($resident['occupation']); ?></td>
                                                    <td><?php echo htmlspecialchars($resident['religion']); ?></td>
                                                    <td>
                                                        <a href="edit_resident.php?id=<?php echo $resident['resident_id']; ?>" 
                                                           class="btn btn-warning btn-sm">
                                                            <i class="fa fa-edit"></i> Edit
                                                        </a>
                                                        <a href="view_resident.php?id=<?php echo $resident['resident_id']; ?>" 
                                                           class="btn btn-info btn-sm">
                                                            <i class="fa fa-eye"></i> View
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