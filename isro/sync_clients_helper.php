<?php
/**
 * Auto-syncs any registered client in `users` into `admin_client_records`
 * so the Admin Panel's Clients page always displays every registered user.
 * Include this right after `require_once __DIR__ . '/../config/db.php';` in isro/clients.php
 */
if (isset($conn) && $conn instanceof mysqli) {
    $syncSql = "
        INSERT INTO admin_client_records (client_name, company_name, email, project_name, service, budget, status, payment_status, notes)
        SELECT u.name, 'Registered Client', u.email, 'Awaiting Project', 'Client Portal Account', 0.00, 'Active', 'Pending', 'Synced from Client Portal'
        FROM users u
        WHERE u.role = 'client'
          AND NOT EXISTS (
              SELECT 1 FROM admin_client_records acr WHERE acr.email = u.email
          )
    ";
    @mysqli_query($conn, $syncSql);
}
?>
