# Certificate Enhancements: Digital Signatures and QR Codes

This document provides an overview of the certificate enhancements implemented in the Civil and Vital Event Registration System, including digital signatures and QR codes for certificate verification.

## Overview

The certificate enhancement system adds two key security features to certificates:

1. **Digital Signatures**: Cryptographic signatures that verify the authenticity and integrity of certificates
2. **QR Codes**: Machine-readable codes that link to the certificate verification page

These enhancements make certificates more secure and easier to verify, reducing the risk of forgery and fraud.

## Components

### 1. CertificateEnhancer Class

The `CertificateEnhancer` class (`includes/classes/CertificateEnhancer.php`) provides methods for:

- Generating RSA key pairs for digital signatures
- Signing certificates with the private key
- Verifying certificate signatures with the public key
- Generating QR codes for certificate verification
- Enhancing certificates with signatures and QR codes
- Verifying certificates by ID and signature

### 2. Certificate Verification Page

The certificate verification page (`verify_certificate.php`) allows users to:

- Verify certificates by entering their ID and signature
- Scan QR codes on certificates for automatic verification
- View certificate details if verification is successful

## Implementation Details

### Digital Signatures

Digital signatures are implemented using RSA public-key cryptography:

1. A 2048-bit RSA key pair is generated when the system is first used
2. The private key is stored securely in the `keys` directory with restricted permissions
3. When a certificate is issued, its data is signed with the private key
4. The signature is stored in the database and included in the certificate
5. To verify a certificate, the signature is checked against the certificate data using the public key

This ensures that certificates cannot be forged or tampered with, as only the system with the private key can create valid signatures.

### QR Codes

QR codes are implemented using the phpqrcode library:

1. When a certificate is issued, a QR code is generated containing:
   - The certificate ID
   - The certificate signature
   - A URL to the verification page
2. The QR code is included in the certificate as a data URI
3. Users can scan the QR code with a smartphone to verify the certificate

This makes verification quick and easy, reducing the barrier to checking certificate authenticity.

## Security Considerations

The certificate enhancement system includes several security measures:

1. **Private Key Protection**: The private key is stored with restricted permissions (0600)
2. **Signature Algorithm**: SHA-256 is used for secure hashing
3. **Key Length**: 2048-bit RSA keys provide strong security
4. **Database Storage**: Signatures are stored in the database for reference
5. **Verification Page**: The verification page is accessible without authentication

## Usage

### Enhancing a Certificate

To enhance a certificate with a digital signature and QR code:

```php
// Get certificate data
$certificateData = [
    'certificate_id' => $certificate['certificate_id'],
    'record_id' => $certificate['record_id'],
    'record_type' => $certificate['record_type'],
    'issue_date' => $certificate['issue_date'],
    'record_data' => $recordData
];

// Enhance certificate
$enhancedCertificate = $certificate_enhancer->enhanceCertificate(
    $certificate['certificate_id'],
    $certificateData
);

// Use enhanced certificate data
$signature = $enhancedCertificate['signature'];
$qrCode = $enhancedCertificate['qr_code'];
$verificationUrl = $enhancedCertificate['verification_url'];
```

### Verifying a Certificate

To verify a certificate:

```php
// Verify certificate by ID and signature
$result = $certificate_enhancer->verifyCertificateById($certificateId, $signature);

if ($result) {
    $certificate = $result['certificate'];
    $recordData = $result['record_data'];
    $isValid = $result['is_valid'];
    
    // Certificate is valid
} else {
    // Certificate is invalid
}
```

## Integration with Certificate Generation

The certificate enhancement system is integrated with the existing certificate generation process:

1. When a certificate is generated, it is automatically enhanced with a digital signature and QR code
2. The enhanced certificate is then rendered with the signature and QR code displayed
3. The verification URL is included in the certificate for manual verification

## Browser Compatibility

The certificate enhancement system is compatible with all modern browsers:

- Chrome 49+
- Firefox 45+
- Safari 10+
- Edge 12+
- Opera 36+

## Future Enhancements

Potential future enhancements for the certificate system include:

1. **Blockchain Integration**: Store certificate hashes in a blockchain for additional verification
2. **Mobile App Verification**: Develop a mobile app for offline certificate verification
3. **Enhanced QR Codes**: Include more certificate data in QR codes for offline verification
4. **Certificate Revocation**: Implement a certificate revocation system
5. **Time-Stamping Authority**: Integrate with a trusted time-stamping authority

## Troubleshooting

If you encounter issues with the certificate enhancement system, check the following:

1. Ensure the `keys` directory exists and has the correct permissions
2. Verify that the private and public keys are present and valid
3. Check that the phpqrcode library is installed and accessible
4. Ensure the database has the necessary fields for storing signatures
5. Check the server logs for any errors related to certificate enhancement