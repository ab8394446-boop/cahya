<?php
/**
 * Modul export data.
 * Menangani filter export, pengambilan data, dan generator CSV/XLSX/PDF.
 */

// Ambil konfigurasi dataset export.
function getExportDatasetConfig(string $dataset): array {
    return match ($dataset) {
        'books' => [
            'label' => 'Data Buku',
            'filename' => 'data-buku',
            'admin_only' => false,
            'default_headers' => ['Judul', 'Pengarang', 'Penerbit', 'Tahun', 'ISBN', 'Kategori', 'Stok', 'Tersedia', 'Dibuat Pada'],
        ],
        'members' => [
            'label' => 'Data Anggota',
            'filename' => 'data-anggota',
            'admin_only' => true,
            'default_headers' => ['NIS', 'Nama', 'Kelas', 'Email', 'Telepon', 'Status', 'Alamat', 'Dibuat Pada'],
        ],
        'loans' => [
            'label' => 'Data Peminjaman',
            'filename' => 'data-peminjaman',
            'admin_only' => false,
            'default_headers' => ['Kode Transaksi', 'Peminjam', 'Buku', 'Tanggal Pinjam', 'Tanggal Kembali', 'Tanggal Dikembalikan', 'Status', 'Dibuat Pada'],
        ],
        default => throw new RuntimeException('Dataset export tidak valid.'),
    };
}

