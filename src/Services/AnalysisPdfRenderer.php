<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Services;

use Clesson\Silverstripe\DeveloperTools\Constants\HealthStatus;

/**
 * Renders immutable analysis snapshots into a simple, dependency-free PDF.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Services
 */
class AnalysisPdfRenderer
{
    /** @var array<string, int> */
    private const STATUS_ORDER = [
        HealthStatus::ERROR => 0,
        HealthStatus::WARNING => 1,
        HealthStatus::UNKNOWN => 2,
        HealthStatus::OK => 3,
    ];

    /** @var array<string, int> */
    private const STATUS_RISK_POINTS = [
        HealthStatus::ERROR => 5,
        HealthStatus::WARNING => 2,
        HealthStatus::UNKNOWN => 1,
        HealthStatus::OK => 0,
    ];

    /** Returns a new renderer; it needs no configuration or dependencies. */
    public static function create(): self
    {
        return new self();
    }

    /** Creates a PDF from HTML; only the text and its line breaks are kept. */
    public function render(string $title, string $html, string $generatedAt = ''): string
    {
        $header = $generatedAt !== ''
            ? $title . "\n" . $this->generatedAt($generatedAt)
            : $title;
        $text = $this->normalizeText($header . "\n\n" . $this->htmlToText($html));
        $lines = explode("\n", $text);
        $lines = $this->wrapLines($lines, 88);
        $pages = [];
        $chunkSize = 50;
        for ($index = 0, $count = count($lines); $index < $count; $index += $chunkSize) {
            $pages[] = array_slice($lines, $index, $chunkSize);
        }
        if ($pages === []) {
            $pages[] = [''];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';

        $fontObjectId = 3;
        $objects[$fontObjectId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

        $pageObjectIds = [];
        $objectId = 4;
        $totalPages = count($pages);
        foreach ($pages as $pageNumber => $pageLines) {
            $pageId = $objectId++;
            $contentId = $objectId++;
            $pageObjectIds[] = $pageId;
            $objects[$contentId] = $this->contentStreamObject($this->pageContent($pageLines, $pageNumber + 1, $totalPages));
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 %d 0 R >> >> /Contents %d 0 R >>',
                $fontObjectId,
                $contentId
            );
        }

        $kids = implode(' ', array_map(static fn(int $id): string => sprintf('%d 0 R', $id), $pageObjectIds));
        $objects[2] = sprintf('<< /Type /Pages /Count %d /Kids [%s] >>', count($pageObjectIds), $kids);

        ksort($objects);
        return $this->pdfFromObjects($objects);
    }

    /**
     * @param array<int, array{id: string, title: string, status: string, message: string, checked_at: string}> $report
     */
    public function renderReport(string $title, array $report, string $generatedAt = ''): string
    {
        $normalized = (new HealthReport())->normalize($report, true);
        usort($normalized, function (array $left, array $right): int {
            $leftRank = self::STATUS_ORDER[$left['status']] ?? 99;
            $rightRank = self::STATUS_ORDER[$right['status']] ?? 99;
            if ($leftRank !== $rightRank) {
                return $leftRank <=> $rightRank;
            }
            return strcmp((string) $left['title'], (string) $right['title']);
        });
        $counts = [
            HealthStatus::ERROR => 0,
            HealthStatus::WARNING => 0,
            HealthStatus::UNKNOWN => 0,
            HealthStatus::OK => 0,
        ];
        foreach ($normalized as $row) {
            $status = (string) $row['status'];
            if (isset($counts[$status])) {
                $counts[$status] += 1;
            }
        }
        $maxPointsPerCheck = self::STATUS_RISK_POINTS[HealthStatus::ERROR];
        $riskPoints = 0;
        foreach ($counts as $status => $count) {
            $riskPoints += (self::STATUS_RISK_POINTS[$status] ?? 0) * $count;
        }
        $maxRiskPoints = count($normalized) * $maxPointsPerCheck;
        $healthPercent = $maxRiskPoints > 0
            ? (int) round((1 - ($riskPoints / $maxRiskPoints)) * 100)
            : 100;

        $lines = [];
        $lines[] = $title;
        if ($generatedAt !== '') {
            $lines[] = $this->generatedAt($generatedAt);
        }
        $lines[] = _t(
            __CLASS__ . '.RISK_POINTS',
            'Risk points: {points}/{maximum} (health {percent}%)',
            ['points' => $riskPoints, 'maximum' => $maxRiskPoints, 'percent' => $healthPercent]
        );
        $legendTemplate = _t(
            __CLASS__ . '.LEGEND',
            'Legend: ERROR={error}, WARNING={warning}, UNKNOWN={unknown}, OK={ok}'
        );
        $lines[] = strtr($legendTemplate, [
            '{error}' => (string) self::STATUS_RISK_POINTS[HealthStatus::ERROR],
            '{warning}' => (string) self::STATUS_RISK_POINTS[HealthStatus::WARNING],
            '{unknown}' => (string) self::STATUS_RISK_POINTS[HealthStatus::UNKNOWN],
            '{ok}' => (string) self::STATUS_RISK_POINTS[HealthStatus::OK],
        ]);
        $lines[] = _t(
            __CLASS__ . '.SUMMARY',
            'Summary: ERROR {error} | WARNING {warning} | UNKNOWN {unknown} | OK {ok}',
            [
                'error' => $counts[HealthStatus::ERROR],
                'warning' => $counts[HealthStatus::WARNING],
                'unknown' => $counts[HealthStatus::UNKNOWN],
                'ok' => $counts[HealthStatus::OK],
            ]
        );
        $lines[] = '';
        $lines[] = _t(__CLASS__ . '.TOP_RISKS', 'Top risks (ERROR/WARNING):');
        $risks = array_values(array_filter($normalized, static function (array $row): bool {
            return $row['status'] === HealthStatus::ERROR || $row['status'] === HealthStatus::WARNING;
        }));
        if ($risks === []) {
            $lines[] = '- ' . _t(__CLASS__ . '.NO_RISKS', 'None');
        } else {
            foreach (array_slice($risks, 0, 10) as $risk) {
                $label = mb_strtoupper((string) HealthStatus::label((string) $risk['status']));
                $lines[] = sprintf('- [%s] %s', $label, (string) $risk['title']);
            }
        }
        $lines[] = '';
        $lines[] = sprintf(
            '%-10s | %s',
            _t(__CLASS__ . '.COLUMN_STATUS', 'Status'),
            _t(__CLASS__ . '.COLUMN_CHECK', 'Check')
        );
        $lines[] = '-----------+--------------------------------------------------------------';
        foreach ($normalized as $row) {
            $label = mb_strtoupper((string) HealthStatus::label((string) $row['status']));
            $lines[] = sprintf('%-10s | %s', $label, (string) $row['title']);
            $lines[] = sprintf('           | %s', HealthReportTranslator::singleton()->translate((string) $row['message']));
            $lines[] = sprintf('           | %s', (string) $row['checked_at']);
            $lines[] = '';
        }
        return $this->render($title, nl2br(implode("\n", $lines)), $generatedAt);
    }

    /** Returns the line with the creation time of the report. */
    private function generatedAt(string $date): string
    {
        return _t(__CLASS__ . '.GENERATED_AT', 'Generated at: {date}', ['date' => $date]);
    }

    /** Reduces HTML to plain text with one line per block element. */
    private function htmlToText(string $html): string
    {
        $withBreaks = preg_replace('/<(br|\\/p|\\/li|\\/h[1-6]|\\/tr)>/i', "\n", $html) ?? $html;
        $stripped = strip_tags($withBreaks);
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $decoded;
    }

    /** Collapses repeated spaces and blank lines. */
    private function normalizeText(string $text): string
    {
        $normalized = preg_replace('/\R/u', "\n", $text) ?? $text;
        $normalized = preg_replace('/[\t ]+/u', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/\n{3,}/u', "\n\n", $normalized) ?? $normalized;
        return trim($normalized);
    }

    /**
     * Builds the drawing commands of one page including its page number.
     *
     * @param array<int, string> $lines
     */
    private function pageContent(array $lines, int $pageNumber, int $totalPages): string
    {
        $content = [
            'BT',
            '/F1 10 Tf',
            '50 800 Td',
            '12 TL',
        ];
        foreach ($lines as $index => $line) {
            $escaped = $this->escapePdfText($line);
            if ($index > 0) {
                $content[] = 'T*';
            }
            $content[] = sprintf('(%s) Tj', $escaped);
        }
        $content[] = 'ET';
        $content[] = 'BT';
        $content[] = '/F1 9 Tf';
        $content[] = '50 24 Td';
        $content[] = sprintf('(%s) Tj', $this->escapePdfText(_t(
            __CLASS__ . '.PAGE',
            'Page {number} of {total}',
            ['number' => $pageNumber, 'total' => $totalPages]
        )));
        $content[] = 'ET';
        return implode("\n", $content) . "\n";
    }

    /** @param array<int, string> $lines @return array<int, string> */
    private function wrapLines(array $lines, int $maxLength): array
    {
        $wrapped = [];
        foreach ($lines as $line) {
            $clean = trim($line);
            if ($clean === '') {
                $wrapped[] = '';
                continue;
            }
            while (mb_strlen($clean) > $maxLength) {
                $breakAt = mb_strrpos(mb_substr($clean, 0, $maxLength + 1), ' ');
                if ($breakAt === false || $breakAt < (int) ($maxLength * 0.6)) {
                    $breakAt = $maxLength;
                }
                $wrapped[] = rtrim(mb_substr($clean, 0, $breakAt));
                $clean = ltrim(mb_substr($clean, $breakAt));
            }
            $wrapped[] = $clean;
        }
        return $wrapped;
    }

    /** Wraps drawing commands in a PDF stream object with its length in bytes. */
    private function contentStreamObject(string $stream): string
    {
        return sprintf("<< /Length %d >>\nstream\n%sendstream", strlen($stream), $stream);
    }

    /** @param array<int, string> $objects */
    private function pdfFromObjects(array $objects): string
    {
        $pdf = "%PDF-1.4\n%Generated by silverstripe-developertools\n";
        $offsets = [0 => 0];
        $maxObject = 0;
        foreach ($objects as $id => $body) {
            $maxObject = max($maxObject, (int) $id);
            $offsets[$id] = strlen($pdf);
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $id, $body);
        }

        $xrefStart = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n", $maxObject + 1);
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxObject; $id++) {
            $offset = $offsets[$id] ?? 0;
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF",
            $maxObject + 1,
            $xrefStart
        );
        return $pdf;
    }

    /**
     * Encodes text for a PDF string in the WinAnsi encoding of the font, so accents and umlauts stay readable.
     * Characters that the encoding does not know become "?".
     */
    private function escapePdfText(string $value): string
    {
        $encoded = mb_convert_encoding($value, 'Windows-1252', 'UTF-8');
        $encoded = preg_replace('/[\x00-\x1F\x7F]/', '?', $encoded) ?? '';
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
        return preg_replace_callback(
            '/[\x80-\xFF]/',
            static fn(array $match): string => sprintf('\\%03o', ord($match[0])),
            $escaped
        ) ?? '';
    }
}
