<?php
// BLACKVAULT File Exchange - Node BV-SRV-04
// Corporate File Ingestion & Distribution Dropzone

// Enumeration headers
header("X-Powered-By: PHP/8.2.7");
header("X-Node-ID: BV-SRV-04");
header("X-Service-State: MAINTENANCE_DEPRECATED");

$uploadDir = __DIR__ . '/uploads/';

// Ensure upload directory exists
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$message = '';
$messageType = '';
$uploadedFilePath = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $isAjax = isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1';

    if ($file['error'] === UPLOAD_ERR_OK) {
        $originalName = basename($file['name']);
        
        // CTF Vulnerability: Unrestricted file upload
        // In legacy mode, file type inspection is bypassed.
        // Files are saved directly with their original extension.
        $targetFile = $uploadDir . $originalName;
        
        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            // Ensure read/execute permissions for the web server
            chmod($targetFile, 0644);
            $relativeUrl = 'uploads/' . rawurlencode($originalName);
            $uploadedFilePath = $relativeUrl;
            $message = "File successfully ingested and staged in corporate vault: " . htmlspecialchars($originalName);
            $messageType = 'success';

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success',
                    'message' => $message,
                    'filename' => $originalName,
                    'filepath' => $relativeUrl
                ]);
                exit;
            }
        } else {
            $message = "Server error: Failed to move uploaded payload to vault storage.";
            $messageType = 'danger';

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => $message]);
                exit;
            }
        }
    } else {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => "The uploaded file exceeds the upload_max_filesize directive.",
            UPLOAD_ERR_FORM_SIZE  => "The uploaded file exceeds the MAX_FILE_SIZE directive in the form.",
            UPLOAD_ERR_PARTIAL    => "The uploaded file was only partially uploaded.",
            UPLOAD_ERR_NO_FILE    => "No file was selected for upload.",
            UPLOAD_ERR_NO_TMP_DIR => "Missing a temporary folder on server.",
            UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk.",
            UPLOAD_ERR_EXTENSION  => "A PHP extension stopped the file upload."
        ];
        $message = $uploadErrors[$file['error']] ?? "Unknown upload error encountered.";
        $messageType = 'danger';

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $message]);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BlackVault File Exchange | Upload Gateway</title>
  <link rel="stylesheet" href="assets/style.css">
  <!-- Node BV-SRV-04: Legacy direct-drop pipeline active. Automated content sanitization offline. -->
