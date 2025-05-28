<?php 
session_start();
?>

<?php
include('userhead.php');
//include('session.php');
?>
<body>
<div id="wrapper">
<?php
include('townnavbar.php');
?>
<div id="page-wrapper">

<div class="container-fluid">



<!-- Page Heading -->
<div class="row">
<div class="col-lg-12">
<h1 class="page-header">
<small>Delete Kebele Admin Account</small>
</h1>

</div>
</div>

</div>
<!-- /.container-fluid -->


<div class="row">
<div class="col-lg-12">


<div class="panel-body">
<form style="font-family:times">

<?php
$id=$_GET['id'];
try {
    $con = new PDO("mysql:host=" . 'localhost' . ";dbname=" . $db_name, 'root', '');
    $con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
    // Database selected in PDO connection string
    $sql2 = $pdo->query("DELETE FROM account where account_id='$id'");
    	if($sql2){

echo "<div class='alert alert-success' style='width:500px;''><b>Account Delated Successfully!</b></div>";


}else{
  echo "<div class='alert alert-danger'><b>Account is Not Deleted!</b></div>";
}
    	 
        
    ?>

        </form>


</div>
</div>
</div>
</div>
</div>
</div>

<!-- /#page-wrapper -->

</div>
<?php
include'footer.php';
?>