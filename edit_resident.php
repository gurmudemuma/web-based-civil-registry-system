
<?php
include 'userhead.php';
?>

<body>

<div id="wrapper">
<?php
include 'usernavbar.php';
?>
<div id="page-wrapper">

<div class="container-fluid">
<div class="row">
<div class="col-lg-12">
<h1 class="page-header">
<small class="list-group-item active" style="width:525px;"><b>Update Resident Information</b></small>
</h1>

</div>
</div>
<!-- /.row -->

<div class="row">
<div class="col-lg-12">

</div>
</div>
<!-- Page Heading -->
<div class="row">
<form  method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
    <?php
    if (isset($_POST['submit'])) {

  $fname=$_POST['fname'];
  $mname=$_POST['mname'];
  $lname=$_POST['lname'];
  $house_no=$_POST['houseno'];
  $age=$_POST['age'];
  $es=$_POST['es'];
  $occupation=$_POST['occupation'];
  $religion=$_POST['religion'];
    // Include the configuration file if not already included
    if (!defined('DB_NAME')) {
        require_once 'includes/config.php';
    }

    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
    // Database selected in PDO connection string
       $resident_id=$_GET['id'];

     $res = $pdo->query("update `residentregistration` SET fname='$fname'");
if ($res) {
    ?>
    <div class="alert alert-success">Resident Infromation Updated Successfully!</div>
<?php
}else{
  echo $pdo->errorInfo()[2];
    ?>
    <div class="alert alert-danger">Resident Infromation Updating Faild!</div>

<?php
}
}
$resident_id=$_GET['id'];
// Include the configuration file if not already included
if (!defined('DB_NAME')) {
    require_once 'includes/config.php';
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
    // Database selected in PDO connection string
    $sql="select * from residentregistration where resident_id='$resident_id'";
    $res = $pdo->query($sql);
    $row = $res->fetch(PDO::FETCH_ASSOC);
?>


<div class="form-group">
<div class="form-group">
  <ol>
<div class="well">
<label>First Name</label>
<input name="fname" type="text"  value="<?php echo $row['fname'];?>" required class="form-control" style="width:300px;"/>
<label>Middel Name</label>
<input name="mname" type="text" value="<?php echo $row['mname'];?>" required class="form-control" style="width:300px;"/>
<label>Last Name</label>
<input name="lname" type="text" value="<?php echo $row['lname'];?>"required class="form-control" style="width:300px;"/>
<label>House No</label>
<input class="form-control" value="<?php echo $row['house_no'];?>" required type="text" name="houseno" style="width:300px;"><br />
<label>Age</label><br />
<input value="<?php echo $row['age'];?>" required class="form-control" type="number" name="age" min="1" max="200"  style="width:100px;"><br />

</div></div></div>
  <div class="well">

<label>Educational Status</label>
<select class="form-control" name="es"  style="width:300px;">
<option value="Elementary">Elementary</option>
<option value="High School">High School</option>
<option value="Preparatory">Preparatory</option>
<option value="Diploma/10+">Diploma/10+</option>
<option value="Digree">Digree</option>
<option value="Masters">Masters</option>
<option value="PHD">PHD</option>
<option value="Other">Other</option>
</select><br />
<label>Occupation</label>
<input value="<?php echo $row['occupation'];?>"class="form-control" name="occupation" type="text" style="width:300px;"><br />
<label>Religion</label>
<input value="<?php echo $row['religion'];?>" class="form-control" required="required" name="religion" type="text" style="width:300px;"><br />


<br>
<br>
<input type="submit" name="submit" class="btn btn-primary" value="Update Resident">
<a href="view_residents.php"   class="btn btn-success" >Back to Resident</a>
</ol>
<br>
<br>
<br>
<br>
<br>
<br><br>
<br><br><br>
<br>

</div>

</form>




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