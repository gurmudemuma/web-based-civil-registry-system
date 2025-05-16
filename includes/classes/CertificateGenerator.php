<?php
/**
 * Certificate Generator Class
 * 
 * This class handles the generation of certificates for birth, death, marriage, and divorce records.
 */
class CertificateGenerator {
    private $db;
    private $session;
    private $security;
    
    /**
     * Constructor
     * 
     * @param Database $db Database connection
     * @param SessionManager $session Session manager
     * @param Security $security Security manager
     */
    public function __construct($db, $session, $security) {
        $this->db = $db;
        $this->session = $session;
        $this->security = $security;
    }
    
    /**
     * Generate a certificate
     * 
     * @param string $type Certificate type (birth, death, marriage, divorce)
     * @param int $record_id Record ID
     * @param int $issued_to Person ID of the certificate recipient
     * @return array Certificate data or error message
     */
    public function generateCertificate($type, $record_id, $issued_to = null) {
        // Validate certificate type
        $valid_types = ['birth', 'death', 'marriage', 'divorce'];
        if (!in_array(strtolower($type), $valid_types)) {
            return ['error' => 'Invalid certificate type'];
        }
        
        // Check if user is logged in
        if (!$this->session->isLoggedIn()) {
            return ['error' => 'You must be logged in to generate certificates'];
        }
        
        // Check if user has permission to generate certificates
        if (!$this->hasPermission($type)) {
            return ['error' => 'You do not have permission to generate this certificate'];
        }
        
        // Get record data
        $record = $this->getRecordData($type, $record_id);
        if (isset($record['error'])) {
            return $record;
        }
        
        // Check if record is approved
        if ($record['status'] !== 'Approved') {
            return ['error' => 'Cannot generate certificate for a record that is not approved'];
        }
        
        // Determine the person to issue the certificate to if not specified
        if ($issued_to === null) {
            $issued_to = $this->determineRecipient($type, $record);
        }
        
        // Generate certificate number
        $certificate_number = $this->generateCertificateNumber($type);
        
        // Set issue date and expiry date
        $issue_date = date('Y-m-d');
        $expiry_date = date('Y-m-d', strtotime('+5 years')); // Certificates valid for 5 years
        
        // Save certificate to database
        $certificate_id = $this->saveCertificate($type, $record_id, $certificate_number, $issue_date, $expiry_date, $issued_to);
        if (!$certificate_id) {
            return ['error' => 'Failed to save certificate'];
        }
        
        // Log the activity
        $this->security->logUserActivity(
            $this->session->getUserId(),
            'certificate_generated',
            "Generated $type certificate #$certificate_number for record #$record_id"
        );
        
        // Return certificate data
        return [
            'certificate_id' => $certificate_id,
            'certificate_number' => $certificate_number,
            'certificate_type' => ucfirst($type),
            'issue_date' => $issue_date,
            'expiry_date' => $expiry_date,
            'record' => $record
        ];
    }
    
    /**
     * Check if user has permission to generate certificates
     * 
     * @param string $type Certificate type
     * @return bool True if user has permission, false otherwise
     */
    private function hasPermission($type) {
        $user_type = $this->session->getUserType();
        
        // Admins can generate all certificates
        if ($user_type === 'admin') {
            return true;
        }
        
        // Town admins can generate certificates for their town
        if ($user_type === 'town_admin') {
            return true;
        }
        
        // Kebele admins can generate certificates for their kebele
        if ($user_type === 'kebele_admin') {
            return true;
        }
        
        // Residents cannot generate certificates
        return false;
    }
    
    /**
     * Get record data
     * 
     * @param string $type Certificate type
     * @param int $record_id Record ID
     * @return array Record data or error message
     */
    private function getRecordData($type, $record_id) {
        $table = '';
        $id_field = '';
        
        switch (strtolower($type)) {
            case 'birth':
                $table = 'birth_records';
                $id_field = 'birth_id';
                break;
            case 'death':
                $table = 'death_records';
                $id_field = 'death_id';
                break;
            case 'marriage':
                $table = 'marriage_records';
                $id_field = 'marriage_id';
                break;
            case 'divorce':
                $table = 'divorce_records';
                $id_field = 'divorce_id';
                break;
        }
        
        // Get record data
        $sql = "SELECT * FROM $table WHERE $id_field = ?";
        $record = $this->db->getRecord($sql, [$record_id]);
        
        if (!$record) {
            return ['error' => "Record not found"];
        }
        
        // Get additional data based on record type
        switch (strtolower($type)) {
            case 'birth':
                // Get child data
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $child = $this->db->getRecord($sql, [$record['child_id']]);
                
                // Get father data if available
                $father = null;
                if (!empty($record['father_id'])) {
                    $sql = "SELECT * FROM persons WHERE person_id = ?";
                    $father = $this->db->getRecord($sql, [$record['father_id']]);
                }
                
                // Get mother data if available
                $mother = null;
                if (!empty($record['mother_id'])) {
                    $sql = "SELECT * FROM persons WHERE person_id = ?";
                    $mother = $this->db->getRecord($sql, [$record['mother_id']]);
                }
                
                $record['child'] = $child;
                $record['father'] = $father;
                $record['mother'] = $mother;
                break;
                
            case 'death':
                // Get deceased person data
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $person = $this->db->getRecord($sql, [$record['person_id']]);
                $record['person'] = $person;
                break;
                
            case 'marriage':
                // Get husband data
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $husband = $this->db->getRecord($sql, [$record['husband_id']]);
                
                // Get wife data
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $wife = $this->db->getRecord($sql, [$record['wife_id']]);
                
                $record['husband'] = $husband;
                $record['wife'] = $wife;
                break;
                
            case 'divorce':
                // Get husband data
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $husband = $this->db->getRecord($sql, [$record['husband_id']]);
                
                // Get wife data
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $wife = $this->db->getRecord($sql, [$record['wife_id']]);
                
                // Get marriage data if available
                $marriage = null;
                if (!empty($record['marriage_id'])) {
                    $sql = "SELECT * FROM marriage_records WHERE marriage_id = ?";
                    $marriage = $this->db->getRecord($sql, [$record['marriage_id']]);
                }
                
                $record['husband'] = $husband;
                $record['wife'] = $wife;
                $record['marriage'] = $marriage;
                break;
        }
        
        // Get town and kebele data
        if (!empty($record['town_id'])) {
            $sql = "SELECT * FROM towns WHERE town_id = ?";
            $town = $this->db->getRecord($sql, [$record['town_id']]);
            $record['town'] = $town;
        }
        
        if (!empty($record['kebele_id'])) {
            $sql = "SELECT * FROM kebeles WHERE kebele_id = ?";
            $kebele = $this->db->getRecord($sql, [$record['kebele_id']]);
            $record['kebele'] = $kebele;
        }
        
        return $record;
    }
    
