<?php
/**
 * Certificate Generator Class
 *
 * This class handles the generation, retrieval, and rendering of certificates
 * for birth, death, marriage, and divorce records.
 */

class CertificateGenerator {
    private $db;
    private $session;
    private $security;

    /**
     * Constructor
     *
     * @param Database $db Database instance
     * @param SessionManager $session Session manager instance
     * @param SecurityManager $security Security manager instance
     */
    public function __construct($db, $session, $security) {
        $this->db = $db;
        $this->session = $session;
        $this->security = $security;
    }

    /**
     * Generate a certificate for a specific record
     *
     * @param string $type Certificate type (birth, death, marriage, divorce)
     * @param int $id Record ID
     * @return array Certificate data or error
     */
    public function generateCertificate($type, $id) {
        // Validate type
        $valid_types = ['birth', 'death', 'marriage', 'divorce'];
        if (!in_array(strtolower($type), $valid_types)) {
            return ['error' => 'Invalid certificate type'];
        }

        // Validate record ID
        if (!is_numeric($id) || $id <= 0) {
            return ['error' => 'Invalid record ID'];
        }

        // Check if record exists (canonical PK per type) and is Approved.
        // Was: WHERE id = ? — no record table has an `id` column.
        $record_table = strtolower($type) . '_records';
        $pk_map = ['birth' => 'birth_id', 'death' => 'death_id',
                   'marriage' => 'marriage_id', 'divorce' => 'divorce_id'];
        $pk = $pk_map[strtolower($type)];
        $sql = "SELECT * FROM $record_table WHERE $pk = ?";
        $record = $this->db->getRecord($sql, [$id]);

        if (!$record) {
            return ['error' => 'Record not found'];
        }
        if (($record['status'] ?? '') !== 'Approved') {
            return ['error' => 'Record not found or not approved'];
        }

        // Check if certificate already exists
        $sql = "SELECT * FROM certificates WHERE certificate_type = ? AND record_id = ?";
        $existing_certificate = $this->db->getRecord($sql, [ucfirst($type), $id]);

        if ($existing_certificate) {
            return $this->getCertificate($existing_certificate['certificate_id']);
        }

        // Generate certificate number
        $certificate_number = $this->generateCertificateNumber($type);

        // Get current user
        $user_id = $this->session->getUserId();

        // Insert certificate record. issued_to is the person the certificate
        // is issued to (child / deceased / husband). Was: raw SQL passed to
        // Database::insert() (which expects table+data), column `issued_date`
        // (canonical: issue_date), status 'issued', and no issued_to.
        $issued_to_map = ['birth' => 'child_id', 'death' => 'person_id',
                          'marriage' => 'husband_id', 'divorce' => 'husband_id'];
        $issued_to = $record[$issued_to_map[strtolower($type)]] ?? null;
        if (!$issued_to) {
            return ['error' => 'Failed to generate certificate - no recipient person'];
        }

        try {
            $certificate_id = $this->db->insert('certificates', [
                'certificate_number' => $certificate_number,
                'certificate_type' => ucfirst($type),
                'record_id' => $id,
                'issue_date' => date('Y-m-d'),
                'issued_by' => $user_id,
                'issued_to' => $issued_to,
                'status' => 'Issued',
            ]);

            if (!$certificate_id) {
                // Log detailed error information
                error_log("Certificate generation failed for $type record #$id");
                return ['error' => 'Failed to generate certificate - Database error'];
            }

            // Log certificate generation
            $log_message = "Certificate generated: $certificate_number for $type record #$id";
            log_activity($log_message, 'certificate', $certificate_id);

            // Log detailed success information
            error_log("Certificate successfully generated: ID: $certificate_id, Number: $certificate_number, Type: $type, Record: $id");
        } catch (Exception $e) {
            // Log exception details
            error_log("Exception during certificate generation: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
            return ['error' => 'Failed to generate certificate - System error: ' . $e->getMessage()];
        }

        // Return certificate data
        return [
            'certificate_id' => $certificate_id,
            'certificate_number' => $certificate_number,
            'certificate_type' => ucfirst($type),
            'record_id' => $id,
            'issued_date' => date('Y-m-d H:i:s'),
            'issued_by' => $user_id,
            'status' => 'issued'
        ];
    }

    /**
     * Get certificate data by ID
     *
     * @param int $certificate_id Certificate ID
     * @return array Certificate data or error
     */
    public function getCertificate($certificate_id) {
        // Validate certificate ID
        if (!is_numeric($certificate_id) || $certificate_id <= 0) {
            return ['error' => 'Invalid certificate ID'];
        }

        // Get certificate record
        $sql = "SELECT c.*,
                       u.username as issued_by_username,
                       CONCAT(u.fname, ' ', u.lname) as issued_by_name
                FROM certificates c
                LEFT JOIN account u ON c.issued_by = u.account_id
                WHERE c.certificate_id = ?";

        $certificate = $this->db->getRecord($sql, [$certificate_id]);

        if (!$certificate) {
            return ['error' => 'Certificate not found'];
        }

        // Get record data based on certificate type (canonical PK), then
        // enrich it with the person names the renderers expect (child_*,
        // father_*/mother_*, deceased_*, groom_*/bride_*, husband_*/wife_*).
        // Raw record rows carry only person ids, so the renderers printed
        // empty names before this fix.
        $record_table = strtolower($certificate['certificate_type']) . '_records';
        $pk_map = ['birth' => 'birth_id', 'death' => 'death_id',
                   'marriage' => 'marriage_id', 'divorce' => 'divorce_id'];
        $pk = $pk_map[strtolower($certificate['certificate_type'])] ?? 'birth_id';
        $sql = "SELECT * FROM $record_table WHERE $pk = ?";
        $record = $this->db->getRecord($sql, [$certificate['record_id']]);

        if (!$record) {
            return ['error' => 'Associated record not found'];
        }

        $person = function ($pid) {
            $blank = ['first_name' => '', 'middle_name' => '', 'last_name' => '',
                      'gender' => '', 'date_of_birth' => null, 'nationality' => ''];
            if (!$pid) return $blank;
            $r = $this->db->getRecord("SELECT first_name, middle_name, last_name, gender, date_of_birth, nationality FROM persons WHERE person_id = ?", [$pid]);
            return $r ?: $blank;
        };
        $ctype = strtolower($certificate['certificate_type']);
        if ($ctype === 'birth') {
            $c = $person($record['child_id'] ?? null);
            $f = $person($record['father_id'] ?? null);
            $m = $person($record['mother_id'] ?? null);
            $record['child_fname'] = $c['first_name']; $record['child_mname'] = $c['middle_name']; $record['child_lname'] = $c['last_name'];
            $record['gender'] = $c['gender'];
            $record['father_fname'] = $f['first_name']; $record['father_lname'] = $f['last_name'];
            $record['mother_fname'] = $m['first_name']; $record['mother_lname'] = $m['last_name'];
        } elseif ($ctype === 'death') {
            $d = $person($record['person_id'] ?? null);
            $record['deceased_fname'] = $d['first_name']; $record['deceased_mname'] = $d['middle_name']; $record['deceased_lname'] = $d['last_name'];
            $record['gender'] = $d['gender'];
            $record['age_at_death'] = ($d['date_of_birth'] && ($record['date_of_death'] ?? null))
                ? (int) floor((strtotime($record['date_of_death']) - strtotime($d['date_of_birth'])) / 31557600) : '';
        } elseif ($ctype === 'marriage') {
            $h = $person($record['husband_id'] ?? null);
            $w = $person($record['wife_id'] ?? null);
            $record['groom_fname'] = $h['first_name']; $record['groom_mname'] = $h['middle_name']; $record['groom_lname'] = $h['last_name'];
            $record['bride_fname'] = $w['first_name']; $record['bride_mname'] = $w['middle_name']; $record['bride_lname'] = $w['last_name'];
            $record['husband_fname'] = $h['first_name']; $record['husband_mname'] = $h['middle_name']; $record['husband_lname'] = $h['last_name'];
            $record['wife_fname'] = $w['first_name']; $record['wife_mname'] = $w['middle_name']; $record['wife_lname'] = $w['last_name'];
        } elseif ($ctype === 'divorce') {
            $h = $person($record['husband_id'] ?? null);
            $w = $person($record['wife_id'] ?? null);
            $record['husband_fname'] = $h['first_name']; $record['husband_mname'] = $h['middle_name']; $record['husband_lname'] = $h['last_name'];
            $record['wife_fname'] = $w['first_name']; $record['wife_mname'] = $w['middle_name']; $record['wife_lname'] = $w['last_name'];
            $record['grounds_for_divorce'] = $record['reason_for_divorce'] ?? '';
            $record['place_of_divorce'] = $record['place_of_divorce'] ?? '';
            $mr = $this->db->getRecord("SELECT date_of_marriage FROM marriage_records WHERE marriage_id = ?", [$record['marriage_id'] ?? 0]);
            $record['date_of_marriage'] = $mr['date_of_marriage'] ?? '';
        }

        // Combine certificate and record data
        $certificate['record'] = $record;
        $certificate['issued_date'] = $certificate['issue_date'] ?? null; // renderer key

        return $certificate;
    }

    /**
     * Render certificate as HTML
     *
     * @param array $certificate_data Certificate data
     * @return string HTML content
     */
    public function renderCertificate($certificate_data) {
        if (!is_array($certificate_data) || empty($certificate_data)) {
            return '<div class="alert alert-danger">Invalid certificate data</div>';
        }

        if (isset($certificate_data['error'])) {
            return '<div class="alert alert-danger">' . htmlspecialchars($certificate_data['error']) . '</div>';
        }

        // Get certificate type and record
        $type = strtolower($certificate_data['certificate_type']);
        $record = $certificate_data['record'];

        // Start building HTML
        $html = '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>' . htmlspecialchars($certificate_data['certificate_type']) . ' Certificate</title>
            <style>
                body {
                    font-family: "Times New Roman", Times, serif;
                    margin: 0;
                    padding: 0;
                    background-color: #f9f9f9;
                }
                .certificate-container {
                    width: 800px;
                    margin: 20px auto;
                    padding: 20px;
                    background-color: #fff;
                    border: 2px solid #000;
                    box-shadow: 0 0 10px rgba(0,0,0,0.1);
                    position: relative;
                }
                .certificate-header {
                    text-align: center;
                    margin-bottom: 20px;
                    border-bottom: 2px solid #000;
                    padding-bottom: 10px;
                }
                .certificate-title {
                    font-size: 24px;
                    font-weight: bold;
                    margin: 10px 0;
                }
                .certificate-subtitle {
                    font-size: 18px;
                    margin: 5px 0;
                }
                .certificate-body {
                    margin: 20px 0;
                }
                .certificate-field {
                    margin: 10px 0;
                }
                .certificate-field-label {
                    font-weight: bold;
                }
                .certificate-footer {
                    margin-top: 30px;
                    text-align: center;
                    border-top: 1px solid #000;
                    padding-top: 10px;
                }
                .certificate-seal {
                    position: absolute;
                    bottom: 70px;
                    left: 50px;
                    width: 100px;
                    height: 100px;
                    background-image: url("images/seal.png");
                    background-size: contain;
                    background-repeat: no-repeat;
                    opacity: 0.7;
                }
                .certificate-signature {
                    margin-top: 50px;
                    text-align: right;
                    padding-right: 50px;
                }
                .certificate-number {
                    position: absolute;
                    top: 10px;
                    right: 10px;
                    font-size: 12px;
                }
                .certificate-date {
                    position: absolute;
                    bottom: 10px;
                    right: 10px;
                    font-size: 12px;
                }
                .certificate-watermark {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%) rotate(-45deg);
                    font-size: 100px;
                    color: rgba(0,0,0,0.05);
                    z-index: 0;
                    white-space: nowrap;
                }
                @media print {
                    body {
                        background-color: #fff;
                    }
                    .certificate-container {
                        box-shadow: none;
                        margin: 0;
                        border: none;
                    }
                    .no-print {
                        display: none;
                    }
                }
            </style>
        </head>
        <body>';

        // Add back button for browser view
        $html .= '<div class="no-print" style="text-align: center; margin: 20px;">
            <button onclick="window.print();" style="padding: 10px 20px; background-color: #4CAF50; color: white; border: none; cursor: pointer; margin-right: 10px;">Print Certificate</button>
            <button onclick="window.history.back();" style="padding: 10px 20px; background-color: #f44336; color: white; border: none; cursor: pointer;">Back</button>
        </div>';

        // Certificate container
        $html .= '<div class="certificate-container">';

        // Certificate number and date
        $html .= '<div class="certificate-number">Certificate No: ' . htmlspecialchars($certificate_data['certificate_number']) . '</div>';
        $html .= '<div class="certificate-date">Issued: ' . date('F j, Y', strtotime($certificate_data['issued_date'])) . '</div>';

        // Watermark
        $html .= '<div class="certificate-watermark">' . SYSTEM_NAME . '</div>';

        // Header
        $html .= '<div class="certificate-header">';
        $html .= '<div class="certificate-title">' . SYSTEM_NAME . '</div>';
        $html .= '<div class="certificate-subtitle">' . htmlspecialchars($certificate_data['certificate_type']) . ' Certificate</div>';
        $html .= '</div>';

        // Body - different for each certificate type
        $html .= '<div class="certificate-body">';

        switch ($type) {
            case 'birth':
                $html .= $this->renderBirthCertificate($record);
                break;
            case 'death':
                $html .= $this->renderDeathCertificate($record);
                break;
            case 'marriage':
                $html .= $this->renderMarriageCertificate($record);
                break;
            case 'divorce':
                $html .= $this->renderDivorceCertificate($record);
                break;
            default:
                $html .= '<div class="alert alert-danger">Unknown certificate type</div>';
        }

        $html .= '</div>';

        // Footer
        $html .= '<div class="certificate-seal"></div>';
        $html .= '<div class="certificate-signature">';
        $html .= '<div>____________________________</div>';
        $html .= '<div>' . htmlspecialchars($certificate_data['issued_by_name']) . '</div>';
        $html .= '<div>Authorized Official</div>';
        $html .= '</div>';

        $html .= '<div class="certificate-footer">';
        $html .= 'This certificate is issued in accordance with the Civil and Vital Event Registration System.';
        $html .= '</div>';

        $html .= '</div>'; // End certificate-container

        $html .= '</body></html>';

        return $html;
    }

