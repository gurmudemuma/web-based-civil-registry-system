<?php
require_once 'session_check.php';
require_once 'includes/security.php';

// Initialize variables
$error_message = '';
$birth_record = null;

try {
    if (!isset($_GET['id'])) {
        throw new Exception("No birth record ID provided");
    }
    
    $child_id = sanitize_input($_GET['id']);
    
    // Fetch birth record
    $sql = "SELECT * FROM birthregistration WHERE child_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$child_id]);
    $birth_record = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$birth_record) {
        throw new Exception("Birth record not found");
    }
    
    // Log the view activity
    log_user_activity($_SESSION['user_id'], 'view_birth', "Viewed birth record: $child_id");
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Birth Record - Gambella Town CVRS</title>
    <?php include 'head.php'; ?>
    <style>
        .record-details {
            background: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .record-image {
            max-width: 200px;
            max-height: 200px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .detail-row {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: bold;
            color: #666;
        }
    </style>
</head>
<body>
    <div id="wrapper">
        <?php include 'citynavbar.php'; ?>
        
        <div id="page-wrapper">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-12">
                        <h1 class="page-header">Birth Record Details</h1>
                    </div>
                </div>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php elseif ($birth_record): ?>
                    <div class="record-details">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <?php if (!empty($birth_record['photo'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($birth_record['photo']); ?>" 
                                         class="record-image" alt="Child Photo">
                                <?php else: ?>
                                    <img src="images/default-profile.png" 
                                         class="record-image" alt="Default Photo">
                                <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <h2>
                                    <?php echo htmlspecialchars($birth_record['fname'] . ' ' . 
                                                             $birth_record['mname'] . ' ' . 
                                                             $birth_record['lname']); ?>
                                </h2>
                                <p class="text-muted">Child ID: <?php echo htmlspecialchars($birth_record['child_id']); ?></p>
                                
                                <div class="detail-row">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><span class="detail-label">Sex:</span> <?php echo htmlspecialchars($birth_record['sex']); ?></p>
                                            <p><span class="detail-label">Place of Birth:</span> <?php echo htmlspecialchars($birth_record['place_of_birth']); ?></p>
                                            <p><span class="detail-label">Birth Weight:</span> <?php echo htmlspecialchars($birth_record['birth_weight']); ?> kg</p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><span class="detail-label">Mother's Name:</span> <?php echo htmlspecialchars($birth_record['mother_name']); ?></p>
                                            <p><span class="detail-label">Family Religion:</span> <?php echo htmlspecialchars($birth_record['father_religion']); ?></p>
                                            <p><span class="detail-label">Family Phone:</span> <?php echo htmlspecialchars($birth_record['family_phone']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="detail-row">
                                    <h4>Parent Information</h4>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><span class="detail-label">Father's Occupation:</span> <?php echo htmlspecialchars($birth_record['father_occupation']); ?></p>
                                            <p><span class="detail-label">Father's Age:</span> <?php echo htmlspecialchars($birth_record['father_age']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><span class="detail-label">Mother's Occupation:</span> <?php echo htmlspecialchars($birth_record['mother_occupation']); ?></p>
                                            <p><span class="detail-label">Mother's Age:</span> <?php echo htmlspecialchars($birth_record['mother_age']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="btn-group">
                                    <a href="search_birth.php" class="btn btn-default">
                                        <i class="fa fa-arrow-left"></i> Back to Search
                                    </a>
                                    <?php if ($_SESSION['user_type'] == 'admin'): ?>
                                        <a href="edit_birth.php?id=<?php echo $birth_record['child_id']; ?>" 
                                           class="btn btn-warning">
                                            <i class="fa fa-edit"></i> Edit Record
                                        </a>
                                        <a href="print_birth_certificate.php?id=<?php echo $birth_record['child_id']; ?>" 
                                           class="btn btn-success">
                                            <i class="fa fa-print"></i> Print Certificate
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html> 