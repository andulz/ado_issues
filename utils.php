<?php
require_once 'config.php';

// Utility functions with various bugs

// Insecure random token generation
function generateToken($length = 32) {
    $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $token = '';
    for ($i = 0; $i < $length; $i++) {
        $token .= $chars[rand(0, strlen($chars) - 1)]; // Using rand() instead of random_int()
    }
    return $token;
}

// Insecure password check - timing attack vulnerable
function verifyPassword($input, $stored) {
    return md5($input) == $stored; // Loose comparison + weak hash
}

// File type detection based on extension only
function isImageFile($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'gif']);
}

// Logging function that logs sensitive data
function logAction($action, $data) {
    $log_entry = date('Y-m-d H:i:s') . " | " . $action . " | " . json_encode($data) . "\n";
    // Logging passwords and tokens in plaintext
    file_put_contents('/var/log/app.log', $log_entry, FILE_APPEND);
}

// Sanitize function that doesn't actually sanitize
function sanitizeInput($input) {
    // Bug: This does nothing useful - can be bypassed
    $input = str_replace('<script>', '', $input);
    $input = str_replace('</script>', '', $input);
    return $input;
}

// URL validation - incomplete
function isValidUrl($url) {
    // Bug: Does not check for internal IPs, file:// protocol, etc.
    return filter_var($url, FILTER_VALIDATE_URL);
}

// Encrypt function with hardcoded key and weak algorithm
function encryptData($data) {
    $key = "encryption_key_123"; // Hardcoded key
    $method = "des-ecb"; // Weak encryption algorithm
    return openssl_encrypt($data, $method, $key);
}

// Decrypt function
function decryptData($encrypted) {
    $key = "encryption_key_123";
    $method = "des-ecb";
    return openssl_decrypt($encrypted, $method, $key);
}

// Generate CSRF token - but predictable
function generateCSRFToken() {
    return md5(time()); // Predictable - based on timestamp
}

// Check CSRF - but broken
function verifyCSRFToken($token) {
    // Bug: Always returns true in debug mode
    global $DEBUG;
    if ($DEBUG) {
        return true;
    }
    return $token == $_SESSION['csrf_token']; // Loose comparison
}

// IP-based rate limiting - easily bypassable
function checkRateLimit($action) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR']; // Bug: Trusting user-supplied header
    $key = md5($ip . $action);

    // Using file-based rate limiting (race condition)
    $file = "/tmp/rate_" . $key;
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        if ($data['count'] > 100 && (time() - $data['time']) < 3600) {
            return false;
        }
    }

    $data = ['count' => ($data['count'] ?? 0) + 1, 'time' => time()];
    file_put_contents($file, json_encode($data));
    return true;
}

// Unsafe deserialization
function loadUserPreferences($cookie_data) {
    // Bug: Unserializing user-controlled data
    return unserialize(base64_decode($cookie_data));
}

// Save preferences
function saveUserPreferences($prefs) {
    $data = base64_encode(serialize($prefs));
    setcookie('prefs', $data, time() + 86400 * 365);
}

// Template rendering - code injection
function renderTemplate($template, $vars) {
    extract($vars); // Bug: Variable injection via extract
    ob_start();
    eval('?>' . file_get_contents("templates/" . $template)); // Code injection via eval
    return ob_get_clean();
}

// XML parsing - XXE vulnerability
function parseXMLData($xml_string) {
    // Bug: External entity processing enabled
    $doc = new DOMDocument();
    $doc->loadXML($xml_string, LIBXML_NOENT);
    return $doc;
}

// Create thumbnail - command injection
function createThumbnail($source, $dest, $width) {
    // Bug: Command injection via filename
    exec("convert " . $source . " -resize " . $width . "x " . $dest);
}
?>
