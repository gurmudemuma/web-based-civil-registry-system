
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
<small class="list-group-item active" style="width:1100px;"><b>Edit Birth Information<b></small>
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


$child_id=$_GET['id'];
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
    $sql="select * from birthregistration where child_id='$child_id'";
    $res = $pdo->query($sql);
    $row = $res->fetch(PDO::FETCH_ASSOC);
    if (isset($_POST['submit'])) {

  $fname=$_POST['fname'];
  $mname=$_POST['mname'];
  $lname=$_POST['lname'];
  $child_sex= $_POST['child_sex'];
  $Place_of_Birth=$_POST['birpl'];
  $Birth_Weight=$_POST['birwei'];
  $Mother_Name=$_POST['mothname'];
   $family_religion =$_POST['freligion'];
  $Father_Occupation=$_POST['foccup'];
  $Mother_Occupation=$_POST['moccup'];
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
       $id=$_GET['id'];

     $res = $pdo->query("update `birthregistration` SET fname='$fname'");
if ($res) {

    ?>
    <div class="alert alert-success">Birth Infromation Updated Successfully!</div>
<?php
}else{
  echo $pdo->errorInfo()[2];
    ?>
    <div class="alert alert-danger">Birth Infromation Updating Faild!</div>
<?php
}
}
?>


<div class="form-group">
  <div class="form-group">

<div class="col-lg-6">
  <div class="well">
<label>First Name</label>
<input name="fname" type="text"  value="<?php echo $row['fname'];?>" required class="form-control" style="width:300px;"/>
<label>Middel Name</label>
<input name="mname" type="text" value="<?php echo $row['mname'];?>" required class="form-control" style="width:300px;"/>
<label>Last Name</label>
<input name="lname" type="text" value="<?php echo $row['lname'];?>"required class="form-control" style="width:300px;"/>
<lebel><b>Sex</b></lebel>
<select class="form-control" value="<?php echo $row['child_sex'];?>"required="required" name="child_sex"  style="width:100px;">
                              <option value="Male">Male</option>
                              <option value="Female">Female</option></select>

<label>Place of Birth</label><br />
<input value="<?php echo $row['place_of_birth'];?>" required class="form-control" type="text" name="birpl"  style="width:300px;"><br />

</div></div></div>
<div class="col-lg-6">
   <div class="well">
<label>Birth Weight</label>
<input value="<?php echo $row['birth_weight'];?>"class="form-control" name="birwei" type="text" style="width:300px;"><br />
<label>Mother Name</label>
<input value="<?php echo $row['mother_name'];?>" class="form-control" required="required" name="mothname" type="text" style="width:300px;"><br />
<label>Religion of Family</label>
                                <select class="form-control" value="<?php echo $row['family_religion'];?>"required="required" name="freligion"  style="width:300px;">
                              <option value="Protestant"><selected> Protestant</option>
                              <option value="muslim">muslim</option>
                              <option value="waaqeffataa">waaqeffataa</option>
                              <option value="Orthodox">Orthodox</option>
                              <option value="Others">Others</option>
                            </select><br>
<label>Father's Occupation</label>
                                <select class="form-control" value="<?php echo $row['father_occupation'];?>"required="required" name="foccup"  style="width:300px;">
                              <option value="preacher"><selected> preacher</option>

<option>Accounting / Finance</option>
<option>Administrative / Clerical</option>
<option>Computers / Telecommunication</option>
<option>Construction
<option>Customer Service
<option>Design
<option>Engineering / Technical </option>
<option>General Services, Cleaning </option>
<option>Healthcare / Medical </option>
<option>Hospitality / Catering </option>
<option>Housekeeper </option>
<option>Human Resources </option>
<option>Legal / Consulting </option>
<option>Logistics / Transport </option>
<option>Marketing, Advertising & Communication </option>
<option>Purchasing / Foreign trade </option>
<option>Teaching </option>
<option>QA / Researcher </option>
<option>Receptionist</option>
<option>Repair and Maintenance</option>
<option>Sales Representatives </option>
<option>Security </option>
<option>Skilled labour / Trades </option>
<option>Travel, Leisure / Tourism </option>

                            </select><br>
 <label>Mother's Occupation</label>
                                   <select class="form-control" value="<?php echo $row['mother_occupation'];?>"required="required" name="moccup"  style="width:300px;">
                              <option value="preacher"><selected> preacher</option>

<option>Accounting / Finance</option>
<option>Administrative / Clerical</option>
<option>Computers / Telecommunication</option>
<option>Construction
<option>Customer Service
<option>Design
<option>Engineering / Technical </option>
<option>General Services, Cleaning </option>
<option>Healthcare / Medical </option>
<option>Hospitality / Catering </option>
<option>Housekeeper </option>
<option>Human Resources </option>
<option>Legal / Consulting </option>
<option>Logistics / Transport </option>
<option>Marketing, Advertising & Communication </option>
<option>Purchasing / Foreign trade </option>
<option>Teaching </option>
<option>QA / Researcher </option>
<option>Receptionist</option>
<option>Repair and Maintenance</option>
<option>Sales Representatives </option>
<option>Security </option>
<option>Skilled labour / Trades </option>
<option>Travel, Leisure / Tourism </option>

                            </select><br>
<br>
<br>
<input type="submit" name="submit" class="btn btn-primary" value="Update Birth">
<a href="birthreport.php"   class="btn btn-success" >back to Resident</a>
</div>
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