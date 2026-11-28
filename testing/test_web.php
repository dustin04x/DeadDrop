<?php
// DEAD DROP Web Application Verification Suite

$descriptorspec = [
   0 => ["pipe", "r"],
   1 => ["pipe", "w"],
   2 => ["pipe", "w"]
];
$process = proc_open("php -S 127.0.0.1:8000 -t /web", $descriptorspec, $pipes);
usleep(400000); // 400ms wait

function get_headers_map($raw_headers) {
    $headers = [];
    foreach ($raw_headers as $line) {
        if (strpos($line, ":") !== false) {
            list($k, $v) = explode(":", $line, 2);
            $headers[strtolower(trim($k))] = trim($v);
        }
    }
    return $headers;
}

echo "=== 1. Testing index.php ===\n";
$html = file_get_contents("http://127.0.0.1:8000/index.php");
$hdrs = get_headers_map($http_response_header);
echo "Status: " . $http_response_header[0] . "\n";
echo "X-Powered-By: " . ($hdrs["x-powered-by"] ?? "MISSING") . "\n";
echo "X-Node-ID: " . ($hdrs["x-node-id"] ?? "MISSING") . "\n";
assert(strpos($html, "BLACKVAULT") !== false, "Branding missing");
assert(strpos($html, "/opt/backup/bv-backup-20240314.tar.gz") !== false, "Backup link lead missing");
assert(strpos($html, "d.miller") !== false, "Operator lead missing");
echo "[OK] index.php PASSED\n\n";

echo "=== 2. Testing upload.php (GET) ===\n";
$uploadHtml = file_get_contents("http://127.0.0.1:8000/upload.php");
assert(strpos($uploadHtml, "dropzone") !== false, "Dropzone missing");
assert(strpos($uploadHtml, "fileInput") !== false, "fileInput missing");
echo "[OK] upload.php GET PASSED\n\n";

echo "=== 3. Testing upload.php (POST - File Upload Vulnerability) ===\n";
$boundary = "---------------------------" . microtime(true);
$content = "<?php echo 'PWNED_SHELL_' . (100 + 37); ?>";
$postData = "--$boundary\r\n";
$postData .= "Content-Disposition: form-data; name=\"file\"; filename=\"exploit_check.php\"\r\n";
$postData .= "Content-Type: application/x-php\r\n\r\n";
$postData .= $content . "\r\n";
$postData .= "--$boundary--\r\n";

$context = stream_context_create([
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: multipart/form-data; boundary=$boundary\r\n",
        "content" => $postData
    ]
]);
$res = file_get_contents("http://127.0.0.1:8000/upload.php", false, $context);
assert(strpos($res, "File successfully ingested") !== false, "Upload confirmation missing");
assert(file_exists("/web/uploads/exploit_check.php"), "File not written to uploads directory");

// Execute the uploaded PHP file via web server
$shellExec = file_get_contents("http://127.0.0.1:8000/uploads/exploit_check.php");
echo "Executed shell output: $shellExec\n";
assert(trim($shellExec) === "PWNED_SHELL_137", "Shell execution failed!");
echo "[OK] Unrestricted File Upload & PHP Execution PASSED\n\n";

echo "=== 4. Testing upload.php (AJAX JSON upload) ===\n";
$postDataAjax = "--$boundary\r\n";
$postDataAjax .= "Content-Disposition: form-data; name=\"is_ajax\"\r\n\r\n1\r\n";
$postDataAjax .= "--$boundary\r\n";
$postDataAjax .= "Content-Disposition: form-data; name=\"file\"; filename=\"ajax_check.txt\"\r\n";
$postDataAjax .= "Content-Type: text/plain\r\n\r\n";
$postDataAjax .= "Ajax file payload\r\n";
$postDataAjax .= "--$boundary--\r\n";

$contextAjax = stream_context_create([
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: multipart/form-data; boundary=$boundary\r\n",
        "content" => $postDataAjax
    ]
]);
$jsonRes = file_get_contents("http://127.0.0.1:8000/upload.php", false, $contextAjax);
$parsed = json_decode($jsonRes, true);
assert($parsed["status"] === "success", "AJAX upload status not success");
assert($parsed["filepath"] === "uploads/ajax_check.txt", "Filepath mismatch");
echo "[OK] AJAX upload JSON response PASSED\n\n";

echo "=== 5. Testing login.php ===\n";
// Invalid credentials
$contextBadLogin = stream_context_create([
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/x-www-form-urlencoded\r\n",
        "content" => http_build_query(["username" => "admin", "password" => "wrongpass"])
    ]
]);
$badLoginRes = file_get_contents("http://127.0.0.1:8000/login.php", false, $contextBadLogin);
assert(strpos($badLoginRes, "Access Denied") !== false, "Error message not shown on bad login");
echo "[OK] Invalid login rejection PASSED\n";

// Valid credentials
$contextGoodLogin = stream_context_create([
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/x-www-form-urlencoded\r\n",
        "content" => http_build_query(["username" => "d.miller", "password" => "V@ult2024!Secure"])
    ]
]);
$goodLoginRes = file_get_contents("http://127.0.0.1:8000/login.php", false, $contextGoodLogin);
assert(strpos($goodLoginRes, "Operator Session Active") !== false, "Session active panel not shown on valid login");
assert(strpos($goodLoginRes, "d.miller") !== false, "Operator username not shown on valid login");
echo "[OK] Valid login authorization PASSED\n\n";

echo "=== 6. Testing Static Assets & Local Storage Isolation ===\n";
$css = file_get_contents("http://127.0.0.1:8000/assets/style.css");
assert(strpos($css, "--bg-body") !== false, "CSS missing root vars");
$js = file_get_contents("http://127.0.0.1:8000/assets/app.js");
assert(strpos($js, "handleFileSelected") !== false, "JS missing file handling");
$backupCheckContext = stream_context_create(['http' => ['ignore_errors' => true]]);
$backupRes = file_get_contents("http://127.0.0.1:8000/backups/bv-backup-20240314.tar.gz", false, $backupCheckContext);
assert(strpos($http_response_header[0], "403") !== false || strpos($http_response_header[0], "404") !== false, "Backups should not be accessible over web!");
echo "[OK] Static assets and local backup isolation PASSED\n\n";

// Cleanup test files
if (file_exists("/web/uploads/exploit_check.php")) {
    unlink("/web/uploads/exploit_check.php");
}
if (file_exists("/web/uploads/ajax_check.txt")) {
    unlink("/web/uploads/ajax_check.txt");
}

proc_terminate($process);
echo ">>> ALL WEB VERIFICATION TESTS PASSED SUCCESSFULLY! <<<\n";
