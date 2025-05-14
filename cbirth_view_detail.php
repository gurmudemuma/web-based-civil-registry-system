
<?php
include('userhead.php');
?>
<body>
<div id="wrapper">
<?php
include('citynavbar.php');
?>
<div id="page-wrapper">
<div class="container-fluid">
<!-- Page Heading -->
<div class="row">
<div class="col-lg-12">
<h1 class="page-header">
<small> CBirth Report </small>
</h1>
</div>
</div>
</div>
<!-- /.container-fluid -->
<div class="row">
<div class="col-lg-12">


<div class="panel-body">
<div class="dataTable_wrapper">
<table class="table table-striped table-bordered table-hover" marriage_id="dataTables-example">
<thead>
<tr bgcolor="#3399FF">
<th>child Id</th>
<th>Name</th>
<th>Photo</th>
<th>Gender</th>
<th>dob</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php
// Include database connection
require_once 'db/connection.php';

try {
    $sql = "SELECT * FROM birthregistration ORDER BY child_id DESC";
    $stmt = $conn->query($sql);

    while ($row = $stmt->fetch()) {
        $id = $row['child_id'];
        ?>

                <tr >
<td><?php echo $row['child_id'];?></td>
<td><?php echo $row['fname']." ".$row['mname']." ".$row['lname'];?></td>
<td><img src="<?php echo 'uploads/'.$row['photo'];?>" style="height:50px"></td>
<td><?php echo $row['sex'];?></td>
<td ><?php echo $row['date_of_birth'];?></td>
<td>
	<?php
        echo"<a href ='editbirth.php?child_id=$id'class='btn btn-defualt'>edit</a>";

    ?>
</td>
</tr>
    <?php
    }
} catch (PDOException $e) {
    error_log("Error in cbirth_view_detail.php: " . $e->getMessage());
    echo "<tr><td colspan='6'>No records found or an error occurred.</td></tr>";
}
?>


</tbody>
</table>
</div>

</div>
</div>
</div>
</div>
</div>
</div>

<!-- /#page-wrapper -->

</div>
<!-- /#wrapper -->
<?php
include'footer.php';
?>