<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function getPdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function fetchAllRows(string $sql, array $params = []): array
{
    $stmt = getPdo()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetchOneRow(string $sql, array $params = []): ?array
{
    $stmt = getPdo()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function executeStatement(string $sql, array $params = []): bool
{
    $stmt = getPdo()->prepare($sql);
    return $stmt->execute($params);
}

function renderTable(array $rows, array $headers): void
{
    if (count($rows) === 0) {
        echo '<p class="empty">No results found.</p>';
        return;
    }

    echo '<table><thead><tr>';
    foreach ($headers as $key => $label) {
        echo '<th>' . h($label) . '</th>';
    }
    echo '</tr></thead><tbody>';

    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($headers as $key => $label) {
            $value = $row[$key] ?? '';
            echo '<td>' . h((string) $value) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}

function setFlashMessage(string $type, string $text): void
{
    $_SESSION['flash_message'] = ['type' => $type, 'text' => $text];
}

function pullFlashMessage(): ?array
{
    $flash = $_SESSION['flash_message'] ?? null;
    unset($_SESSION['flash_message']);
    return is_array($flash) ? $flash : null;
}

function redirectTo(string $path): never
{
    header('Location: ' . $path);
    exit;
}
