<?php
require_once 'session_check.php';
require_once 'includes/security.php';
require_once 'db/connection.php';

// Initialize variables
$error_message = '';
$population_data = [];

try {
    // Get population distribution by kebele
    $sql = "SELECT k.kebele_name, COUNT(h.house_id) as house_count, 
            SUM(CASE WHEN h.family_role = 'head' THEN 1 ELSE 0 END) as household_count,
            COUNT(DISTINCT h.house_number) as total_houses
            FROM kebele k
            LEFT JOIN house h ON k.kebele_id = h.kebele_id
            GROUP BY k.kebele_id, k.kebele_name
            ORDER BY k.kebele_name";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $population_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Log the activity
    log_user_activity($_SESSION['user_id'], 'view_population', "Viewed population distribution");
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Population Distribution - Gambella Town CVRS</title>
    <?php include 'head.php'; ?>
    <style>
        .stats-box {
            background: #fff;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .stats-number {
            font-size: 24px;
            font-weight: bold;
            color: #337ab7;
        }
        .stats-label {
            color: #666;
            font-size: 14px;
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
                        <h1 class="page-header">Population Distribution</h1>
                    </div>
                </div>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h3 class="panel-title">Distribution by Kebele</h3>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead>
                                            <tr>
                                                <th>Kebele Name</th>
                                                <th>Total Houses</th>
                                                <th>Total Households</th>
                                                <th>Total Residents</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($population_data as $data): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($data['kebele_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($data['total_houses']); ?></td>
                                                    <td><?php echo htmlspecialchars($data['household_count']); ?></td>
                                                    <td><?php echo htmlspecialchars($data['house_count']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h3 class="panel-title">Population Statistics</h3>
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <?php
                                    $total_houses = array_sum(array_column($population_data, 'total_houses'));
                                    $total_households = array_sum(array_column($population_data, 'household_count'));
                                    $total_residents = array_sum(array_column($population_data, 'house_count'));
                                    ?>
                                    <div class="col-md-4">
                                        <div class="stats-box text-center">
                                            <div class="stats-number"><?php echo $total_houses; ?></div>
                                            <div class="stats-label">Total Houses</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="stats-box text-center">
                                            <div class="stats-number"><?php echo $total_households; ?></div>
                                            <div class="stats-label">Total Households</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="stats-box text-center">
                                            <div class="stats-number"><?php echo $total_residents; ?></div>
                                            <div class="stats-label">Total Residents</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html> 