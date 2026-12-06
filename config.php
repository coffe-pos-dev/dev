<?php
declare(strict_types=1);

// All secrets and connection details are supplied through Vercel Environment Variables.
$dbHost = getenv('DB_HOST') ?: 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com';
$dbPort = getenv('DB_PORT') ?: '4000';
$dbName = getenv('DB_NAME') ?: 'coffee_pos';
$dbUser = getenv('DB_USER') ?: 'owpRBuB6bbzup2z.root';
$dbPass = getenv('DB_PASS') ?: '4kmk8B7LdJHlNrV4';

if ($dbHost === '' || $dbName === '' || $dbUser === '') {
    throw new RuntimeException('Database environment variables are not configured.');
}

$dsn = getenv('DB_DSN') ?: "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
$pdoOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                
                    // TiDB Cloud Starter TLS
                        PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/cert.pem',
                            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
                            ];// TiDB Cloud Starter TLS Configuration
$sslCa = '/etc/ssl/cert.pem';

if (!is_readable($sslCa)) {
    throw new RuntimeException(
            'System CA certificate not found: ' . $sslCa
                );
                }

                $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;

                $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;

                $pdo = new PDO(
                    $dsn,
                        $dbUser,
                            $dbPass,
                                $pdoOptions
                                );

// PHP's default file sessions are not shared between Vercel instances.
// Store sessions in MySQL so logins survive cold starts and scale-out.
final class PdoSessionHandler implements SessionHandlerInterface
{
    public function __construct(private PDO $pdo) {}
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false
    {
        $q = $this->pdo->prepare('SELECT session_data FROM pos_sessions WHERE session_id = ? AND expires_at > UTC_TIMESTAMP()');
        $q->execute([$id]);
        $data = $q->fetchColumn();
        return $data === false ? '' : (string)$data;
    }
    public function write(string $id, string $data): bool
    {
        $ttl = (int)ini_get('session.gc_maxlifetime');
        $q = $this->pdo->prepare('INSERT INTO pos_sessions(session_id, session_data, expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND)) ON DUPLICATE KEY UPDATE session_data=VALUES(session_data), expires_at=VALUES(expires_at)');
        return $q->execute([$id, $data, $ttl]);
    }
    public function destroy(string $id): bool
    {
        $q = $this->pdo->prepare('DELETE FROM pos_sessions WHERE session_id = ?');
        return $q->execute([$id]);
    }
    public function gc(int $max_lifetime): int|false
    {
        $q = $this->pdo->prepare('DELETE FROM pos_sessions WHERE expires_at <= UTC_TIMESTAMP()');
        return $q->execute() ? $q->rowCount() : false;
    }
}

