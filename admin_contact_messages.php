<?php
session_start();
include 'head.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login_page.php");
    exit();
}

// Database connection
$con = mysqli_connect('localhost', 'root', '', 'cvrs_db');
if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}

// Handle message status updates
if (isset($_POST['update_status'])) {
    $message_id = (int)$_POST['message_id'];
    $new_status = $_POST['new_status'];
    
    $update_sql = "UPDATE contact_messages SET status = ? WHERE message_id = ?";
    $stmt = mysqli_prepare($con, $update_sql);
    mysqli_stmt_bind_param($stmt, "si", $new_status, $message_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Message status updated successfully.";
    } else {
        $_SESSION['error'] = "Error updating message status.";
    }
    
    mysqli_stmt_close($stmt);
    header("Location: admin_contact_messages.php");
    exit();
}

// Get messages with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

$sql = "SELECT * FROM contact_messages ORDER BY submission_date DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "ii", $records_per_page, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Get total records for pagination
$count_sql = "SELECT COUNT(*) as total FROM contact_messages";
$count_result = mysqli_query($con, $count_sql);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $records_per_page);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Contact Messages - Admin Panel</title>
</head>
<body>
<div id="wrapper">
    <?php include 'townnavbar.php'; ?>
    
    <div id="page-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-header">Contact Messages</h1>
                    
                    <?php
                    if (isset($_SESSION['success'])) {
                        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
                        unset($_SESSION['success']);
                    }
                    if (isset($_SESSION['error'])) {
                        echo '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>';
                        unset($_SESSION['error']);
                    }
                    ?>
                    
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h3 class="panel-title">Message List</h3>
                        </div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Subject</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                            <tr>
                                                <td><?php echo $row['message_id']; ?></td>
                                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                                <td><?php echo date('Y-m-d H:i', strtotime($row['submission_date'])); ?></td>
                                                <td>
                                                    <span class="label label-<?php 
                                                        echo $row['status'] == 'new' ? 'danger' : 
                                                            ($row['status'] == 'read' ? 'warning' : 'success'); 
                                                    ?>">
                                                        <?php echo ucfirst($row['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal" 
                                                            data-target="#messageModal<?php echo $row['message_id']; ?>">
                                                        View
                                                    </button>
                                                    <form method="post" style="display: inline;">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                        <input type="hidden" name="message_id" value="<?php echo $row['message_id']; ?>">
                                                        <select name="new_status" class="form-control input-sm" style="width: 100px; display: inline-block;">
                                                            <option value="new" <?php echo $row['status'] == 'new' ? 'selected' : ''; ?>>New</option>
                                                            <option value="read" <?php echo $row['status'] == 'read' ? 'selected' : ''; ?>>Read</option>
                                                            <option value="replied" <?php echo $row['status'] == 'replied' ? 'selected' : ''; ?>>Replied</option>
                                                        </select>
                                                        <button type="submit" name="update_status" class="btn btn-primary btn-sm">Update</button>
                                                    </form>
                                                </td>
                                            </tr>
                                            
                                            <!-- Message Modal -->
                                            <div class="modal fade" id="messageModal<?php echo $row['message_id']; ?>" tabindex="-1" role="dialog">
                                                <div class="modal-dialog" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                            <h4 class="modal-title">Message from <?php echo htmlspecialchars($row['name']); ?></h4>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><strong>From:</strong> <?php echo htmlspecialchars($row['name']); ?> 
                                                               (<?php echo htmlspecialchars($row['email']); ?>)</p>
                                                            <p><strong>Subject:</strong> <?php echo htmlspecialchars($row['subject']); ?></p>
                                                            <p><strong>Date:</strong> <?php echo date('Y-m-d H:i', strtotime($row['submission_date'])); ?></p>
                                                            <hr>
                                                            <p><?php echo nl2br(htmlspecialchars($row['message'])); ?></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>" 
                                                               class="btn btn-primary">Reply</a>
                                                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination">
                                        <?php if ($page > 1): ?>
                                            <li>
                                                <a href="?page=<?php echo ($page-1); ?>" aria-label="Previous">
                                                    <span aria-hidden="true">&laquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                            <li class="<?php echo $i == $page ? 'active' : ''; ?>">
                                                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                            <li>
                                                <a href="?page=<?php echo ($page+1); ?>" aria-label="Next">
                                                    <span aria-hidden="true">&raquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
mysqli_close($con);
include 'footer.php'; 
?>

<style>
.label {
    display: inline-block;
    padding: 5px 10px;
    font-size: 12px;
    font-weight: bold;
}
.modal-body {
    max-height: 400px;
    overflow-y: auto;
}
</style>

</body>
</html> 