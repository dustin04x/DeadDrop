<?php
// BLACKVAULT File Exchange - Node BV-SRV-04
// Employee Authentication Portal

session_start();

// Enumeration headers
header("X-Powered-By: PHP/8.2.7");
header("X-Node-ID: BV-SRV-04");
header("X-Service-State: MAINTENANCE_DEPRECATED");
header("X-Auth-Protocol: BV-SSO-v1.2");

// Configurable challenge credentials supplied by the surrounding environment
$OPERATOR_USER = getenv('OPERATOR_USER') ?: 'd.miller';
$OPERATOR_PASS = getenv('OPERATOR_PASS') ?: 'V@ult2024!Secure';

$errorMessage = '';
$successMessage = '';

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: login.php");
    exit;
}

// Handle authentication attempt
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($username) || empty($password)) {
        $errorMessage = "Authentication failed: Username and password are required.";
    } elseif ($username === $OPERATOR_USER && $password === $OPERATOR_PASS) {
        $_SESSION['authenticated'] = true;
        $_SESSION['user'] = $OPERATOR_USER;
        $_SESSION['role'] = 'Systems Operator';
        $_SESSION['login_time'] = date('Y-m-d H:i:s');
    } else {
        // Subtle generic corporate denial (doesn't reveal if user exists or credential was wrong)
        $errorMessage = "Access Denied: Invalid credentials or inactive directory account. Contact BlackVault IT Security (sec-ops@blackvault.internal).";
    }
}

$isLoggedIn = isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BlackVault File Exchange | Employee Portal</title>
  <link rel="stylesheet" href="assets/style.css">
  <!-- Internal Security Notice:
       Directory services synchronized with local PAM user accounts.
       Terminal administration must be conducted via SSH on port 22.
  -->
</head>
<body>

  <!-- Top System Status Banner -->
  <div class="system-status-bar">
    <div class="status-indicator">
      <span class="status-dot"></span>
      <span>NODE STATE: <strong>STANDALONE / UNMONITORED (BV-SRV-04)</strong></span>
    </div>
    <div style="font-family: var(--font-mono);">
      AUTH DOMAIN: <strong>CORP.BLACKVAULT.INTERNAL</strong> | DIRECTORY: <strong>LOCAL_PAM</strong>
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
        <li><a href="upload.php" class="nav-link">Upload</a></li>
        <li><a href="login.php" class="nav-link active">Employee Portal</a></li>
        <li><span class="nav-badge">v2.1.4-legacy</span></li>
      </ul>
    </div>
  </nav>

  <!-- Main Content Area -->
  <main class="main-content">
    
    <div class="auth-wrapper">
      
      <?php if ($isLoggedIn): ?>
        
        <!-- Authenticated Operator Session View -->
        <div class="card" style="border-top: 3px solid var(--accent-blue);">
          <div class="card-header">
            <h2 class="card-title">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
              Operator Session Active
            </h2>
            <span class="badge badge-success">Authenticated</span>
          </div>

          <div class="alert alert-warning" style="margin-bottom: 1.5rem;">
            <div class="alert-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
            </div>
            <div>
              <strong>Service Decommissioning Notice:</strong><br>
              The web management dashboard for Node BV-SRV-04 has been retired. Interactive administration is restricted to the local Linux host via SSH.
            </div>
          </div>

          <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
            <div class="metric-row">
              <span class="metric-label">Operator Account</span>
              <span class="metric-value"><?php echo htmlspecialchars($_SESSION['user']); ?></span>
            </div>
            <div class="metric-row">
              <span class="metric-label">Access Role</span>
              <span class="metric-value"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
            </div>
            <div class="metric-row">
              <span class="metric-label">Host Node</span>
              <span class="metric-value">BV-SRV-04 (127.0.0.1)</span>
            </div>
            <div class="metric-row">
              <span class="metric-label">SSH Gateway</span>
              <span class="metric-value">Port 22 (Open)</span>
            </div>
            <div class="metric-row">
              <span class="metric-label">Shell Terminal</span>
              <span class="metric-value">/bin/bash (Local Unix Account)</span>
            </div>
            <div class="metric-row">
              <span class="metric-label">Session Timestamp</span>
              <span class="metric-value"><?php echo htmlspecialchars($_SESSION['login_time']); ?></span>
            </div>
          </div>

          <div style="display: flex; gap: 1rem;">
            <a href="upload.php" class="btn btn-secondary" style="flex: 1;">
              Payload Dropzone
            </a>
            <a href="login.php?action=logout" class="btn btn-primary" style="flex: 1; background-color: var(--status-red); border-color: var(--status-red);">
              Terminate Session
            </a>
          </div>
        </div>

      <?php else: ?>

        <!-- Standard Corporate Authentication Form -->
        <div style="text-align: center; margin-bottom: 2rem;">
          <div class="brand-logo" style="width: 44px; height: 44px; font-size: 1.25rem; margin: 0 auto 1rem; border-radius: var(--radius-md);">BV</div>
          <h1 style="font-size: 1.65rem; font-weight: 700; color: #fff; margin-bottom: 0.35rem;">Employee &amp; Operator Access</h1>
          <p style="color: var(--text-secondary); font-size: 0.88rem;">
            Internal authentication portal for node administration
          </p>
        </div>

        <?php if (!empty($errorMessage)): ?>
          <div class="alert alert-danger">
            <div class="alert-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            </div>
            <div><?php echo htmlspecialchars($errorMessage); ?></div>
          </div>
        <?php endif; ?>

        <div class="card">
          <form action="login.php" method="POST">
            
            <div class="form-group">
              <label for="username" class="form-label">Employee Username / Operator ID</label>
              <div class="input-group">
                <input 
                  type="text" 
                  id="username" 
                  name="username" 
                  class="form-control" 
                  placeholder="e.g. j.doe or bv-operator" 
                  autocomplete="username" 
                  required
                  value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                >
              </div>
            </div>

            <div class="form-group">
              <label for="password" class="form-label">Security Credential / Password</label>
              <div class="input-group">
                <input 
                  type="password" 
                  id="password" 
                  name="password" 
                  class="form-control" 
                  placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" 
                  autocomplete="current-password" 
                  required
                >
                <button type="button" id="togglePassword" class="password-toggle" aria-label="Toggle password visibility">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </button>
              </div>
            </div>

            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.25rem;">
              <label class="checkbox-group">
                <input type="checkbox" name="remember" id="remember">
                <span>Remember this workstation</span>
              </label>
            </div>

            <div style="margin-top: 1.5rem;">
              <button type="submit" class="btn btn-primary btn-block">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                Sign In to Terminal
              </button>
            </div>

          </form>
        </div>

        <div style="margin-top: 1.5rem; text-align: center; font-size: 0.78rem; color: var(--text-muted); line-height: 1.5;">
          Notice: Unauthorized access attempts are logged and forwarded to BlackVault Security Operations Center (SOC). Remote IP addresses are logged under ISO-27001 auditing directives.
        </div>

      <?php endif; ?>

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
          NODE: BV-SRV-04 // AUTH_ENDPOINT: LOCAL_SSO // SEC-POLICY: ISO/IEC 27001
        </div>
      </div>
    </div>
  </footer>

  <script src="assets/app.js"></script>
</body>
</html>
