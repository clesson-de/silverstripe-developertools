<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Tests;

use Clesson\Silverstripe\DeveloperTools\Admins\DeveloperToolsAdmin;
use Clesson\Silverstripe\DeveloperTools\HealthChecks\RuntimeHealthCheck;
use Clesson\Silverstripe\DeveloperTools\Helpers\MailRedirect;
use Clesson\Silverstripe\DeveloperTools\Models\DeveloperToolsConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\ReadonlyField;

/**
 * Verifies that a redirect of all outgoing e-mails is visible in the CMS.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Tests
 */
class MailRedirectTest extends SapphireTest
{
    /** Environment variable read by Silverstripe. */
    private const ENV = 'SS_SEND_ALL_EMAILS_TO';

    /** @inheritdoc */
    protected $usesDatabase = true;

    private mixed $previousRedirect;

    /** @inheritdoc */
    protected function setUp(): void
    {
        parent::setUp();
        $this->previousRedirect = Environment::getEnv(self::ENV);
        Environment::setEnv(self::ENV, '');
        Email::config()->set('send_all_emails_to', []);
    }

    /** @inheritdoc */
    protected function tearDown(): void
    {
        Environment::setEnv(self::ENV, $this->previousRedirect);
        parent::tearDown();
    }

    /**
     * Combines both sources and lists an address only once.
     */
    public function testRecipientsFromEnvironmentAndConfiguration(): void
    {
        self::assertNull(MailRedirect::recipients());
        Environment::setEnv(self::ENV, 'review@example.com');
        self::assertSame('review@example.com', MailRedirect::recipients());
        Email::config()->set('send_all_emails_to', ['config@example.com', 'review@example.com']);
        self::assertSame('config@example.com, review@example.com', MailRedirect::recipients());
    }

    /**
     * Reports a wrong address instead of breaking the CMS.
     */
    public function testInvalidAddressIsReported(): void
    {
        Environment::setEnv(self::ENV, 'not-an-address');
        self::assertSame('Invalid e-mail address configured', MailRedirect::recipients());
    }

    /**
     * Shows the address directly after the environment in panel and analysis tab.
     */
    public function testRedirectIsShownAfterTheEnvironment(): void
    {
        $this->logInWithPermission('ADMIN');
        Environment::setEnv(self::ENV, 'review@example.com');
        $panel = DeveloperToolsAdmin::create()->projectInformationPanel()->getBody();
        self::assertMatchesRegularExpression(
            '~<dt>Environment</dt>\s*<dd>\w+</dd>\s*<dt>All e-mails are redirected to</dt>\s*<dd>review@example\.com</dd>~',
            $panel
        );
        $fields = DeveloperToolsConfig::create()->getCMSFields();
        $tab = $fields->findTab('Root.Analysis.ProjectInformation');
        $names = $tab->Fields()->column('Name');
        self::assertSame('mail_redirect', $names[array_search('environment_type', $names, true) + 1]);
        $field = $fields->dataFieldByName('mail_redirect');
        self::assertInstanceOf(ReadonlyField::class, $field);
        self::assertSame('review@example.com', $field->dataValue());
    }

    /**
     * Hides the line when e-mails reach their real recipients.
     */
    public function testNothingIsShownWithoutRedirect(): void
    {
        $this->logInWithPermission('ADMIN');
        $panel = DeveloperToolsAdmin::create()->projectInformationPanel()->getBody();
        self::assertStringNotContainsString('redirected', $panel);
        self::assertNull(DeveloperToolsConfig::create()->getCMSFields()->dataFieldByName('mail_redirect'));
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function analysisResults(): array
    {
        return [
            'dev without redirect' => ['dev', '', 'warning', 'recommendation'],
            'test without redirect' => ['test', '', 'warning', 'recommendation'],
            'dev with invalid address' => ['dev', 'not-an-address', 'warning', 'recommendation'],
            'dev with redirect' => ['dev', 'review@example.com', 'ok', 'passed'],
            'live without redirect' => ['live', '', 'ok', 'not_applicable'],
        ];
    }

    /**
     * Warns in the analysis only when a website outside live mode can reach real recipients.
     */
    #[DataProvider('analysisResults')]
    public function testAnalysisWarnsWithoutRedirect(string $environment, string $address, string $status, string $state): void
    {
        $kernel = Injector::inst()->get(Kernel::class);
        $previous = $kernel->getEnvironment();
        Environment::setEnv(self::ENV, $address);
        try {
            $kernel->setEnvironment($environment);
            $rows = array_column((new RuntimeHealthCheck())->run(microtime(true) + 1), null, 'id');
        } finally {
            $kernel->setEnvironment($previous);
        }
        $row = $rows['runtime.mail_redirect'];
        self::assertSame([$status, $state], [$row['status'], $row['state']]);
        self::assertStringNotContainsString('review@example.com', json_encode($row, JSON_THROW_ON_ERROR));
    }
}
