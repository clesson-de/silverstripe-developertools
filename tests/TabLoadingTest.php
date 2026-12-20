<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Tests;

use Clesson\Silverstripe\DeveloperTools\Models\DeveloperToolsConfig;
use Clesson\Silverstripe\DeveloperTools\Models\MonitoredWebsite;
use Clesson\Silverstripe\Forms\GridField\GridFieldTabLoader;
use SilverStripe\Core\Environment;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\TabSet;
use SilverStripe\ORM\DataObject;

/**
 * Verifies that lists in hidden tabs load their rows only when the tab is opened.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Tests
 */
class TabLoadingTest extends SapphireTest
{
    protected $usesDatabase = true;

    /** Returns the lists of a form with the information whether their tab is visible at first. */
    private function lists(FieldList $fields, bool $visible = true): array
    {
        $lists = [];
        foreach ($fields as $position => $field) {
            if ($field instanceof GridField) {
                $lists[$field->getName()] = [$field, $visible];
            } elseif ($field instanceof CompositeField) {
                // The CMS opens the first tab of every TabSet, even if the TabSet itself is hidden.
                $inTabSet = $fields->getContainerField() instanceof TabSet;
                $lists += $this->lists($field->FieldList(), $inTabSet ? $position === 0 : $visible);
            }
        }
        return $lists;
    }

    /** Only lists that are hidden at first are loaded later. */
    private function assertLoading(DataObject $record, array $hidden, array $visible = []): void
    {
        $lists = $this->lists($record->getCMSFields());
        foreach ([[$hidden, false], [$visible, true]] as [$names, $isVisible]) {
            foreach ($names as $name) {
                self::assertArrayHasKey($name, $lists, $record::class);
                self::assertSame($isVisible, $lists[$name][1], "$name: position of the tab");
                $loader = $lists[$name][0]->getConfig()->getComponentByType(GridFieldTabLoader::class);
                self::assertSame($isVisible, $loader === null, $name);
            }
        }
    }

    /** The configuration and a monitored website follow the rule. */
    public function testHiddenListsAreLoadedLater(): void
    {
        $this->logInWithPermission('ADMIN');
        $config = DeveloperToolsConfig::currentRecord();
        $this->assertLoading($config, ['ToastMessages', 'Websites'], ['MonitoringWebsites']);
        $previousKey = Environment::getEnv('ENCRYPTION_KEY');
        Environment::setEnv('ENCRYPTION_KEY', bin2hex(random_bytes(32)));
        try {
            $website = MonitoredWebsite::create([
                'Name' => 'Customer', 'BaseURL' => 'https://example.com',
                'ApiToken' => bin2hex(random_bytes(32)), 'ConfigID' => $config->ID,
            ]);
            $website->write();
            $this->assertLoading($website, ['Snapshots', 'Checks']);
        } finally {
            Environment::setEnv('ENCRYPTION_KEY', $previousKey);
        }
    }
}