function normalizeExportRequest(array $input): array {
    $dataset = strtolower(trim((string) ($input['dataset'] ?? '')));
    $config = getExportDatasetConfig($dataset);

    // Batasi dataset admin-only.
    if (($config['admin_only'] ?? false) && getUserRole() !== 'admin') {
        throw new RuntimeException('Anda tidak memiliki akses untuk export data ini.');
    }

    $format = strtolower(trim((string) ($input['format'] ?? 'xlsx')));
    if (!in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
        throw new RuntimeException('Format export tidak valid.');
    }

    $periode = strtolower(trim((string) ($input['periode'] ?? 'month')));
    if (!in_array($periode, ['day', 'week', 'month', 'year', 'custom'], true)) {
        throw new RuntimeException('Periode export tidak valid.');
    }

    $today = date('Y-m-d');
    $from = null;
    $to = null;
    $periodeLabel = match ($periode) {
        'day' => '1 Hari Terakhir',
        'week' => '1 Minggu Terakhir',
        'month' => '1 Bulan Terakhir',
        'year' => '1 Tahun Terakhir',
        default => 'Kustom',
    };

    if ($periode === 'custom') {
        $from = trim((string) ($input['from_date'] ?? ''));
        $to = trim((string) ($input['to_date'] ?? ''));
        if ($from === '' || $to === '') {
            throw new RuntimeException('Periode kustom membutuhkan tanggal mulai dan selesai.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            throw new RuntimeException('Format tanggal export tidak valid.');
        }
        if ($from > $to) {
            throw new RuntimeException('Tanggal mulai tidak boleh melebihi tanggal selesai.');
        }
        $periodeLabel = $from . ' s/d ' . $to;
    } else {
        // Hitung rentang tanggal otomatis.
        $to = $today;
        $from = match ($periode) {
            'day' => $today,
            'week' => date('Y-m-d', strtotime('-6 days')),
            'month' => date('Y-m-d', strtotime('-29 days')),
            'year' => date('Y-m-d', strtotime('-364 days')),
            default => $today,
        };
    }

    $limitValue = strtolower(trim((string) ($input['limit'] ?? '100')));
    $limit = match ($limitValue) {
        '10' => 10,
        '50' => 50,
        '100' => 100,
        '500' => 500,
        'all' => null,
        default => throw new RuntimeException('Jumlah data export tidak valid.'),
    };

    return [
        'dataset' => $dataset,
        'datasetConfig' => $config,
        'format' => $format,
        'periode' => $periode,
        'periodeLabel' => $periodeLabel,
        'fromDate' => $from,
        'toDate' => $to,
        'limit' => $limit,
        'limitLabel' => $limit === null ? 'Semua' : (string) $limit,
        'search' => inputValue($input['search'] ?? ''),
        'status' => inputValue($input['status'] ?? ''),
        'sort' => (strtolower((string) ($input['sort'] ?? 'desc')) === 'asc') ? 'asc' : 'desc',
        'category' => inputValue($input['category'] ?? ''),
        'kategori' => inputValue($input['kategori'] ?? ''),
        'view' => inputValue($input['view'] ?? ''),
    ];
}

function fetchExportRecords(array $params): array {
    return match ($params['dataset']) {
        'books' => fetchBookExportRecords($params),
        'members' => fetchMemberExportRecords($params),
        'loans' => fetchLoanExportRecords($params),
        default => throw new RuntimeException('Dataset export tidak valid.'),
    };
}

function fetchBookExportRecords(array $params): array {
    $sql = 'SELECT judul AS `Judul`, pengarang AS `Pengarang`, penerbit AS `Penerbit`, tahun AS `Tahun`, isbn AS `ISBN`, kategori AS `Kategori`, stok AS `Stok`, tersedia AS `Tersedia`, DATE(created_at) AS `Dibuat Pada` FROM books WHERE 1=1';
    $queryParams = [];

    if ($params['search'] !== '') {
        $sql .= ' AND (judul LIKE :search OR pengarang LIKE :search)';
        $queryParams['search'] = '%' . $params['search'] . '%';
    }

    $category = $params['category'] !== '' ? $params['category'] : $params['kategori'];
    if ($category !== '' && $category !== 'Semua') {
        $sql .= ' AND kategori = :kategori';
        $queryParams['kategori'] = $category;
    }

    $sql .= ' AND DATE(created_at) BETWEEN :from_date AND :to_date';
    $queryParams['from_date'] = $params['fromDate'];
    $queryParams['to_date'] = $params['toDate'];

    $sql .= ' ORDER BY judul ' . strtoupper($params['sort']);
    return applyExportLimit(dbFetchAll($sql, $queryParams), $params['limit']);
}

function fetchMemberExportRecords(array $params): array {
    $sql = 'SELECT nis AS `NIS`, nama AS `Nama`, kelas AS `Kelas`, email AS `Email`, telepon AS `Telepon`, status AS `Status`, alamat AS `Alamat`, DATE(created_at) AS `Dibuat Pada` FROM members WHERE 1=1';
    $queryParams = [];

    if ($params['search'] !== '') {
        $sql .= ' AND (nama LIKE :search OR nis LIKE :search OR kelas LIKE :search)';
        $queryParams['search'] = '%' . $params['search'] . '%';
    }

    if ($params['status'] !== '') {
        $sql .= ' AND status = :status';
        $queryParams['status'] = $params['status'];
    }

    $sql .= ' AND DATE(created_at) BETWEEN :from_date AND :to_date';
    $queryParams['from_date'] = $params['fromDate'];
    $queryParams['to_date'] = $params['toDate'];

    $sql .= ' ORDER BY nama ' . strtoupper($params['sort']);
    return applyExportLimit(dbFetchAll($sql, $queryParams), $params['limit']);
}

function fetchLoanExportRecords(array $params): array {
    $sql = 'SELECT l.kode_transaksi AS `Kode Transaksi`, m.nama AS `Peminjam`, b.judul AS `Buku`, l.tanggal_pinjam AS `Tanggal Pinjam`, l.tanggal_kembali AS `Tanggal Kembali`, COALESCE(CAST(l.tanggal_dikembalikan AS CHAR), "-") AS `Tanggal Dikembalikan`, l.status AS `Status`, DATE(l.created_at) AS `Dibuat Pada`
            FROM loans l
            INNER JOIN members m ON m.id = l.member_id
            INNER JOIN books b ON b.id = l.book_id
            WHERE 1=1';
    $queryParams = [];

    // Batasi export siswa ke datanya sendiri.
    if (getUserRole() !== 'admin') {
        $memberId = getCurrentMemberId();
        if (!$memberId) {
            return [];
        }
        $sql .= ' AND l.member_id = :member_id';
        $queryParams['member_id'] = $memberId;
    }

    if ($params['search'] !== '') {
        $sql .= ' AND (b.judul LIKE :search OR m.nama LIKE :search OR l.kode_transaksi LIKE :search)';
        $queryParams['search'] = '%' . $params['search'] . '%';
    }

    if ($params['status'] !== '') {
        $sql .= ' AND l.status = :status';
        $queryParams['status'] = $params['status'];
    }

    $sql .= ' AND l.tanggal_pinjam BETWEEN :from_date AND :to_date';
    $queryParams['from_date'] = $params['fromDate'];
    $queryParams['to_date'] = $params['toDate'];

    $sql .= ' ORDER BY l.tanggal_pinjam ' . strtoupper($params['sort']) . ', l.id ' . strtoupper($params['sort']);
    return applyExportLimit(dbFetchAll($sql, $queryParams), $params['limit']);
}

function applyExportLimit(array $rows, ?int $limit): array {
    if ($limit === null) {
        return $rows;
    }

    return array_slice($rows, 0, $limit);
}

function streamExportDownload(array $params): void {
    $records = fetchExportRecords($params);
    $headers = $records !== [] ? array_keys($records[0]) : $params['datasetConfig']['default_headers'];
    $filename = $params['datasetConfig']['filename'] . '-' . date('Ymd-His');

    // Pilih format file output.
    if ($params['format'] === 'csv') {
        streamCsvDownload($filename . '.csv', $headers, $records);
        return;
    }

    if ($params['format'] === 'xlsx') {
        $binary = buildXlsxBinary($params['datasetConfig']['label'], $headers, $records);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
        header('Content-Length: ' . strlen($binary));
        echo $binary;
        return;
    }

    $binary = buildPdfBinary($params['datasetConfig']['label'], $params, $headers, $records);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    header('Content-Length: ' . strlen($binary));
    echo $binary;
}

function streamCsvDownload(string $filename, array $headers, array $records): void {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $handle = fopen('php://output', 'wb');
    if ($handle === false) {
        throw new RuntimeException('File export CSV tidak dapat dibuat.');
    }

    // Tulis BOM UTF-8.
    fwrite($handle, "\xEF\xBB\xBF");
    fputcsv($handle, $headers);
    foreach ($records as $row) {
        fputcsv($handle, array_map(static fn($value) => (string) $value, array_values($row)));
    }
    fclose($handle);
}

function buildXlsxBinary(string $sheetTitle, array $headers, array $records): string {
    $tempRoot = sys_get_temp_dir() . '/export-xlsx-' . bin2hex(random_bytes(6));
    $zipPath = sys_get_temp_dir() . '/export-xlsx-' . bin2hex(random_bytes(6)) . '.zip';

    mkdir($tempRoot . '/_rels', 0775, true);
    mkdir($tempRoot . '/xl/_rels', 0775, true);
    mkdir($tempRoot . '/xl/worksheets', 0775, true);

    $allRows = [$headers];
    foreach ($records as $record) {
        $allRows[] = array_map(static fn($value) => (string) $value, array_values($record));
    }

    // Tulis file XML penyusun XLSX.
    file_put_contents($tempRoot . '/[Content_Types].xml', buildXlsxContentTypesXml());
    file_put_contents($tempRoot . '/_rels/.rels', buildXlsxRootRelsXml());
    file_put_contents($tempRoot . '/xl/workbook.xml', buildXlsxWorkbookXml($sheetTitle));
    file_put_contents($tempRoot . '/xl/_rels/workbook.xml.rels', buildXlsxWorkbookRelsXml());
    file_put_contents($tempRoot . '/xl/styles.xml', buildXlsxStylesXml());
    file_put_contents($tempRoot . '/xl/worksheets/sheet1.xml', buildXlsxWorksheetXml($allRows));

    $archive = new PharData($zipPath);
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tempRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        /** @var SplFileInfo $file */
        $localName = substr($file->getPathname(), strlen($tempRoot) + 1);
        $archive->addFile($file->getPathname(), $localName);
    }

    $binary = (string) file_get_contents($zipPath);
    deleteDirectoryRecursively($tempRoot);
    @unlink($zipPath);

    return $binary;
}

