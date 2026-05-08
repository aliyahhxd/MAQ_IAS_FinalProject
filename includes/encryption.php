<?php
// includes/encryption.php — Complete Encryption/Hashing System

class Crypto {
    // Encryption key - should be stored in environment variable in production
    private static $encryptionKey = 'maq_secure_encryption_key_2024';
    
    // ============================================================
    // PASSWORD HASHING (for passwords and security answers)
    // ============================================================
    public static function hash($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    public static function verify($password, $hash) {
        return password_verify($password, $hash);
    }
    
    // ============================================================
    // DATA ENCRYPTION (for address, contact_number, birthdate)
    // ============================================================
    public static function encrypt($plaintext) {
        if (empty($plaintext)) {
            return '';
        }
        
        // Use openssl_encrypt for AES-256-CBC encryption
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('AES-256-CBC'));
        $encrypted = openssl_encrypt(
            $plaintext,
            'AES-256-CBC',
            hash('sha256', self::$encryptionKey, true),
            0,
            $iv
        );
        
        // Return IV + encrypted data (both base64 encoded)
        return base64_encode($iv . $encrypted);
    }
    
    public static function decrypt($ciphertext) {
        if (empty($ciphertext)) {
            return '';
        }
        
        try {
            $data = base64_decode($ciphertext);
            $ivLength = openssl_cipher_iv_length('AES-256-CBC');
            $iv = substr($data, 0, $ivLength);
            $encrypted = substr($data, $ivLength);
            
            $decrypted = openssl_decrypt(
                $encrypted,
                'AES-256-CBC',
                hash('sha256', self::$encryptionKey, true),
                0,
                $iv
            );
            
            return $decrypted !== false ? $decrypted : '';
        } catch (Exception $e) {
            error_log('Decryption error: ' . $e->getMessage());
            return '';
        }
    }

    // Basic input sanitization for display/storage hygiene
    public static function sanitize($value) {
        if (is_array($value)) {
            return '';
        }
        $value = trim((string)$value);
        return strip_tags($value);
    }
}
?>