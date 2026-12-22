<?php
/**
 * ============================================================
 * SimplePdf - Zero-Dependency Pure PHP PDF 1.4 Generator
 * ============================================================
 * Generates crisp, downloadable binary PDF reports (A4 Portrait
 * or Landscape) with a Navy Blue header banner, metadata block,
 * styled data tables, auto pagination, and page numbers.
 *
 * Works out of the box on XAMPP / PHP 8+ with zero Composer
 * dependencies required!
 */

class SimplePdf
{
    private float $pageW;
    private float $pageH;
    private float $margin = 36;
    private float $y = 0;
    private array $pages = [];
    private int $currentPage = -1;
    private string $title;
    private string $subtitle;
    private string $institution;

    public function __construct(string $title = 'Report', string $subtitle = '', string $orientation = 'P')
    {
        // A4 dimensions in points (72 pt = 1 inch)
        if (strtoupper($orientation) === 'L') {
            $this->pageW = 841.89;
            $this->pageH = 595.28;
        } else {
            $this->pageW = 595.28;
            $this->pageH = 841.89;
        }
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->institution = defined('INSTITUTION_NAME') ? INSTITUTION_NAME : 'Student Management System';
        $this->addPage();
    }

    /**
     * Sanitize text for PDF WinAnsiEncoding (standard Helvetica font).
     */
    private function clean(string $text): string
    {
        // Replace common UTF-8 punctuation with ASCII equivalents
        $map = [
            '—' => '-', '–' => '-', '•' => '*', '…' => '...',
            '‘' => "'", '’' => "'", '“' => '"', '”' => '"',
            '₹' => 'Rs.', '→' => '->', '≥' => '>=', '≤' => '<=',
            "\r" => ' ', "\n" => ' ', "\t" => ' ',
        ];
        $text = strtr($text, $map);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    /**
     * Approximate Helvetica text width in points for alignment/truncation.
     */
    private function approxWidth(string $text, float $fontSize): float
    {
        return strlen($text) * $fontSize * 0.50;
    }

    /**
     * Truncate text to fit cleanly inside a table column width.
     */
    private function fitText(string $text, float $maxWidth, float $fontSize): string
    {
        $maxChars = max(3, (int)floor(($maxWidth - 8) / ($fontSize * 0.50)));
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if (strlen($text) > $maxChars) {
            return substr($text, 0, max(1, $maxChars - 2)) . '..';
        }
        return $text;
    }

    private function write(string $cmd): void
    {
        $this->pages[$this->currentPage] .= $cmd . "\n";
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->drawHeader();
    }

    private function drawHeader(): void
    {
        $barH = 62;
        $topY = $this->pageH - $barH;

        // Navy Blue banner (#0f1f3d)
        $this->write('0.059 0.122 0.239 rg');
        $this->write(sprintf('0 %.2f %.2f %.2f re f', $topY, $this->pageW, $barH));

        // Accent blue strip (#2563eb)
        $this->write('0.145 0.388 0.922 rg');
        $this->write(sprintf('0 %.2f %.2f 4 re f', $topY - 4, $this->pageW));

        // Institution name
        $this->write('0.78 0.84 0.95 rg');
        $this->drawText($this->margin, $this->pageH - 22, strtoupper($this->institution), 8.5, 'F1');

        // Report title
        $this->write('1 1 1 rg');
        $this->drawText($this->margin, $this->pageH - 42, $this->title, 16, 'F2');

        // Right-aligned subtitle/date
        $meta = 'Generated: ' . date('d M Y, h:i A');
        $metaW = $this->approxWidth($meta, 8.5);
        $this->write('0.85 0.90 0.98 rg');
        $this->drawText($this->pageW - $this->margin - $metaW, $this->pageH - 22, $meta, 8.5, 'F1');

        if ($this->subtitle !== '') {
            $sub = $this->fitText($this->subtitle, 280, 9);
            $subW = $this->approxWidth($sub, 9);
            $this->drawText($this->pageW - $this->margin - $subW, $this->pageH - 42, $sub, 9, 'F1');
        }

        $this->y = $topY - 24;
    }

    private function drawText(float $x, float $y, string $text, float $size = 10, string $font = 'F1'): void
    {
        $escaped = $this->clean($text);
        $this->write(sprintf('BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET', $font, $size, $x, $y, $escaped));
    }

    /**
     * Draw a section heading line.
     */
    public function sectionTitle(string $text): void
    {
        if ($this->y < 80) {
            $this->addPage();
        }
        $this->write('0.059 0.122 0.239 rg');
        $this->drawText($this->margin, $this->y, $text, 11.5, 'F2');
        $this->write('0.82 0.86 0.92 RG 0.8 w');
        $this->write(sprintf('%.2f %.2f m %.2f %.2f l S', $this->margin, $this->y - 5, $this->pageW - $this->margin, $this->y - 5));
        $this->y -= 20;
    }

    /**
     * Draw key-value summary boxes across the content width.
     *
     * @param array<string, string> $items
     */
    public function summaryCards(array $items): void
    {
        if (empty($items)) return;
        if ($this->y < 90) $this->addPage();

        $usable = $this->pageW - ($this->margin * 2);
        $count = count($items);
        $gap = 10;
        $boxW = ($usable - $gap * ($count - 1)) / $count;
        $boxH = 42;
        $i = 0;

        foreach ($items as $label => $value) {
            $x = $this->margin + $i * ($boxW + $gap);
            $by = $this->y - $boxH;

            // Light card bg + border
            $this->write('0.96 0.97 0.99 rg');
            $this->write(sprintf('%.2f %.2f %.2f %.2f re f', $x, $by, $boxW, $boxH));
            $this->write('0.86 0.89 0.94 RG 0.6 w');
            $this->write(sprintf('%.2f %.2f %.2f %.2f re S', $x, $by, $boxW, $boxH));

            // Label
            $this->write('0.39 0.45 0.55 rg');
            $this->drawText($x + 8, $this->y - 14, strtoupper($this->fitText((string)$label, $boxW - 10, 7.2)), 7.2, 'F2');

            // Value
            $this->write('0.059 0.122 0.239 rg');
            $this->drawText($x + 8, $this->y - 31, $this->fitText((string)$value, $boxW - 10, 12.5), 12.5, 'F2');

            $i++;
        }

        $this->y -= ($boxH + 18);
    }

    /**
     * Draw a responsive key-value info grid (2 columns).
     */
    public function infoGrid(array $pairs): void
    {
        if (empty($pairs)) return;
        $usable = $this->pageW - ($this->margin * 2);
        $colW = $usable / 2;
        $i = 0;

        foreach ($pairs as $label => $value) {
            if ($i % 2 === 0 && $this->y < 70) {
                $this->addPage();
            }
            $x = $this->margin + ($i % 2) * $colW;
            $this->write('0.39 0.45 0.55 rg');
            $this->drawText($x, $this->y, $label . ':', 8.5, 'F2');
            $this->write('0.08 0.12 0.20 rg');
            $this->drawText($x + 95, $this->y, $this->fitText((string)$value, $colW - 100, 9), 9, 'F1');

            if ($i % 2 === 1) {
                $this->y -= 16;
            }
            $i++;
        }
        if ($i % 2 === 1) {
            $this->y -= 16;
        }
        $this->y -= 8;
    }

    /**
     * Draw a styled data table with relative column widths and automatic page breaks.
     *
     * @param string[] $headers
     * @param array<int, string[]> $rows
     * @param float[] $weights Relative width ratios matching $headers count
     */
    public function table(array $headers, array $rows, array $weights = []): void
    {
        $usable = $this->pageW - ($this->margin * 2);
        $cols = count($headers);
        if (empty($weights) || count($weights) !== $cols) {
            $weights = array_fill(0, $cols, 1.0);
        }
        $totalW = array_sum($weights);
        $widths = array_map(static fn($w) => ($w / $totalW) * $usable, $weights);

        $headerH = 22;
        $rowH = 19;
        $fontSize = $cols > 8 ? 7.2 : 8.0;

        $drawTableHeader = function () use ($headers, $widths, $headerH, $fontSize): void {
            $hy = $this->y - $headerH;
            $this->write('0.09 0.18 0.36 rg'); // Navy header row
            $this->write(sprintf('%.2f %.2f %.2f %.2f re f', $this->margin, $hy, $this->pageW - $this->margin * 2, $headerH));
            $this->write('1 1 1 rg');
            $x = $this->margin;
            foreach ($headers as $idx => $h) {
                $this->drawText($x + 5, $hy + 7.5, $this->fitText($h, $widths[$idx], $fontSize), $fontSize, 'F2');
                $x += $widths[$idx];
            }
            $this->y = $hy;
        };

        if ($this->y - $headerH - $rowH < 48) {
            $this->addPage();
        }
        $drawTableHeader();

        if (empty($rows)) {
            $this->write('0.98 0.98 0.99 rg');
            $this->write(sprintf('%.2f %.2f %.2f 26 re f', $this->margin, $this->y - 26, $usable));
            $this->write('0.45 0.50 0.58 rg');
            $this->drawText($this->margin + 8, $this->y - 16, 'No records found matching the selected criteria.', 8.5, 'F1');
            $this->y -= 34;
            return;
        }

        foreach ($rows as $rIdx => $row) {
            if ($this->y - $rowH < 48) {
                $this->addPage();
                $drawTableHeader();
            }

            $ry = $this->y - $rowH;
            if ($rIdx % 2 === 1) {
                $this->write('0.965 0.975 0.99 rg');
                $this->write(sprintf('%.2f %.2f %.2f %.2f re f', $this->margin, $ry, $usable, $rowH));
            }

            // Bottom subtle divider
            $this->write('0.89 0.91 0.95 RG 0.4 w');
            $this->write(sprintf('%.2f %.2f m %.2f %.2f l S', $this->margin, $ry, $this->margin + $usable, $ry));

            $this->write('0.10 0.14 0.22 rg');
            $x = $this->margin;
            foreach ($headers as $cIdx => $unused) {
                $val = (string)($row[$cIdx] ?? '');
                $this->drawText($x + 5, $ry + 6, $this->fitText($val, $widths[$cIdx], $fontSize), $fontSize, 'F1');
                $x += $widths[$cIdx];
            }
            $this->y = $ry;
        }

        $this->y -= 14;
    }

    /**
     * Render a note line below content.
     */
    public function note(string $text): void
    {
        if ($this->y < 55) $this->addPage();
        $this->write('0.42 0.47 0.56 rg');
        $this->drawText($this->margin, $this->y, $text, 8, 'F1');
        $this->y -= 14;
    }

    /**
     * Assemble the complete PDF binary string.
     */
    public function build(): string
    {
        $totalPages = count($this->pages);

        // Stamp footers onto each page
        foreach ($this->pages as $idx => $content) {
            $pageNum = $idx + 1;
            $footer = sprintf(
                "0.85 0.88 0.93 RG 0.5 w\n%.2f 30 m %.2f 30 l S\n0.45 0.50 0.58 rg\n",
                $this->margin,
                $this->pageW - $this->margin
            );
            $left = $this->clean($this->institution . ' - Student Management System');
            $right = $this->clean("Page {$pageNum} of {$totalPages}");
            $rightW = $this->approxWidth("Page {$pageNum} of {$totalPages}", 7.5);
            $footer .= sprintf("BT /F1 7.5 Tf %.2f 18 Td (%s) Tj ET\n", $this->margin, $left);
            $footer .= sprintf("BT /F1 7.5 Tf %.2f 18 Td (%s) Tj ET\n", $this->pageW - $this->margin - $rightW, $right);
            $this->pages[$idx] = $content . $footer;
        }

        // Object layout:
        // 1 = Catalog, 2 = Pages, 3 = Font Helvetica (F1), 4 = Font Helvetica-Bold (F2)
        // Then for each page: Page object, Content stream object
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageRefs = [];
        $nextId = 5;

        $pageObjects = [];
        foreach ($this->pages as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageRefs[] = "{$pageId} 0 R";

            $pageObjects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $this->pageW,
                $this->pageH,
                $contentId
            );
            $len = strlen($stream);
            $pageObjects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageRefs) . '] /Count ' . count($pageRefs) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        foreach ($pageObjects as $id => $body) {
            $objects[$id] = $body;
        }
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    /**
     * Stream the PDF directly to the browser as a download.
     */
    public function download(string $filename): never
    {
        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        if (!str_ends_with(strtolower($safeName), '.pdf')) {
            $safeName .= '.pdf';
        }
        $data = $this->build();
        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $data;
        exit;
    }
}
