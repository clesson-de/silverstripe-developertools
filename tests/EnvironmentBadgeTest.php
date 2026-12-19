<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Admin\SecurityAdmin;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\Dev\FunctionalTest;

/**
 * Tests the DEV/LIVE badge in the CMS menu header.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Tests
 */
class EnvironmentBadgeTest extends FunctionalTest
{
    protected $usesDatabase = true;

    /**
     * Every CMS page loads the badge of its own environment and not the other one.
     */
    #[DataProvider('environments')]
    public function testCmsLoadsBadgeOfEnvironment(string $environment, string $expected, string $other): void
    {
        /** @var Kernel $kernel */
        $kernel = Injector::inst()->get(Kernel::class);
        $kernel->setEnvironment($environment);
        $this->logInWithPermission('ADMIN');
        $body = (string) $this->get(SecurityAdmin::singleton()->Link())->getBody();

        $this->assertStringContainsString("client/admin/dist/environment-$expected.css", $body);
        $this->assertStringNotContainsString("client/admin/dist/environment-$other.css", $body);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function environments(): array
    {
        return [
            'dev' => [Kernel::DEV, 'dev', 'live'],
            'test counts as dev' => [Kernel::TEST, 'dev', 'live'],
            'live' => [Kernel::LIVE, 'live', 'dev'],
        ];
    }
}
