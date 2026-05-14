<?php
// ============================================================
//  config.php — Database connection settings
//  WRITE operations  → Master RDS instance
//  READ  operations  → Read Replica instance
// ============================================================

define('DB_MASTER_HOST', getenv('DB_MASTER_HOST') ?: 'project-rds-mysql-prod.caqplx3pmssw.us-east-1.rds.amazonaws.com');
define('DB_REPLICA_HOST', getenv('DB_REPLICA_HOST') ?: 'project-rds-mysql-read-replica.caqplx3pmssw.us-east-1.rds.amazonaws.com');
define('DB_PORT',   3306);
define('DB_NAME',   'project_db');
define('DB_USER',   getenv('DB_USER')   ?: 'admin');
define('DB_PASS',   getenv('DB_PASS')   ?: '12345678');

/**
 * Returns a PDO connection to the MASTER instance (INSERT/UPDATE/DELETE).
 */
function getMasterPDO(): PDO {
    return makePDO(DB_MASTER_HOST);
}

/**
 * Returns a PDO connection to the READ REPLICA (SELECT only).
 */
function getReplicaPDO(): PDO {
    return makePDO(DB_REPLICA_HOST);
}

function makePDO(string $host): PDO {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $host, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    return new PDO($dsn, DB_USER, DB_PASS, $options);
}