    /**
     * Generate a unique certificate number
     *
     * @param string $type Certificate type
     * @return string Certificate number
     */
    private function generateCertificateNumber($type) {
        $prefix = strtoupper(substr($type, 0, 1));
        $year = date('Y');
        $random = mt_rand(10000, 99999);

        return $prefix . '-' . $year . '-' . $random;
    }

    /**
     * Render birth certificate content
     *
     * @param array $record Birth record data
     * @return string HTML content
     */
    private function renderBirthCertificate($record) {
        $html = '';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Child\'s Full Name:</span> ';
        $html .= htmlspecialchars($record['child_fname'] . ' ' . $record['child_mname'] . ' ' . $record['child_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Date of Birth:</span> ';
        $html .= date('F j, Y', strtotime($record['date_of_birth']));
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Place of Birth:</span> ';
        $html .= htmlspecialchars($record['place_of_birth']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Gender:</span> ';
        $html .= htmlspecialchars($record['gender']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Father\'s Name:</span> ';
        $html .= htmlspecialchars($record['father_fname'] . ' ' . $record['father_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Mother\'s Name:</span> ';
        $html .= htmlspecialchars($record['mother_fname'] . ' ' . $record['mother_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Number:</span> ';
        $html .= htmlspecialchars($record['registration_number']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Date:</span> ';
        $html .= date('F j, Y', strtotime($record['registration_date']));
        $html .= '</div>';

        return $html;
    }

    /**
     * Render death certificate content
     *
     * @param array $record Death record data
     * @return string HTML content
     */
    private function renderDeathCertificate($record) {
        $html = '';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Full Name of Deceased:</span> ';
        $html .= htmlspecialchars($record['deceased_fname'] . ' ' . $record['deceased_mname'] . ' ' . $record['deceased_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Date of Death:</span> ';
        $html .= date('F j, Y', strtotime($record['date_of_death']));
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Place of Death:</span> ';
        $html .= htmlspecialchars($record['place_of_death']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Gender:</span> ';
        $html .= htmlspecialchars($record['gender']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Age at Death:</span> ';
        $html .= htmlspecialchars($record['age_at_death']) . ' years';
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Cause of Death:</span> ';
        $html .= htmlspecialchars($record['cause_of_death']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Number:</span> ';
        $html .= htmlspecialchars($record['registration_number']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Date:</span> ';
        $html .= date('F j, Y', strtotime($record['registration_date']));
        $html .= '</div>';

        return $html;
    }

    /**
     * Render marriage certificate content
     *
     * @param array $record Marriage record data
     * @return string HTML content
     */
    private function renderMarriageCertificate($record) {
        $html = '';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Groom\'s Full Name:</span> ';
        $html .= htmlspecialchars($record['groom_fname'] . ' ' . $record['groom_mname'] . ' ' . $record['groom_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Bride\'s Full Name:</span> ';
        $html .= htmlspecialchars($record['bride_fname'] . ' ' . $record['bride_mname'] . ' ' . $record['bride_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Date of Marriage:</span> ';
        $html .= date('F j, Y', strtotime($record['date_of_marriage']));
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Place of Marriage:</span> ';
        $html .= htmlspecialchars($record['place_of_marriage']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Witness 1:</span> ';
        $html .= htmlspecialchars($record['witness1_name']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Witness 2:</span> ';
        $html .= htmlspecialchars($record['witness2_name']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Number:</span> ';
        $html .= htmlspecialchars($record['registration_number']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Date:</span> ';
        $html .= date('F j, Y', strtotime($record['registration_date']));
        $html .= '</div>';

        return $html;
    }

    /**
     * Render divorce certificate content
     *
     * @param array $record Divorce record data
     * @return string HTML content
     */
    private function renderDivorceCertificate($record) {
        $html = '';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Husband\'s Full Name:</span> ';
        $html .= htmlspecialchars($record['husband_fname'] . ' ' . $record['husband_mname'] . ' ' . $record['husband_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Wife\'s Full Name:</span> ';
        $html .= htmlspecialchars($record['wife_fname'] . ' ' . $record['wife_mname'] . ' ' . $record['wife_lname']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Date of Marriage:</span> ';
        $html .= date('F j, Y', strtotime($record['date_of_marriage']));
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Date of Divorce:</span> ';
        $html .= date('F j, Y', strtotime($record['date_of_divorce']));
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Place of Divorce:</span> ';
        $html .= htmlspecialchars($record['place_of_divorce']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Grounds for Divorce:</span> ';
        $html .= htmlspecialchars($record['grounds_for_divorce']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Number:</span> ';
        $html .= htmlspecialchars($record['registration_number']);
        $html .= '</div>';

        $html .= '<div class="certificate-field">';
        $html .= '<span class="certificate-field-label">Registration Date:</span> ';
        $html .= date('F j, Y', strtotime($record['registration_date']));
        $html .= '</div>';

        return $html;
    }
}