function buildXlsxContentTypesXml(): string {
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
}

function buildXlsxRootRelsXml(): string {
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
}

function buildXlsxWorkbookXml(string $sheetTitle): string {
    $name = exportXml((exportStringSlice($sheetTitle, 0, 31) ?: 'Export'));
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="{$name}" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;
}

function buildXlsxWorkbookRelsXml(): string {
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
}

function buildXlsxStylesXml(): string {
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="1">
    <font>
      <sz val="11"/>
      <name val="Calibri"/>
    </font>
  </fonts>
  <fills count="2">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
  </fills>
  <borders count="1">
    <border><left/><right/><top/><bottom/><diagonal/></border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
  </cellXfs>
</styleSheet>
XML;
}

function buildXlsxWorksheetXml(array $rows): string {
    $xmlRows = [];
    foreach ($rows as $rowIndex => $rowValues) {
        $cells = [];
        foreach ($rowValues as $columnIndex => $value) {
            $cellRef = exportSpreadsheetColumnName($columnIndex + 1) . ($rowIndex + 1);
            $cells[] = '<c r="' . $cellRef . '" t="inlineStr"><is><t>' . exportXml((string) $value) . '</t></is></c>';
        }
        $xmlRows[] = '<row r="' . ($rowIndex + 1) . '">' . implode('', $cells) . '</row>';
    }

    return sprintf(<<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    %s
  </sheetData>
</worksheet>
XML, implode("\n    ", $xmlRows));
}

