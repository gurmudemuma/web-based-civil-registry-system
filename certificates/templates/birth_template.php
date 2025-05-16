<?php
/**
 * Birth Certificate Template
 * 
 * This template is used to generate birth certificates.
 * 
 * Available variables:
 * - $certificate: Certificate data
 * - $record: Birth record data
 */

// Ensure this file is not accessed directly
if (!isset($certificate) || !isset($record)) {
    exit('Access denied');
}

// Extract child data
$child = $record['child'] ?? null;
$father = $record['father'] ?? null;
$mother = $record['mother'] ?? null;
$town = $record['town'] ?? null;
$kebele = $record['kebele'] ?? null;

// Format dates
$birth_date = !empty($record['date_of_birth']) ? date('F j, Y', strtotime($record['date_of_birth'])) : 'Unknown';
$issue_date = !empty($certificate['issue_date']) ? date('F j, Y', strtotime($certificate['issue_date'])) : date('F j, Y');
$expiry_date = !empty($certificate['expiry_date']) ? date('F j, Y', strtotime($certificate['expiry_date'])) : date('F j, Y', strtotime('+5 years'));

// Get child's full name
$child_name = '';
if ($child) {
    $child_name = $child['first_name'] . ' ' . $child['middle_name'] . ' ' . $child['last_name'];
}

// Get father's full name
$father_name = 'Not Provided';
if ($father) {
    $father_name = $father['first_name'] . ' ' . $father['middle_name'] . ' ' . $father['last_name'];
}

// Get mother's full name
$mother_name = 'Not Provided';
if ($mother) {
    $mother_name = $mother['first_name'] . ' ' . $mother['middle_name'] . ' ' . $mother['last_name'];
}

// Get location
$location = '';
if ($kebele && $town) {
    $location = $kebele['kebele_name'] . ', ' . $town['town_name'];
} elseif ($town) {
    $location = $town['town_name'];
} else {
    $location = 'Unknown';
}

// Get child's gender
$gender = !empty($child['gender']) ? $child['gender'] : 'Unknown';

// Get child's photo if available
$photo = !empty($child['photo']) ? $child['photo'] : 'default_avatar.png';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Birth Certificate - <?php echo htmlspecialchars($child_name); ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
        }
        .certificate {
            width: 800px;
            margin: 20px auto;
            background-color: #fff;
            border: 2px solid #007bff;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        .certificate::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: url('images/certificate_bg.png');
            background-size: cover;
            opacity: 0.1;
            z-index: -1;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .title {
            font-size: 28px;
            font-weight: bold;
            color: #007bff;
            margin: 10px 0;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 18px;
            color: #555;
            margin: 5px 0;
        }
        .photo {
            float: right;
            width: 120px;
            height: 150px;
            border: 1px solid #ddd;
            margin-left: 20px;
            overflow: hidden;
        }
        .photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .content {
            margin: 20px 0;
            line-height: 1.6;
        }
        .field {
            margin: 10px 0;
        }
        .label {
            font-weight: bold;
            color: #555;
            display: inline-block;
            width: 180px;
        }
        .value {
            color: #333;
            display: inline-block;
            border-bottom: 1px dotted #999;
            min-width: 300px;
            padding: 0 5px;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            position: relative;
        }
        .certificate-number {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 14px;
            color: #777;
        }
        .signature {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            text-align: center;
            width: 45%;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 40px;
            padding-top: 5px;
        }
        .stamp {
            position: absolute;
            bottom: 40px;
            right: 50px;
            width: 150px;
            height: 150px;
            opacity: 0.7;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(0, 123, 255, 0.05);
            white-space: nowrap;
            z-index: -1;
        }
        .expiry {
            margin-top: 20px;
            font-size: 12px;
            color: #777;
            text-align: center;
        }
        @media print {
            body {
                background-color: #fff;
            }
            .certificate {
                box-shadow: none;
                border: 2px solid #007bff;
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="certificate-number">Certificate No: <?php echo htmlspecialchars($certificate['certificate_number']); ?></div>
        
        <div class="header">
            <div class="title">Birth Certificate</div>
            <div class="subtitle">Federal Democratic Republic of Ethiopia</div>
            <div class="subtitle">Civil and Vital Event Registration System</div>
        </div>
        
        <div class="photo">
            <img src="uploads/<?php echo htmlspecialchars($photo); ?>" alt="Child Photo">
        </div>
        
        <div class="content">
            <p>This is to certify that the following birth has been registered in accordance with the Civil Registration Proclamation:</p>
            
            <div class="field">
                <span class="label">Full Name:</span>
                <span class="value"><?php echo htmlspecialchars($child_name); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Gender:</span>
                <span class="value"><?php echo htmlspecialchars($gender); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Date of Birth:</span>
                <span class="value"><?php echo htmlspecialchars($birth_date); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Place of Birth:</span>
                <span class="value"><?php echo htmlspecialchars($record['place_of_birth'] ?? $location); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Father's Name:</span>
                <span class="value"><?php echo htmlspecialchars($father_name); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Mother's Name:</span>
                <span class="value"><?php echo htmlspecialchars($mother_name); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Registration Date:</span>
                <span class="value"><?php echo htmlspecialchars(date('F j, Y', strtotime($record['date_registered']))); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Registration Number:</span>
                <span class="value"><?php echo htmlspecialchars($record['registration_number'] ?? $record['birth_id']); ?></span>
            </div>
        </div>
        
        <div class="footer">
            <div class="signature">
                <div class="signature-box">
                    <div class="signature-line">Registrar's Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line">Official Seal</div>
                </div>
            </div>
            
            <div class="expiry">
                <p>Date of Issue: <?php echo htmlspecialchars($issue_date); ?></p>
                <p>Valid Until: <?php echo htmlspecialchars($expiry_date); ?></p>
            </div>
        </div>
        
        <div class="watermark">CERTIFIED</div>
        <img src="images/official_stamp.png" alt="Official Stamp" class="stamp">
    </div>
    
    <div class="no-print" style="text-align: center; margin: 20px;">
        <button onclick="window.print();" style="padding: 10px 20px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Print Certificate</button>
    </div>
</body>
</html>
