<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Secret key
define('SECRET_KEY', 'mz7w++*1=}:dpyMba_*oyAKu-B1@m+!b8-i]AhaQGZ]MN)Enn7_6b?N9MrBw52j2J_dvUy_6+EsXHXDkxr*gV61VfT%+Nyxh_ed5CJ4ohq}5hM*y)_++g.%@Y7d#udT*4AM}32=g80h}#]uFay%AH)uR^iDFna*hstKzmmK4++~VqPwn-Nm>-RK1_}coeUJhv)5~aa]x');
define('VALID_LAUNCHER_HASH', '3cd4484502097ecc36286de50a68fd2e');

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$now = time();

// Request type
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'auth':
        // Launcher authentication
        $launcherHash = $_POST['launcher_hash'] ?? '';
        $timestamp = $_POST['timestamp'] ?? '';
        $signature = $_POST['signature'] ?? '';
        
        // Verify signature
        $expectedSig = hash_hmac('sha256', $launcherHash . $timestamp, SECRET_KEY);
        if (!hash_equals($expectedSig, $signature)) {
            http_response_code(401);
            die(json_encode(['error' => 'Invalid signature']));
        }
        
        // Verify timestamp (5 dakika geçerli)
        if (abs($now - intval($timestamp)) > 300) {
            http_response_code(401);
            die(json_encode(['error' => 'Timestamp expired']));
        }
        
        // Verify launcher hash
        if ($launcherHash !== VALID_LAUNCHER_HASH) {
            http_response_code(403);
            die(json_encode(['error' => 'Invalid launcher version']));
        }
        
        // Generate token (JVM için)
        $token = bin2hex(random_bytes(32));
        $tokenExpiry = $now + 60; // 1 dakika geçerli
        
        // Token'ı Vercel KV'ye kaydet (şimdilik basit)
        // Production'da Vercel KV veya Redis kullan
        
        echo json_encode([
            'success' => true,
            'token' => $token,
            'expiry' => $tokenExpiry
        ]);
        break;
        
    case 'verify':
        // JVM token verification
        $token = $_POST['token'] ?? '';
        $jvmHash = $_POST['jvm_hash'] ?? '';
        $signature = $_POST['signature'] ?? '';
        
        // Verify signature
        $expectedSig = hash_hmac('sha256', $token . $jvmHash, SECRET_KEY);
        if (!hash_equals($expectedSig, $signature)) {
            http_response_code(401);
            die(json_encode(['error' => 'Invalid signature']));
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'JVM authorized'
        ]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
?>
