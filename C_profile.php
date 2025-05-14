<?php 
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login_page.php");
    exit();
}
include 'userhead.php';
?>

<body>
    <div id="wrapper">
        <?php include 'citynavbar.php'; ?>
        <div id="page-wrapper">
            <div class="container-fluid">
                <div class="row">
                    <h1 class="page-header">
                        <small>Your Account Profile:</small>
                    </h1>
                    <?php
                    $con = mysqli_connect('localhost', 'root', '', 'cvrs_db');
                    if (!$con) {
                        die("Connection failed: " . mysqli_connect_error());
                    }
                    
                    $id = $_SESSION['res_loged'];
                    $sql = "SELECT * FROM residentregistration WHERE no = ?";
                    $stmt = mysqli_prepare($con, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $row = mysqli_fetch_assoc($result);
                    
                    if ($row) {
                    ?>
                    <div class="form-group">
                        <br /><img class="img-thumbnail" border="0" src="uploads/<?php echo $row['photo']; ?>" alt="Profile" width="150" height="150"><br />
                        <label>Username: <?php echo htmlspecialchars($row['username']); ?></label><br />
                        <label>Name: <?php echo htmlspecialchars($row['fname'] . ' ' . $row['mname'] . ' ' . $row['lname']); ?></label><br />
                        <label>House No: <?php echo htmlspecialchars($row['house_no']); ?></label><br />
                        <label>Age: <?php echo htmlspecialchars($row['age']); ?></label><br />
                        <label>Gender: <?php echo htmlspecialchars($row['sex']); ?></label><br />
                        <label>Occupation: <?php echo htmlspecialchars($row['occupation']); ?></label><br />
                        <label>Religion: <?php echo htmlspecialchars($row['religion']); ?></label><br />
                    </div>
                    <?php
                    } else {
                        echo "<div class='alert alert-danger'>Profile not found!</div>";
                    }
                    mysqli_close($con);
                    ?>
                </div>
            </div>
        </div>
    </div>
    <?php include 'footer.php'; ?>
</body>
</html>