</head>
<body>

  <!-- Top System Status Banner -->
  <div class="system-status-bar">
    <div class="status-indicator">
      <span class="status-dot"></span>
      <span>NODE STATE: <strong>STANDALONE / UNMONITORED (BV-SRV-04)</strong></span>
    </div>
    <div style="font-family: var(--font-mono);">
      DROPZONE MOUNT: <strong>/uploads/ (RW)</strong> | MAX SIZE: <strong>25MB</strong>
    </div>
  </div>

  <!-- Primary Navigation -->
  <nav class="navbar">
    <div class="nav-container">
      <div class="brand-wrapper">
        <div class="brand-logo">BV</div>
        <div class="brand-text">
          <span class="brand-name">BLACKVAULT</span>
          <span class="brand-tagline">File Exchange Gateway</span>
        </div>
      </div>

      <button class="nav-toggle" aria-label="Toggle Navigation">&#9776;</button>

      <ul class="nav-menu">
        <li><a href="index.php" class="nav-link">Home</a></li>
        <li><a href="upload.php" class="nav-link active">Upload</a></li>
        <li><a href="login.php" class="nav-link">Employee Portal</a></li>
        <li><span class="nav-badge">v2.1.4-legacy</span></li>
      </ul>
    </div>
  </nav>

  <!-- Main Content Area -->
  <main class="main-content">
    
    <div class="upload-wrapper">
      
      <!-- Page Header -->
      <div style="text-align: center; margin-bottom: 2rem;">
        <span class="badge badge-info" style="margin-bottom: 0.5rem;">DIRECT INGESTION ENDPOINT</span>
        <h1 style="font-size: 1.85rem; font-weight: 700; color: #fff; margin-bottom: 0.5rem;">Corporate Payload Dropzone</h1>
        <p style="color: var(--text-secondary); font-size: 0.95rem;">
          Securely submit internal documents, system archives, and operational assets to node storage.
        </p>
      </div>

      <!-- Server-side Notification Alert -->
      <div id="uploadAlert" class="alert alert-<?php echo htmlspecialchars($messageType); ?>" style="<?php echo empty($message) ? 'display: none;' : 'display: flex;'; ?>">
        <?php if ($messageType === 'success'): ?>
          <div class="alert-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          </div>
          <div>
            <strong>Transfer Completed:</strong> <?php echo htmlspecialchars($message); ?><br>
            <?php if (!empty($uploadedFilePath)): ?>
              <span style="font-family: var(--font-mono); font-size: 0.8rem; margin-top: 4px; display: inline-block;">
                Location: <a href="<?php echo htmlspecialchars($uploadedFilePath); ?>" target="_blank" style="text-decoration: underline;"><?php echo htmlspecialchars($uploadedFilePath); ?></a>
              </span>
            <?php endif; ?>
          </div>
        <?php elseif (!empty($message)): ?>
          <div class="alert-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
          </div>
          <div><strong>Upload Error:</strong> <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
      </div>

      <!-- Card Container for Upload -->
      <div class="card">
        
        <form id="uploadForm" action="upload.php" method="POST" enctype="multipart/form-data">
          
          <!-- Drag-and-drop Dropzone -->
          <div id="dropzone" class="dropzone">
            <div class="dropzone-icon">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
            </div>
            <h3 class="dropzone-title">Drag &amp; drop files here to upload</h3>
            <p class="dropzone-subtitle">or click anywhere in this container to browse your device</p>
            <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('fileInput').click();">
              Select Local File
            </button>
            <input type="file" id="fileInput" name="file" class="file-input">
          </div>

          <!-- Selected File Preview Details -->
          <div id="selectedFileBox" class="selected-file-box">
            <div class="file-meta">
              <div class="file-meta-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
              </div>
              <div>
                <div id="selectedFileName" class="file-name">filename.dat</div>
                <div id="selectedFileSize" class="file-size">0 KB</div>
              </div>
            </div>
            <button type="button" id="removeFileBtn" class="btn btn-secondary btn-sm" title="Remove selection">
              &times;
            </button>
          </div>

          <!-- Progress Bar Indicator -->
          <div id="progressContainer" class="progress-container">
            <div class="progress-header">
              <span>Transferring payload to BV-SRV-04...</span>
              <span id="progressPercent" style="font-family: var(--font-mono); font-weight: 600;">0%</span>
            </div>
            <div class="progress-bar-bg">
              <div id="progressBarFill" class="progress-bar-fill"></div>
            </div>
          </div>

          <!-- Submit Button Action -->
          <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 1rem;">
            <button type="submit" id="submitUploadBtn" class="btn btn-primary" disabled>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
              <span>Upload to Vault</span>
            </button>
          </div>

        </form>

      </div>

      <!-- Specification & Policy Notes -->
      <div class="card" style="margin-top: 1.5rem; background: transparent; border-style: dashed;">
        <h4 style="font-size: 0.9rem; font-weight: 600; color: #fff; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
          Ingestion Directives &amp; Operational Constraints
        </h4>
        <ul style="font-size: 0.8rem; color: var(--text-muted); padding-left: 1.25rem; line-height: 1.6;">
          <li>All submitted payloads are stored directly in the active staging directory: <code style="color: var(--text-secondary); font-family: var(--font-mono);">/uploads/</code></li>
          <li>Accepted formats: Corporate reports, data backups, compressed archives, configuration packages, and raw operational scripts.</li>
          <li>Payload verification pipeline status: <strong>BYPASS (Legacy Standalone Mode)</strong></li>
          <li>Uploaded artifacts are assigned standard execution and read flags per local security descriptor.</li>
        </ul>
      </div>

    </div>

  </main>

  <!-- Corporate Footer -->
  <footer class="footer">
    <div class="footer-container">
      <div class="footer-bottom" style="padding-top: 0; border: none;">
        <div>
          &copy; 2024 BlackVault Technologies Ltd. All rights reserved. Confidential &amp; Proprietary.
        </div>
        <div class="compliance-text">
          NODE: BV-SRV-04 // INGESTION_MODE: UNRESTRICTED // REF: BV-UPLOAD-2024
        </div>
      </div>
    </div>
  </footer>

  <script src="assets/app.js"></script>
</body>
</html>
