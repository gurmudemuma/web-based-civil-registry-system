<?php
require_once 'session_check.php';
require_once 'includes/security.php';
require_once 'db/connection.php';

// Initialize variables
$error_message = '';
$transfers = [];

try {
    // Get transfer data
    $sql = "SELECT t.*, r.fname, r.mname, r.lname, r.photo,
            k1.kebele_name as from_kebele, k2.kebele_name as to_kebele
            FROM transfer t
            JOIN residentregistration r ON t.resident_id = r.resident_id
            JOIN kebele k1 ON t.from_kebele_id = k1.kebele_id
            JOIN kebele k2 ON t.to_kebele_id = k2.kebele_id
            ORDER BY t.transfer_date DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Log the activity
    log_user_activity($_SESSION['user_id'], 'view_transfers', "Viewed transfer report");
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Transfer Report - Gambella Town CVRS</title>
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
                            Transfer Report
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
                                <h3 class="panel-title">Resident Transfers</h3>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover" id="dataTables-example">
                                        <thead>
                                            <tr>
                                                <th>Transfer ID</th>
                                                <th>Resident</th>
                                                <th>From Kebele</th>
                                                <th>To Kebele</th>
                                                <th>Transfer Date</th>
                                                <th>Reason</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($transfers as $transfer): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($transfer['transfer_id']); ?></td>
                                                    <td>
                                                        <div class="media">
                                                            <?php if (!empty($transfer['photo'])): ?>
                                                                <img src="uploads/<?php echo htmlspecialchars($transfer['photo']); ?>" 
                                                                     class="img-thumbnail" alt="Resident Photo" 
                                                                     style="max-height: 50px;">
                                                            <?php else: ?>
                                                                <img src="images/default-profile.png" 
                                                                     class="img-thumbnail" alt="Default Photo" 
                                                                     style="max-height: 50px;">
                                                            <?php endif; ?>
                                                            <div class="media-body">
                                                                <?php 
                                                                echo htmlspecialchars($transfer['fname'] . ' ' . 
                                                                     $transfer['mname'] . ' ' . 
                                                                     $transfer['lname']); 
                                                                ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($transfer['from_kebele']); ?></td>
                                                    <td><?php echo htmlspecialchars($transfer['to_kebele']); ?></td>
                                                    <td><?php echo htmlspecialchars($transfer['transfer_date']); ?></td>
                                                    <td><?php echo htmlspecialchars($transfer['reason']); ?></td>
                                                    <td>
                                                        <span class="label label-<?php echo $transfer['status'] == 'approved' ? 'success' : 
                                                            ($transfer['status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                                            <?php echo ucfirst(htmlspecialchars($transfer['status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="view_transfer.php?id=<?php echo $transfer['transfer_id']; ?>" 
                                                           class="btn btn-info btn-sm">
                                                            <i class="fa fa-eye"></i> View
                                                        </a>
                                                        <?php if ($transfer['status'] == 'pending'): ?>
                                                            <a href="process_transfer.php?id=<?php echo $transfer['transfer_id']; ?>" 
                                                               class="btn btn-success btn-sm">
                                                                <i class="fa fa-check"></i> Process
                                                            </a>
                                                        <?php endif; ?>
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