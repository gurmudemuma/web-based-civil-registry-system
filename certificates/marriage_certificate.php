<?php
$sql = "select * from marriageregistration where maleresident_id='$id' or femaleresident_id='$id'";
$result = $pdo->query($sql);
$marriage = $result->fetch(PDO::FETCH_ASSOC);

if(!empty($marriage['marriage_id'])) {
?>
    <div style="float:left;width: 20%;height: 100px;">
        <img src="uploads/<?php echo $marriage['h_photo'];?>" width="80px" height="80px">
    </div>
    <div style="float:left;width: 60%;height: 100px;padding: 20px;font-family: fantasy">
        <h1>MARRIAGE CERTIFICATE</h1>
    </div>
    <div style="float:left;width: 20%;height: 100px;">
        <img src="uploads/<?php echo $marriage['w_photo'];?>" width="80px" height="80px">
    </div>

    <div style="float:left;width: 100%;">
        <small style="text-align:center;">This is to certify that the register of marriage in the city of Gambella shows that</small>
    </div>
    <div style="float:left;width: 100%;text-align:center;padding:20px;">
        <small style="font-family: cursive;text-decoration: underline">Name of Husband: <?php echo $marriage['h_fname']." ".$marriage['h_mname']." ".$marriage['h_lname'];?></small>
    </div>
    <div style="float:left;width: 50%;text-align:left;padding:20px;">
        <small style="font-family: monospace;font-weight:bolder">Date of Birth: <?php echo $marriage['h_birth'];?></small>
    </div>
    <div style="float:right;width: 50%;text-align:right;padding:20px;">
        <small style="font-family: monospace;font-weight:bolder">Place of Birth: <?php echo $marriage['h_bplace'];?></small>
    </div>
    <div style="float:left;width: 100%;text-align:center;padding:20px;">
        <small style="font-family: cursive;text-decoration: underline">Name of Wife: <?php echo $marriage['w_fname']." ".$marriage['w_mname']." ".$marriage['w_lname'];?></small>
    </div>
    <div style="float:left;width: 50%;text-align:left;padding:20px;">
        <small style="font-family: monospace;font-weight:bolder">Date of Birth: <?php echo $marriage['w_birth'];?></small>
    </div>
    <div style="float:right;width: 50%;text-align:right;padding:20px;">
        <small style="font-family: monospace;font-weight:bolder">Place of Birth: <?php echo $marriage['w_bplace'];?></small>
    </div>
    <div style="float:right;width: 50%;text-align:right;padding:20px;">
        <small style="font-family: monospace;font-weight:bolder">Date of Marriage: <?php echo $marriage['marriage_date'];?></small>
    </div>
    <div style="float:right;width: 100%;text-align:center;padding:20px;">
        <img src="uploads/mstamp.jpg">
    </div>
<?php
} else {
    echo "<div class='alert alert-warning'>No marriage record found.</div>";
}
?>