function buildPdfBinary(string $title, array $params, array $headers, array $records): string {
    $summaryLines = [
        $title,
        'Periode: ' . $params['periodeLabel'],
        'Jumlah: ' . $params['limitLabel'],
        'Format: PDF',
        'Dibuat: ' . date('Y-m-d H:i:s'),
        '',
        buildPdfRow($headers),
        str_repeat('-', 120),
    ];

    foreach ($records as $record) {
        $summaryLines[] = buildPdfRow(array_values($record));
    }

    if ($records === []) {
        $summaryLines[] = 'Tidak ada data untuk periode export yang dipilih.';
    }

    // Bangun PDF teks sederhana.
    return buildSimplePdfDocument($summaryLines);
}

function buildPdfRow(array $values): string {
    $parts = [];
    foreach ($values as $value) {
        $text = trim((string) $value);
        if ($text === '') {
            $text = '-';
        }
        $parts[] = exportAsciiTruncate($text, 22);
    }
    return implode(' | ', $parts);
}

function buildSimplePdfDocument(array $lines): string {
    $encodedLines = array_map(static function (string $line): string {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $line);
        if ($converted === false) {
            $converted = $line;
        }
        return pdfEscapeText($converted);
    }, $lines);

    // Pecah isi PDF per halaman.
    $chunks = array_chunk($encodedLines, 42);
    $objects = [];
    $pages = [];

    $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objects[] = '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn($index) => ($index * 2 + 4) . ' 0 R', array_keys($chunks))) . '] /Count ' . count($chunks) . ' >>';
    $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

    foreach ($chunks as $chunk) {
        $content = "BT\n/F1 10 Tf\n40 800 Td\n";
        foreach ($chunk as $lineIndex => $line) {
            if ($lineIndex === 0) {
                $content .= '(' . $line . ") Tj\n";
                continue;
            }
            $content .= '0 -16 Td' . "\n(" . $line . ") Tj\n";
        }
        $content .= 'ET';

        $contentObjectId = count($objects) + 2;
        $pageObjectId = count($objects) + 1;
        $pages[] = $pageObjectId;

        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . $contentObjectId . ' 0 R >>';
        $objects[] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
    }

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
    }

    $pdf .= 'trailer << /Size ' . (count($objects) + 1) . ' /Root 1 0 R >>' . "\n";
    $pdf .= 'startxref' . "\n" . $xrefOffset . "\n%%EOF";

    return $pdf;
}

function exportSpreadsheetColumnName(int $index): string {
    $name = '';
    while ($index > 0) {
        $index--;
        $name = chr(65 + ($index % 26)) . $name;
        $index = intdiv($index, 26);
    }
    return $name;
}

function exportXml(string $value): string {
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function exportStringLength(string $value): int {
    if (function_exists('mb_strlen')) {
        return mb_strlen($value);
    }

    return strlen($value);
}

function exportStringSlice(string $value, int $start, int $length): string {
    if (function_exists('mb_substr')) {
        return (string) mb_substr($value, $start, $length);
    }

    return substr($value, $start, $length);
}

function exportAsciiTruncate(string $value, int $length): string {
    $value = preg_replace('/\s+/', ' ', $value) ?? $value;
    if (exportStringLength($value) <= $length) {
        return $value;
    }
    return rtrim(exportStringSlice($value, 0, $length - 1)) . '...';
}

function pdfEscapeText(string $value): string {
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
}

function deleteDirectoryRecursively(string $directory): void {
    if (!is_dir($directory)) {
        return;
    }

    // Hapus folder export sementara.
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        if ($item->isDir()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }

    @rmdir($directory);
}
