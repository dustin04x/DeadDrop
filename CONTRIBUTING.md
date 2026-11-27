# Contributing to DEAD DROP

Thank you for your interest in contributing to DEAD DROP. This project is maintained as an open-source educational Capture The Flag (CTF) lab.

## Scope of Contributions

Contributions are welcome in the following areas:

- **Documentation**: Fixing typos, clarifying setup instructions, expanding explanations, and improving markdown formatting.
- **Build & Environment Fixes**: Resolving Docker build issues, package dependency breakages on Debian, or container orchestration incompatibilities.
- **Verification Tests**: Adding or improving health checks and automated tests in `testing/` that confirm challenge functionality without altering the attack path.
- **Portability**: Improving compatibility across different host operating systems (Linux, macOS, Windows/WSL2).

---

## Guidelines for Intentionally Vulnerable Code

> [!IMPORTANT]
> **Preserving Challenge Mechanics**: DEAD DROP is deliberately vulnerable by design.
> - **Do not submit pull requests that patch intentional vulnerabilities** (such as file upload validation bypasses, cleartext backup notes, or the sudo configuration sourcing `maintenance.conf`).
> - If you discover an *unintended* vulnerability or shortcut that bypasses the primary educational chain, open an issue first to discuss whether it should be addressed.
> - Flag formats (`D34dDr0p{...}`) and credentials (`d.miller`) must remain consistent unless a breaking change is explicitly agreed upon.

---

## Reporting Issues

- **Bug Reports**: Open an issue detailing the exact steps to reproduce the failure, your host environment (Docker version, OS), and the full terminal output or error logs.
- **Security Inquiries**: Because this repository hosts intentionally vulnerable code, do not open public security advisories for the documented challenge vulnerabilities. If you identify a flaw that impacts the host outside the container boundary, report it privately to the maintainers.

---

## Local Development & Testing Workflow

Before submitting a pull request, verify that the project builds and runs cleanly from a fresh state:

1. **Clean Build**:
   ```bash
   docker compose down -v
   docker compose build --no-cache
   docker compose up -d
   ```

2. **Verify Services**:
   Ensure all three managed services start properly:
   ```bash
   docker compose ps
   docker compose logs
   ```

3. **Run Application Verification**:
   Execute the test suite in `testing/`:
   ```bash
   php testing/test_web.php
   ```

4. **Verify Attack Chain**:
   Ensure the intended path remains functional:
   - Web application is reachable on port `8080`.
   - Backup archive is accessible at `/backups/`.
   - User `d.miller` can authenticate via SSH on port `2222`.
   - Sudo execution of `/usr/local/sbin/backup-maintenance` functions as intended.
