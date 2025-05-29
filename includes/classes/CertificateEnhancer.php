<?php
/**
 * Certificate Enhancer Class
 * 
 * This class provides methods for enhancing certificates with digital signatures and QR codes.
 */

class CertificateEnhancer {
    private $db;
    private $privateKeyPath;
    private $publicKeyPath;
    
    /**
     * Constructor
     * 
     * @param object $db Database connection object
     */
    public function __construct($db) {
        $this->db = $db;
        
        // Set default key paths
        $this->privateKeyPath = dirname(dirname(__DIR__)) . '/keys/private.key';
        $this->publicKeyPath = dirname(dirname(__DIR__)) . '/keys/public.key';
        
        // Create keys directory if it doesn't exist
        $keysDir = dirname($this->privateKeyPath);
        if (!file_exists($keysDir)) {
            mkdir($keysDir, 0700, true);
        }
        
        // Generate keys if they don't exist
        if (!file_exists($this->privateKeyPath) || !file_exists($this->publicKeyPath)) {
            $this->generateKeys();
        }
    }
    
    /**
     * Generate RSA key pair
     * 
     * @return bool True on success, false on failure
     */
    public function generateKeys() {
        try {
            // Generate private and public key
            $config = [
                "digest_alg" => "sha256",
                "private_key_bits" => 2048,
                "private_key_type" => OPENSSL_KEYTYPE_RSA,
            ];
            
            // Create the private and public key
            $res = openssl_pkey_new($config);
            
            // Extract the private key
            openssl_pkey_export($res, $privateKey);
            
            // Extract the public key
            $publicKey = openssl_pkey_get_details($res);
            $publicKey = $publicKey["key"];
            
            // Save the keys to files
            file_put_contents($this->privateKeyPath, $privateKey);
            file_put_contents($this->publicKeyPath, $publicKey);
            
            // Set permissions
            chmod($this->privateKeyPath, 0600);
            chmod($this->publicKeyPath, 0644);
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to generate keys: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Sign certificate data
     * 
     * @param array $certificateData Certificate data to sign
     * @return string|bool Signature or false on failure
     */
    public function signCertificate($certificateData) {
        try {
            // Load private key
            $privateKey = file_get_contents($this->privateKeyPath);
            
            // Create data string to sign
            $dataToSign = json_encode($certificateData);
            
            // Create signature
            $signature = '';
            openssl_sign($dataToSign, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            
            // Return base64 encoded signature
            return base64_encode($signature);
        } catch (Exception $e) {
            error_log("Failed to sign certificate: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verify certificate signature
     * 
     * @param array $certificateData Certificate data to verify
     * @param string $signature Signature to verify
     * @return bool True if signature is valid
     */
    public function verifyCertificate($certificateData, $signature) {
        try {
            // Load public key
            $publicKey = file_get_contents($this->publicKeyPath);
            
            // Create data string to verify
            $dataToVerify = json_encode($certificateData);
            
            // Decode signature
            $signature = base64_decode($signature);
            
            // Verify signature
            $result = openssl_verify($dataToVerify, $signature, $publicKey, OPENSSL_ALGO_SHA256);
            
            return $result === 1;
        } catch (Exception $e) {
            error_log("Failed to verify certificate: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate QR code for certificate verification
     * 
     * @param string $certificateId Certificate ID
     * @param string $signature Certificate signature
     * @return string QR code data URI
     */
    public function generateQRCode($certificateId, $signature) {
        // Check if QR code library is available
        if (!class_exists('QRcode')) {
            // Include phpqrcode library
            require_once dirname(dirname(__DIR__)) . '/vendor/phpqrcode/qrlib.php';
        }
        
        // If library is still not available, return placeholder
        if (!class_exists('QRcode')) {
            return $this->getPlaceholderQRCode();
        }
        
        try {
            // Create verification URL
            $verificationUrl = get_base_url() . '/verify_certificate.php?id=' . urlencode($certificateId) . '&sig=' . urlencode($signature);
            
            // Generate QR code
            ob_start();
            QRcode::png($verificationUrl, null, QR_ECLEVEL_L, 4, 2);
            $qrCodeData = ob_get_clean();
            
            // Return data URI
            return 'data:image/png;base64,' . base64_encode($qrCodeData);
        } catch (Exception $e) {
            error_log("Failed to generate QR code: " . $e->getMessage());
            return $this->getPlaceholderQRCode();
        }
    }
    
    /**
     * Get placeholder QR code
     * 
     * @return string Placeholder QR code data URI
     */
    private function getPlaceholderQRCode() {
        // Return a simple placeholder image
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAGQAAABkCAYAAABw4pVUAAAABmJLR0QA/wD/AP+gvaeTAAAAB3RJTUUH4QgLDTYIZrU+CQAAABl0RVh0Q29tbWVudABDcmVhdGVkIHdpdGggR0lNUFeBDhcAAAGHSURBVHja7d3BjsIwDIVhQ8T7vyJiYFjQSm3TJrGdWN85c+Xq+6WdTjM1TQAAAAAAAAAAAAAAAAAAAMBfubn3D7her9/8+WVZzJ8Fkj0kNUjkkDQgkUNSgEQOSQESNSR2SPSQmCFZhMQKySYkRkh2IdFBKoTEBKkUEg2kYkgUkMohq4OcIWR1kLOErAxyppDVQM4WsgLImUNmBzl7yMwgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDiJkchAhk4MImRxEyOQgQiYHETI5iJDJQYRMDgIAAAAAAAAAAAAAAAAAAADwcR/heCJ21HwEjAAAAABJRU5ErkJggg==';
    }
    
    /**
     * Add digital signature and QR code to certificate
     * 
     * @param int $certificateId Certificate ID
     * @param array $certificateData Certificate data
     * @return array Certificate data with signature and QR code
     */
    public function enhanceCertificate($certificateId, $certificateData) {
        // Sign certificate
        $signature = $this->signCertificate($certificateData);
        
        // Generate QR code
        $qrCode = $this->generateQRCode($certificateId, $signature);
        
        // Add signature and QR code to certificate data
        $certificateData['signature'] = $signature;
        $certificateData['qr_code'] = $qrCode;
        $certificateData['verification_url'] = get_base_url() . '/verify_certificate.php?id=' . urlencode($certificateId) . '&sig=' . urlencode($signature);
        
        // Update certificate in database
        try {
            $this->db->update('certificates', [
                'signature' => $signature,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'certificate_id = ?', [$certificateId]);
        } catch (Exception $e) {
            error_log("Failed to update certificate: " . $e->getMessage());
        }
        
        return $certificateData;
    }
    
    /**
     * Verify certificate by ID and signature
     * 
     * @param int $certificateId Certificate ID
     * @param string $signature Certificate signature
     * @return array|bool Certificate data if valid, false otherwise
     */
    public function verifyCertificateById($certificateId, $signature) {
        try {
            // Get certificate data from database
            $sql = "SELECT * FROM certificates WHERE certificate_id = ?";
            $certificate = $this->db->getRecord($sql, [$certificateId]);
            
            if (!$certificate) {
                return false;
            }
            
            // Get certificate details based on type
            $recordId = $certificate['record_id'];
            $recordType = $certificate['record_type'];
            
            $recordData = null;
            switch ($recordType) {
                case 'birth':
                    $sql = "SELECT * FROM birth_records WHERE birth_id = ?";
                    $recordData = $this->db->getRecord($sql, [$recordId]);
                    break;
                case 'death':
                    $sql = "SELECT * FROM death_records WHERE death_id = ?";
                    $recordData = $this->db->getRecord($sql, [$recordId]);
                    break;
                case 'marriage':
                    $sql = "SELECT * FROM marriage_records WHERE marriage_id = ?";
                    $recordData = $this->db->getRecord($sql, [$recordId]);
                    break;
                case 'divorce':
                    $sql = "SELECT * FROM divorce_records WHERE divorce_id = ?";
                    $recordData = $this->db->getRecord($sql, [$recordId]);
                    break;
                default:
                    return false;
            }
            
            if (!$recordData) {
                return false;
            }
            
            // Create certificate data for verification
            $certificateData = [
                'certificate_id' => $certificate['certificate_id'],
                'record_id' => $certificate['record_id'],
                'record_type' => $certificate['record_type'],
                'issue_date' => $certificate['issue_date'],
                'record_data' => $recordData
            ];
            
            // Verify signature
            if ($this->verifyCertificate($certificateData, $signature)) {
                return [
                    'certificate' => $certificate,
                    'record_data' => $recordData,
                    'is_valid' => true
                ];
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Failed to verify certificate: " . $e->getMessage());
            return false;
        }
    }
}
?>