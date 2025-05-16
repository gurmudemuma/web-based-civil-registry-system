<?php
/**
 * Divorce Certificate Template
 * 
 * This template is used to generate divorce certificates.
 * 
 * Available variables:
 * - $certificate: Certificate data
 * - $record: Divorce record data
 */

// Ensure this file is not accessed directly
if (!isset($certificate) || !isset($record)) {
    exit('Access denied');
}

// Extract data
$husband = $record['husband'] ?? null;
$wife = $record['wife'] ?? null;
$marriage = $record['marriage'] ?? null;
$town = $record['town'] ?? null;
$kebele = $record['kebele'] ?? null;

// Format dates
$divorce_date = !empty($record['date_of_divorce']) ? date('F j, Y', strtotime($record['date_of_divorce'])) : 'Unknown';
$issue_date = !empty($certificate['issue_date']) ? date('F j, Y', strtotime($certificate['issue_date'])) : date('F j, Y');
$expiry_date = !empty($certificate['expiry_date']) ? date('F j, Y', strtotime($certificate['expiry_date'])) : date('F j, Y', strtotime('+5 years'));

// Get husband's full name
$husband_name = '';
if ($husband) {
    $husband_name = $husband['first_name'] . ' ' . $husband['middle_name'] . ' ' . $husband['last_name'];
}

// Get wife's full name
$wife_name = '';
if ($wife) {
    $wife_name = $wife['first_name'] . ' ' . $wife['middle_name'] . ' ' . $wife['last_name'];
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

// Get marriage date if available
$marriage_date = 'Unknown';
if ($marriage && !empty($marriage['date_of_marriage'])) {
    $marriage_date = date('F j, Y', strtotime($marriage['date_of_marriage']));
}

// Get marriage place if available
$marriage_place = 'Unknown';
if ($marriage && !empty($marriage['place_of_marriage'])) {
    $marriage_place = $marriage['place_of_marriage'];
}

// Get marriage duration if both dates are available
$marriage_duration = 'Unknown';
if ($marriage && !empty($marriage['date_of_marriage']) && !empty($record['date_of_divorce'])) {
    $marriage_start = new DateTime($marriage['date_of_marriage']);
    $marriage_end = new DateTime($record['date_of_divorce']);
    $diff = $marriage_start->diff($marriage_end);
    
    $years = $diff->y;
    $months = $diff->m;
    $days = $diff->d;
    
    $duration_parts = [];
    if ($years > 0) {
        $duration_parts[] = $years . ' year' . ($years > 1 ? 's' : '');
    }
    if ($months > 0) {
        $duration_parts[] = $months . ' month' . ($months > 1 ? 's' : '');
    }
    if ($days > 0) {
        $duration_parts[] = $days . ' day' . ($days > 1 ? 's' : '');
    }
    
    $marriage_duration = implode(', ', $duration_parts);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Divorce Certificate - <?php echo htmlspecialchars($husband_name . ' & ' . $wife_name); ?></title>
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
            border: 2px solid #dc3545;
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
            border-bottom: 2px solid #dc3545;
            padding-bottom: 10px;
        }
        .title {
            font-size: 28px;
            font-weight: bold;
            color: #dc3545;
            margin: 10px 0;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 18px;
            color: #555;
            margin: 5px 0;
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
            color: rgba(220, 53, 69, 0.05);
            white-space: nowrap;
            z-index: -1;
        }
        .expiry {
            margin-top: 20px;
            font-size: 12px;
            color: #777;
            text-align: center;
        }
        .declaration {
            margin: 30px 0;
            text-align: center;
            font-style: italic;
            font-size: 16px;
        }
        @media print {
            body {
                background-color: #fff;
            }
            .certificate {
                box-shadow: none;
                border: 2px solid #dc3545;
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
            <div class="title">Divorce Certificate</div>
            <div class="subtitle">Federal Democratic Republic of Ethiopia</div>
            <div class="subtitle">Civil and Vital Event Registration System</div>
        </div>
        
        <div class="content">
            <p>This is to certify that the following divorce has been registered in accordance with the Civil Registration Proclamation:</p>
            
            <div class="field">
                <span class="label">Husband's Name:</span>
                <span class="value"><?php echo htmlspecialchars($husband_name); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Wife's Name:</span>
                <span class="value"><?php echo htmlspecialchars($wife_name); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Date of Marriage:</span>
                <span class="value"><?php echo htmlspecialchars($marriage_date); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Place of Marriage:</span>
                <span class="value"><?php echo htmlspecialchars($marriage_place); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Date of Divorce:</span>
                <span class="value"><?php echo htmlspecialchars($divorce_date); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Place of Divorce:</span>
                <span class="value"><?php echo htmlspecialchars($record['place_of_divorce'] ?? $location); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Duration of Marriage:</span>
                <span class="value"><?php echo htmlspecialchars($marriage_duration); ?></span>
            </div>
            
            <?php if (!empty($record['reason_for_divorce'])): ?>
            <div class="field">
                <span class="label">Reason for Divorce:</span>
                <span class="value"><?php echo htmlspecialchars($record['reason_for_divorce']); ?></span>
            </div>
            <?php endif; ?>
            
            <div class="field">
                <span class="label">Registration Date:</span>
                <span class="value"><?php echo htmlspecialchars(date('F j, Y', strtotime($record['registration_date']))); ?></span>
            </div>
            
            <div class="field">
                <span class="label">Registration Number:</span>
                <span class="value"><?php echo htmlspecialchars($record['registration_number'] ?? $record['divorce_id']); ?></span>
            </div>
            
            <div class="declaration">
                This certificate confirms that the marriage between the above-named persons has been legally dissolved.
            </div>
        </div>
        
        <div class="footer">
            <div class="signature">
                <div class="signature-box">
                    <div class="signature-line">Judge's Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line">Registrar's Signature</div>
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
        <button onclick="window.print();" style="padding: 10px 20px; background-color: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">Print Certificate</button>
    </div>
</body>
</html>
