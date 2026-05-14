<?php
/**
 * Endpoint export data.
 */

require_once dirname(__DIR__, 2) . '/includes/app.php';
requireLogin();

try {
    // Validasi request lalu kirim file export.
    $params = normalizeExportRequest($_GET);
    streamExportDownload($params);
} catch (RuntimeException $e) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $e->getMessage();
}
