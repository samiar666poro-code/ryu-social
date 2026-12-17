
# Ryu

**Ryu** is an open-source social networking platform built with PHP and MySQL. It provides a self-hosted environment for publishing content, interacting with other users, managing profiles, and communicating through private messages.

This repository contains the source code of **Ryu V4.9.18**, including its application logic, user interface, and supporting components.

## Project Structure

```text
.
├── index.php
├── admin.php
├── app/
│   ├── bootstrap.php
│   ├── database.php
│   ├── helpers.php
│   ├── daily-question.php
│   ├── initialize.php
│   ├── actions.php
│   ├── response.php
│   └── views/
│       ├── helpers.php
│       └── pages.php
├── app.js
├── style.css
├── sw.js
├── db-config.example.php
├── storage/
├── avatars/
└── covers/
```

## Architecture

The application follows a modular PHP structure in which responsibilities are separated into dedicated files.

- **Entry Points:** `index.php` and `admin.php` handle application entry and request routing.
- **Bootstrap:** Initializes the runtime environment, sessions, and security settings.
- **Database:** Manages database connectivity and schema initialization.
- **Helpers:** Contains shared application functions and services.
- **Daily Question:** Handles the Daily Question feature.
- **Actions:** Processes application POST requests.
- **Responses:** Handles polling and other response-related operations.
- **Views:** Contains page rendering and presentation helpers.
- **Frontend:** `app.js`, `style.css`, and `sw.js` provide client-side functionality, styling, and service worker support.

The modular structure is intended to improve maintainability and make future development easier while preserving the original application flow.

## Requirements

- PHP 8.1 or later
- MySQL
- PDO MySQL extension
- GD extension
- mbstring extension
- OpenSSL extension
- PHP cURL support
- Apache with `.htaccess` support, or equivalent server-level access rules

A valid HTTPS configuration is required for production deployments and browser features that depend on secure contexts.

## Installation

### 1. Prepare the Environment

Create a MySQL database and configure a PHP environment that meets the requirements listed above.

### 2. Configure the Database

Copy the example configuration:

```bash
cp db-config.example.php db-config.php
```

Update `db-config.php` with the database connection details for the deployment environment.

The actual configuration file is intentionally excluded from the repository and must not be committed.

### 3. Deploy the Application

Upload the project files to the web server's document root.

Ensure that the web server has the necessary permissions to access application files and write to the required data directories.

### 4. Initialize the Application

Open the application through its configured domain.

Database initialization and the existing schema update process are handled by the application bootstrap.

For production environments, review the server configuration and verify that private files and directories are not publicly accessible.

## Updating an Existing Installation

Updates should be performed carefully to preserve user data, uploaded files, and application-specific configuration.

### Recommended Update Procedure

1. Create a complete backup of the MySQL database.
2. Back up the existing application files.
3. Preserve the current `db-config.php` file.
4. Preserve the `storage/`, `avatars/`, and `covers/` directories.
5. Replace the application source files with the files from the new release.
6. Review the release notes for version-specific changes or additional requirements.
7. Open the application and verify that it starts correctly.
8. Test essential functionality, including authentication, content publishing, comments, notifications, and private messaging.

### Persistent Data

The following files and directories contain deployment-specific or user-generated data and must be preserved during updates:

| Path | Purpose |
|---|---|
| `db-config.php` | Database configuration |
| `storage/` | Application data and persistent files |
| `storage/.message-key` | Encryption key required for existing message data |
| `storage/daily-question.json` | Daily Question data |
| `avatars/` | User profile images |
| `covers/` | Profile cover images |

**Important:** Deleting or replacing `storage/.message-key` can make previously encrypted messages and chat keys unreadable. This file must be backed up and preserved.

Do not assume that replacing the source package is equivalent to resetting an installation. Existing user data and configuration must remain intact.

## Configuration

Ryu uses a separate configuration file for database connectivity.

The repository includes:

- `db-config.example.php` — Example configuration template.
- `db-config.php` — Local deployment configuration, excluded from version control.

Sensitive configuration values, private keys, and deployment-specific settings must never be committed to a public repository.

## Security

Security considerations for production deployments include:

- Use HTTPS for all application traffic.
- Keep database credentials and private keys outside public repositories.
- Restrict direct access to internal application files.
- Protect persistent storage directories from unauthorized HTTP access.
- Use appropriate filesystem permissions.
- Keep PHP and MySQL updated.
- Maintain regular database and file backups.
- Review server configuration before exposing the application publicly.

The `app/` directory includes access restrictions through `.htaccess`. Deployments using servers that do not support `.htaccess` must implement equivalent access controls at the server level.

## Development

Contributions and improvements should preserve the existing application architecture and avoid introducing unnecessary changes to established functionality.

When modifying the application:

- Keep application logic separated by responsibility.
- Avoid exposing environment-specific configuration.
- Preserve compatibility with the documented PHP requirements.
- Test affected functionality before submitting changes.
- Document new configuration requirements and database changes.
- Include relevant information in the changelog.

## License

Ryu's original project code is distributed under the **MIT License**.

Third-party components retain their respective licenses and copyright notices. The bundled `WebPush.php` component is distributed under its original MIT license, preserved in `WEBPUSH-LICENSE.txt`.

See the `LICENSE` file for the full license text.
