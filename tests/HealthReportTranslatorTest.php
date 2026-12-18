<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Tests;

use Clesson\Silverstripe\DeveloperTools\Admins\DeveloperToolsAdmin;
use Clesson\Silverstripe\DeveloperTools\Services\AnalysisPdfRenderer;
use Clesson\Silverstripe\DeveloperTools\Services\HealthReport;
use Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer;
use Clesson\Silverstripe\DeveloperTools\Services\HealthReportTranslator;
use Clesson\Silverstripe\DeveloperTools\Services\MailDnsCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\Session;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\i18n\i18n;
use Symfony\Component\Yaml\Yaml;

/**
 * Verifies that health reports are translated for display while their data stays in English.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Tests
 */
class HealthReportTranslatorTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        i18n::set_locale('de_DE');
    }

    /** @return array<string, array{string, string}> */
    public static function texts(): array
    {
        return [
            'fixed text' => ['Strict-Transport-Security missing.', 'Strict-Transport-Security fehlt.'],
            'placeholder' => ['Peer certificate expired 3 day(s) ago.', 'Das Zertifikat ist seit 3 Tag(en) abgelaufen.'],
            'number without plural forms' => [
                'Heuristic SPF DNS-triggering mechanism count: 12.',
                'Geschätzte Anzahl der SPF-Einträge, die DNS-Abfragen auslösen: 12.',
            ],
            'several files' => ['Detected files: a.php, b.php', 'Gefundene Dateien: a.php, b.php'],
            'similar texts' => ['robots.txt not found in public root.', 'robots.txt fehlt im öffentlichen Verzeichnis.'],
            'several notes' => [
                'Strict-Transport-Security missing. Referrer-Policy missing.',
                'Strict-Transport-Security fehlt. Referrer-Policy fehlt.',
            ],
            'several cookie issues' => ['Secure missing; SameSite missing', 'Secure fehlt; SameSite fehlt'],
            'version without dates' => [
                'No matching lifecycle cycle found. Installed=8.4.1; Latest=; EOL=',
                'Es wurde keine passende Versionsreihe in den Lifecycle-Daten gefunden. Installiert=8.4.1; Neueste=; Supportende=',
            ],
            'policy values' => ['DMARC policy tag present with value reject.', 'Der DMARC-Tag ist mit dem Wert reject vorhanden.'],
            'unknown text' => ['Custom check result.', 'Custom check result.'],
            'partly unknown text' => ['Referrer-Policy missing. Custom note.', 'Referrer-Policy missing. Custom note.'],
            'empty text' => ['', ''],
        ];
    }

    /** Known texts and their combinations are translated; everything else is returned unchanged. */
    #[DataProvider('texts')]
    public function testTranslate(string $english, string $german): void
    {
        self::assertSame($german, HealthReportTranslator::singleton()->translate($english));
    }

    /** The source texts have to match en.yml, as the lookup uses them instead of the language file. */
    public function testSourceTextsMatchTheLanguageFile(): void
    {
        $file = Yaml::parseFile(dirname(__DIR__) . '/lang/en.yml');
        $expected = [];
        foreach ($file['en'][HealthReportTranslator::class] as $key => $text) {
            $expected[HealthReportTranslator::class . '.' . $key] = $text;
        }
        self::assertSame($expected, HealthReportTranslator::singleton()->provideI18nEntities());
    }

    /** Every fixed detail written by a check is known to the translator. */
    public function testEveryDetailInTheChecksIsTranslatable(): void
    {
        $known = HealthReportTranslator::singleton()->provideI18nEntities();
        $root = dirname(__DIR__) . '/src/';
        $found = 0;
        foreach ([...glob($root . 'HealthChecks/*.php'), ...glob($root . 'Services/*Check*.php')] as $file) {
            preg_match_all(
                "/'(?:impact|remediation|limitations)' => '((?:[^'\\\\]|\\\\.)+)'/",
                (string) file_get_contents($file),
                $matches
            );
            foreach ($matches[1] as $text) {
                self::assertContains(stripslashes($text), $known, basename($file));
                $found++;
            }
        }
        self::assertGreaterThan(50, $found);
    }

    /** Table labels, values and details are translated, the report itself is not changed. */
    public function testRenderedReportIsTranslated(): void
    {
        $report = [$this->row()];
        $html = HealthReportRenderer::create()->render($report);

        self::assertStringContainsString('Befund: Strict-Transport-Security fehlt.', $html);
        self::assertStringContainsString('Ziel: Response-Header der öffentlichen HTTPS-Antwort', $html);
        self::assertStringContainsString('extern | EMPFEHLUNG | Schwere: MITTEL | Priorität: MITTEL', $html);
        self::assertStringContainsString('Referenz: https://example.com/', $html);
        self::assertSame('Strict-Transport-Security missing.', $report[0]['evidence']);
        self::assertSame($report, HealthReport::singleton()->normalize($report));
        self::assertSame('recommendation', $report[0]['state']);
    }

    /** The PDF uses the same language for its own texts and for fixed messages. */
    public function testPdfIsTranslated(): void
    {
        $pdf = AnalysisPdfRenderer::create()->renderReport(
            'Bericht',
            [['message' => 'SPF contains +all.'] + $this->row()],
            '2026-11-24T11:30:00Z'
        );

        self::assertStringContainsString('Erstellt am: 2026-11-24T11:30:00Z', $pdf);
        self::assertStringContainsString('Risikopunkte: 2/5 \(Zustand 60 %\)', $pdf);
        self::assertStringContainsString('FEHLER 0 | WARNUNG 1 | UNBEKANNT 0 | OK 0', $pdf);
        self::assertStringContainsString('Risiken \(FEHLER/WARNUNG\):', $pdf);
        self::assertStringContainsString('| SPF enth\344lt +all.', $pdf);
        self::assertStringContainsString('Seite 1 von 1', $pdf);
    }

    /** The printed page declares the current CMS language and is rendered in it. */
    public function testPrintPageUsesTheCurrentLanguage(): void
    {
        $this->logInWithPermission('ADMIN');
        $request = new HTTPRequest('GET', 'analysisPrint');
        $session = new Session([]);
        $session->set('developer-tools.analysis.latest', [
            'latest' => 'a',
            'order' => ['a'],
            'items' => ['a' => [
                'id' => 'a',
                'html' => '<p>Evidence:</p>',
                'generated_at' => '2026-11-24T11:30:00Z',
                'report' => [$this->row()],
            ]],
        ]);
        $request->setSession($session);
        $body = DeveloperToolsAdmin::create()->analysisPrint($request)->getBody();

        self::assertStringContainsString('<html lang="de-DE">', $body);
        self::assertStringContainsString('Befund: ', $body);
        self::assertStringNotContainsString('Evidence:', $body);
    }

    /** A record with more than ten lookups yields valid results instead of failing the whole check. */
    public function testSpfRecordWithTooManyLookups(): void
    {
        $check = new class extends MailDnsCheck {
            protected function txtRecords(string $name): array
            {
                return str_starts_with($name, '_dmarc.')
                    ? ['v=DMARC1; p=reject']
                    : ['v=spf1 ' . implode(' ', array_map(static fn(int $i): string => "include:s$i.example.com", range(1, 11))) . ' -all'];
            }
        };
        $results = $check->checkDomain('example.com', microtime(true) + 60);
        $evidence = array_column($results, 'evidence');

        self::assertContains('Heuristic DNS-triggering mechanism count is 11 (more than 10).', $evidence);
        self::assertStringContainsString(
            'beträgt 11 (mehr als 10).',
            HealthReportTranslator::singleton()->translate('Heuristic DNS-triggering mechanism count is 11 (more than 10).')
        );
    }

    /** @return array<string, string> */
    private function row(): array
    {
        return HealthReport::singleton()->result('external.headers', 'Security-Header', 'warning', 'Custom message.', [
            'category' => 'security.headers',
            'source' => HealthReport::SOURCE_EXTERNAL,
            'target' => 'Public HTTPS response headers',
            'evidence' => 'Strict-Transport-Security missing.',
            'reference' => 'https://example.com/',
        ]);
    }
}
