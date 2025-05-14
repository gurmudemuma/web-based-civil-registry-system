
<?php
/**
 * Redirect to new certificate page
 *
 * This file redirects users to the new certificate page that uses PDO instead of mysql_* functions.
 */

// Redirect to new page
header("Location: city_certificate_new.php?type=marriage");
exit();

// The code below is kept for reference but is no longer executed
if (false) {
include 'userhead.php';
?>

<body>

    <div id="wrapper">
 <!-- Navigation -->
       <?php
       include 'citynavbar.php';
       ?>
        <div id="page-wrapper">

            <div class="container-fluid">
<!-- Page Heading -->
<div class="row" style="height:600px">
<div class="col-lg-12">
    <div class="col-lg-4">
<h1 class="page-header">
<small>Marriage Certificate</small>
</h1>
    </div>
<?php
?>
<div class="dataTable_wrapper">
<table class="table table-striped table-bordered table-hover" id="dataTables-example">
<thead>
<tr bgcolor="#fffaaa">
<p>
    This is to certify that the register of marriage in the town of Gambella Show that</p>
<th></th>

<th>Action</th>
</tr>
</thead>
<tbody>
<?php
// Include database connection
require_once 'db/connection.php';

try {
    $sql = "SELECT * FROM request WHERE read_status='unread'";
    $stmt = $conn->query($sql);

    while ($row = $stmt->fetch()) {
        $id = $row['resident_id'];
        ?>
        <tr >
<td><?php echo $row['resident_id'];?></td>
<td><?php echo $row['request_type'];?></td>
<td>
<?php

        echo"<a href ='editdeath.php?id=$resident_id'class='btn btn-defualt'>View</a>";


    ?>


</tr>
    <?php
  }
} catch (PDOException $e) {
    error_log("Error in birth_cirtaficate.php: " . $e->getMessage());
    echo "<tr><td colspan='3'>No records found or an error occurred.</td></tr>";
}
?>

</tbody>
</table>
</div>

</div>
<div class="row">
<div class="col-lg-12">

</div>
</div>
<!-- /.row -->


<!-- /.row -->

</div>
<!-- /.container-fluid -->

</div>
<!-- /#page-wrapper -->

</div>
<!-- /#wrapper -->
<?php
include'footer.php';
?>