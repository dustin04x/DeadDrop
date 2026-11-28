<?php
// BLACKVAULT File Exchange - Node BV-SRV-04
// Landing Page & Ingestion Gateway Status

// Enumeration headers (CTF lead)
header("X-Powered-By: PHP/8.2.7");
header("X-Node-ID: BV-SRV-04");
header("X-Service-State: MAINTENANCE_DEPRECATED");
header("X-Ingestion-Protocol: Legacy-Drop-v1.4");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BlackVault File Exchange | Internal Gateway</title>
  <link rel="stylesheet" href="assets/style.css">
  <!-- System Maintenance Notice:
       Node BV-SRV-04 has reached end-of-life. 
       Scheduled maintenance backup archive relocated to local filesystem (/opt/backup/) before server decommissioning.
       For questions contact: d.miller@blackvault.internal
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
      INGESTION GATEWAY: <strong>PORT 80 (ACTIVE)</strong> | RETENTION: <strong>INDEFINITE</strong>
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
        <li><a href="index.php" class="nav-link active">Home</a></li>
        <li><a href="upload.php" class="nav-link">Upload</a></li>
        <li><a href="login.php" class="nav-link">Employee Portal</a></li>
        <li><span class="nav-badge">v2.1.4-legacy</span></li>
      </ul>
    </div>
  </nav>

  <!-- Main Content Area -->
  <main class="main-content">
    
    <!-- Hero Section -->
    <section class="hero-section">
      <div class="hero-header">
        <div class="hero-pill">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
          INTERNAL FILE DISTRIBUTION PLATFORM
        </div>
        <h1 class="hero-title">High-Capacity Corporate File Exchange &amp; Payload Drop</h1>
        <p class="hero-description">
          The BlackVault File Exchange platform provides departmental teams, remote nodes, and authorized vendors with direct file transfer capabilities. Files ingested through this node are staged in corporate storage for automated processing and distribution.
        </p>
        <div class="hero-actions">
          <a href="upload.php" class="btn btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
            Send Files via Dropzone
          </a>
          <a href="login.php" class="btn btn-secondary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
            Operator Login
          </a>
        </div>
      </div>
    </section>

    <!-- Main Grid: Activity Log & System Info Panels -->
    <div class="grid-main-side">
      
      <!-- Left Column: Recent Activity Log -->
      <section class="card">
        <div class="card-header">
          <h2 class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
            Node Activity Audit Log
          </h2>
          <span class="badge badge-warning">Sync Suspended</span>
        </div>

        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
          Recorded transactions on local endpoint <span class="code-val">BV-SRV-04</span>. Automated synchronization to central BlackVault SIEM was paused during operational transition.
        </p>

        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Timestamp</th>
                <th>Event / Trigger</th>
                <th>Payload Reference / Target</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="code-val">2024-03-14 02:15</td>
                <td>SYS_BACKUP</td>
                <td><span class="code-val">/opt/backup/bv-backup-20240314.tar.gz</span></td>
                <td><span class="badge badge-info">Local Stored</span></td>
              </tr>
              <tr>
                <td class="code-val">2024-03-13 18:42</td>
                <td>AUTH_LOGOFF</td>
                <td>Operator session terminated: <span class="code-val">d.miller</span></td>
                <td><span class="badge badge-warning">Decommission</span></td>
              </tr>
              <tr>
                <td class="code-val">2024-03-13 14:10</td>
                <td>PAYLOAD_INGEST</td>
                <td>Stored in <span class="code-val">uploads/audit_q1_final.enc</span></td>
                <td><span class="badge badge-success">Processed</span></td>
              </tr>
              <tr>
                <td class="code-val">2024-03-12 09:05</td>
                <td>DAEMON_CTRL</td>
                <td>Automated directory scrubbing service halted</td>
                <td><span class="badge badge-danger">Disabled</span></td>
              </tr>
              <tr>
                <td class="code-val">2024-03-10 11:20</td>
                <td>STORAGE_MOUNT</td>
                <td>Direct drop volume mounted at <span class="code-val">/uploads/</span></td>
                <td><span class="badge badge-success">Active</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Column: System Status & Information Panels -->
      <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        
        <!-- System Status Component -->
        <section class="card">
          <div class="card-header">
            <h3 class="card-title">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
              Endpoint Specifications
            </h3>
            <span class="card-badge">DEB-12</span>
          </div>

          <div class="metric-row">
            <span class="metric-label">Node Identifier</span>
            <span class="metric-value">BV-SRV-04</span>
          </div>
          <div class="metric-row">
            <span class="metric-label">Operational Mode</span>
            <span class="metric-value" style="color: var(--status-amber);">Deprecated (Unmonitored)</span>
          </div>
          <div class="metric-row">
            <span class="metric-label">File Drop Path</span>
            <span class="metric-value">/uploads/</span>
          </div>
          <div class="metric-row">
            <span class="metric-label">Local Backup Path</span>
            <span class="metric-value">/opt/backup/</span>
          </div>
          <div class="metric-row">
            <span class="metric-label">Assigned Operator</span>
            <span class="metric-value">d.miller (Inactive)</span>
          </div>
          <div class="metric-row">
            <span class="metric-label">Access Protocol</span>
            <span class="metric-value">HTTP Ingest + SSH Gateway</span>
          </div>
        </section>

        <!-- Information & Retention Panel -->
        <section class="card">
          <div class="card-header">
            <h3 class="card-title">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
              Distribution Policy
            </h3>
            <span class="badge badge-info">Internal Use</span>
          </div>
          <p style="font-size: 0.82rem; color: var(--text-secondary); line-height: 1.5; margin-bottom: 0.75rem;">
            Uploaded assets are routed directly to the server dropzone. Automated validation pipelines have been deprecated on legacy node endpoints.
          </p>
          <div style="font-size: 0.75rem; color: var(--text-muted); background: var(--bg-input); padding: 0.6rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            Security Notice: Files uploaded through this gateway are accessible by internal system operators. Strictly adhere to corporate compliance guidelines.
          </div>
        </section>

      </div>
    </div>

  </main>

  <!-- Corporate Footer -->
  <footer class="footer">
    <div class="footer-container">
      <div class="footer-top">
        <div class="footer-branding">
          <div class="brand-wrapper" style="margin-bottom: 0.75rem;">
            <div class="brand-logo" style="width: 24px; height: 24px; font-size: 0.8rem;">BV</div>
            <span class="brand-name" style="font-size: 0.95rem;">BLACKVAULT</span>
          </div>
          <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.5;">
            Enterprise file synchronization, secure transmission infrastructure, and digital distribution endpoints.
          </p>
        </div>

        <div class="footer-links">
          <div>
            <h4 class="footer-col-title">Navigation</h4>
            <ul class="footer-list">
              <li><a href="index.php">Home</a></li>
              <li><a href="upload.php">Upload Payload</a></li>
              <li><a href="login.php">Operator Portal</a></li>
            </ul>
          </div>
          <div>
            <h4 class="footer-col-title">Security &amp; Audit</h4>
            <ul class="footer-list">
              <li><a href="#">Compliance Registry</a></li>
              <li><a href="#">Incident Reporting</a></li>
              <li><a href="#">Retention Directives</a></li>
            </ul>
          </div>
        </div>
      </div>

      <div class="footer-bottom">
        <div>
          &copy; 2024 BlackVault Technologies Ltd. All rights reserved. Confidential &amp; Proprietary.
        </div>
        <div class="compliance-text">
          SYSTEM_ID: BV-SRV-04 // CLASSIFICATION: RESTRICTED // ISO/IEC 27001 COMPLIANT
        </div>
      </div>
    </div>
  </footer>

  <script src="assets/app.js"></script>
</body>
</html>
