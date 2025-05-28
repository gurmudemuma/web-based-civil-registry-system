<?php
require_once 'includes/init.php';

// Check if user is logged in and has admin role
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
    exit();
}

// Initialize variables
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Validate and sanitize input
        $fname = sanitize_input($_POST['fname']);
        $mname = sanitize_input($_POST['mname']);
        $lname = sanitize_input($_POST['lname']);
        $child_sex = sanitize_input($_POST['child_sex']);
        $place_of_birth = sanitize_input($_POST['birpl']);
        $birth_weight = sanitize_input($_POST['birwei']);
        $mother_name = sanitize_input($_POST['mothname']);
        $family_religion = sanitize_input($_POST['freligion']);
        $father_occupation = sanitize_input($_POST['foccup']);
        $mother_occupation = sanitize_input($_POST['moccup']);
        $mother_age = (int)$_POST['mothage'];
        $father_age = (int)$_POST['fathage'];
        $family_phone = sanitize_input($_POST['usrtel']);

        // Validate file upload
        if (isset($_FILES['pho']) && $_FILES['pho']['error'] == 0) {
            $upload_errors = validate_file_upload($_FILES['pho'], ['jpg', 'jpeg', 'png'], 2097152); // 2MB max
            if (!empty($upload_errors)) {
                throw new Exception(implode('<br>', $upload_errors));
            }
        }

        // Generate child ID
        $year = date('y');
        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(child_id, '/', 1) AS UNSIGNED)) as max_id
                FROM birthregistration
                WHERE child_id LIKE 'BR%'";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        $next_id = ($result['max_id'] ?? 0) + 1;
        $child_id = 'BR' . str_pad($next_id, 5, '0', STR_PAD_LEFT) . '/' . $year;

        // Handle file upload
        $photo = '';
        if (isset($_FILES['pho']) && $_FILES['pho']['error'] == 0) {
            $photo = sanitize_filename($_FILES['pho']['name']);
            $target_path = "uploads/" . $photo;
            if (!move_uploaded_file($_FILES['pho']['tmp_name'], $target_path)) {
                throw new Exception("Error uploading file");
            }
        }

        // Insert birth registration
        $sql = "INSERT INTO birthregistration (
                    child_id, fname, mname, lname, sex, place_of_birth,
                    birth_weight, mother_name, father_religion, father_occupation,
                    mother_occupation, mother_age, father_age, family_phone, photo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $child_id, $fname, $mname, $lname, $child_sex, $place_of_birth,
            $birth_weight, $mother_name, $family_religion, $father_occupation,
            $mother_occupation, $mother_age, $father_age, $family_phone, $photo
        ]);

        // Log the activity
        log_activity("Registered birth for $fname $lname", 'birth_registration', $conn->lastInsertId());
        log_audit($_SESSION['user_id'], 'create', 'birthregistration', $conn->lastInsertId());
        
        $success_message = "Birth registration completed successfully. Child ID: $child_id";

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Birth Registration - Gambella Town CVRS</title>
    <?php include 'head.php'; ?>
</head>
<body>
    <div id="wrapper">
        <?php include 'townnavbar.php'; ?>

        <div id="page-wrapper">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-12">
                        <h1 class="page-header">Birth Registration</h1>
                    </div>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>

                <div class="row">
                    <form method="post" enctype="multipart/form-data" class="form-horizontal">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>First Name</label>
                                <input type="text" name="fname" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Middle Name</label>
                                <input type="text" name="mname" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Last Name</label>
                                <input type="text" name="lname" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Sex</label>
                                <select name="child_sex" class="form-control" required>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Place of Birth</label>
                                <input type="text" name="birpl" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Birth Weight (kg)</label>
                                <input type="number" name="birwei" class="form-control" step="0.01" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mother's Full Name</label>
                                <input type="text" name="mothname" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Family Religion</label>
                                <input type="text" name="freligion" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Father's Occupation</label>
                                <input type="text" name="foccup" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Mother's Occupation</label>
                                <input type="text" name="moccup" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Mother's Age</label>
                                <input type="number" name="mothage" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Father's Age</label>
                                <input type="number" name="fathage" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Family Phone Number</label>
                                <input type="tel" name="usrtel" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Child's Photo</label>
                                <input type="file" name="pho" class="form-control" accept="image/*">
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Register Birth</button>
                                <button type="reset" class="btn btn-default">Clear Form</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>