    /**
     * Determine the recipient of the certificate
     * 
     * @param string $type Certificate type
     * @param array $record Record data
     * @return int Person ID of the recipient
     */
    private function determineRecipient($type, $record) {
        switch (strtolower($type)) {
            case 'birth':
                return $record['child_id'];
            case 'death':
                return $record['person_id'];
            case 'marriage':
                // Default to husband, but could be either spouse
                return $record['husband_id'];
            case 'divorce':
                // Default to husband, but could be either spouse
                return $record['husband_id'];
            default:
                return null;
        }
    }
    
    /**
     * Generate a unique certificate number
     * 
     * @param string $type Certificate type
     * @return string Certificate number
     */
    private function generateCertificateNumber($type) {
        $prefix = '';
        
        switch (strtolower($type)) {
            case 'birth':
                $prefix = 'B';
                break;
            case 'death':
                $prefix = 'D';
                break;
            case 'marriage':
                $prefix = 'M';
                break;
            case 'divorce':
                $prefix = 'V';
                break;
        }
        
        $year = date('Y');
        $random = mt_rand(10000, 99999);
        
        return $prefix . $year . '-' . $random;
    }
    
    /**
     * Save certificate to database
     * 
     * @param string $type Certificate type
     * @param int $record_id Record ID
     * @param string $certificate_number Certificate number
     * @param string $issue_date Issue date
     * @param string $expiry_date Expiry date
     * @param int $issued_to Person ID of the recipient
     * @return int|bool Certificate ID or false on failure
     */
    private function saveCertificate($type, $record_id, $certificate_number, $issue_date, $expiry_date, $issued_to) {
        $data = [
            'certificate_type' => ucfirst($type),
            'record_id' => $record_id,
            'certificate_number' => $certificate_number,
            'issue_date' => $issue_date,
            'expiry_date' => $expiry_date,
            'issued_by' => $this->session->getUserId(),
            'issued_to' => $issued_to,
            'status' => 'Issued'
        ];
        
        return $this->db->insert('certificates', $data);
    }
    
    /**
     * Get certificate data
     * 
     * @param int $certificate_id Certificate ID
     * @return array Certificate data or error message
     */
    public function getCertificate($certificate_id) {
        // Get certificate data
        $sql = "SELECT * FROM certificates WHERE certificate_id = ?";
        $certificate = $this->db->getRecord($sql, [$certificate_id]);
        
        if (!$certificate) {
            return ['error' => 'Certificate not found'];
        }
        
        // Get record data
        $record = $this->getRecordData(strtolower($certificate['certificate_type']), $certificate['record_id']);
        if (isset($record['error'])) {
            return $record;
        }
        
        // Return certificate data
        return [
            'certificate' => $certificate,
            'record' => $record
        ];
    }
    
    /**
     * Render certificate HTML
     * 
     * @param array $certificate_data Certificate data
     * @return string Certificate HTML
     */
    public function renderCertificate($certificate_data) {
        // Extract certificate data
        $certificate = $certificate_data['certificate'] ?? null;
        $record = $certificate_data['record'] ?? null;
        
        if (!$certificate || !$record) {
            return '<div class="alert alert-danger">Invalid certificate data</div>';
        }
        
        // Load certificate template
        $template_file = 'certificates/templates/' . strtolower($certificate['certificate_type']) . '_template.php';
        
        if (!file_exists($template_file)) {
            return '<div class="alert alert-danger">Certificate template not found</div>';
        }
        
        // Start output buffering
        ob_start();
        
        // Include template
        include $template_file;
        
        // Get output
        $html = ob_get_clean();
        
        return $html;
    }
}
