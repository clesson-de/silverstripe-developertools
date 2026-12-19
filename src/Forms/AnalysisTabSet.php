<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Forms;

use Clesson\Silverstripe\DeveloperTools\Admins\DeveloperToolsAdmin;
use Clesson\Silverstripe\DeveloperTools\Constants\ProjectInformationField;
use Clesson\Silverstripe\DeveloperTools\Helpers\ComposerLockReader;
use Clesson\Silverstripe\DeveloperTools\Helpers\MailRedirect;
use Clesson\Silverstripe\DeveloperTools\Helpers\RoutesReader;
use Clesson\Silverstripe\DeveloperTools\Services\ProjectInformationService;
use SilverStripe\Control\Director;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Forms\GridField\GridFieldPaginator;
use SilverStripe\Forms\GridField\GridFieldSortableHeader;
use SilverStripe\Forms\GridField\GridFieldToolbarHeader;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;

/**
 * Builds the existing analysis tools within a nested CMS tab set.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Forms
 */
class AnalysisTabSet
{
    /**
     * Returns the project information, Composer packages and routes tabs.
     */
    public function build(): TabSet
    {
        return TabSet::create(
            'Analysis',
            _t(__CLASS__ . '.TAB_ANALYSIS', 'Analysis'),
            $this->buildProjectInformationTab(),
            $this->buildComposerPackagesTab(),
            $this->buildRoutesTab()
        );
    }

    /**
     * Builds the read-only project information tab for CMS administrators.
     */
    private function buildProjectInformationTab(): Tab
    {
        $tab = Tab::create(
            'ProjectInformation',
            _t(__CLASS__ . '.TAB_PROJECT_INFORMATION', 'Project Information')
        );
        foreach (ProjectInformationService::singleton()->getInformation() as $key => $value) {
            if ($key === ProjectInformationField::DATABASE_VERSION) {
                $value = $this->withEnvironmentHint($value);
            }
            /** @var ReadonlyField $informationField */
            $informationField = ReadonlyField::create($key, ProjectInformationField::label($key), $value);
            $tab->push($informationField);
        }
        $tab->push(ReadonlyField::create(
            'environment_type',
            _t(__CLASS__ . '.ENVIRONMENT', 'Environment'),
            Director::isLive() ? 'LIVE' : 'DEV'
        ));
        $mailRecipients = MailRedirect::recipients();
        if ($mailRecipients !== null) {
            /** @var ReadonlyField $mailRedirectField */
            $mailRedirectField = ReadonlyField::create('mail_redirect', MailRedirect::label(), $mailRecipients);
            $tab->push($mailRedirectField);
        }
        $admin = DeveloperToolsAdmin::singleton();
        $tab->push(LiteralField::create('SystemHealthWidget', sprintf(
            '<section class="developer-tools-analysis" data-analysis data-analysis-run-url="%s" data-analysis-execute-url="%s" data-analysis-status-url="%s" data-analysis-report-url="%s" data-analysis-print-url="%s" data-analysis-loading="%s" data-analysis-failure="%s" data-analysis-timeout="%s">'
            . '<h3>%s</h3>'
            . '<div class="developer-tools-analysis__actions">'
            . '<button type="button" class="btn btn-primary" data-analysis-run>%s</button>'
            . '<button type="button" class="btn btn-secondary" data-analysis-print disabled>%s</button>'
            . '<span class="developer-tools-analysis__status" data-analysis-status aria-live="polite"></span>'
            . '</div>'
            . '<div class="developer-tools-analysis__progress" data-analysis-progress hidden>'
            . '<div class="developer-tools-analysis__progress-bar"></div>'
            . '</div>'
            . '<div class="developer-tools-analysis__result" data-analysis-result></div>'
            . '</section>',
            htmlspecialchars($admin->Link('runAnalysis'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($admin->Link('analysisExecute'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($admin->Link('analysisStatus'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($admin->Link('analysisReport'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($admin->Link('analysisPdf'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(_t(__CLASS__ . '.ANALYSIS_LOADING', 'Analysis is running...'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(_t(__CLASS__ . '.ANALYSIS_FAILURE', 'Analysis failed. Please retry.'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(_t(__CLASS__ . '.ANALYSIS_TIMEOUT', 'Timeout'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(_t(__CLASS__ . '.ANALYSIS_TITLE', 'System health analysis'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(_t(__CLASS__ . '.ANALYSIS_RUN', 'Start analysis'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(_t(__CLASS__ . '.ANALYSIS_PRINT', 'Print report'), ENT_QUOTES, 'UTF-8')
        )));
        return $tab;
    }

    /** Adds LIVE or DEV to the database version, because both environments often differ. */
    private function withEnvironmentHint(string $databaseVersion): string
    {
        return sprintf('%s (%s)', $databaseVersion, Director::isLive() ? 'LIVE' : 'DEV');
    }

    /**
     * Builds the "Composer Packages" tab.
     *
     * @return Tab
     */
    private function buildComposerPackagesTab(): Tab
    {
        $packages = ComposerLockReader::getPackages();

        /** @var GridFieldDataColumns $dataColumns */
        $dataColumns = GridFieldDataColumns::create();
        $dataColumns->setDisplayFields([
            'PackageName' => _t(__CLASS__ . '.COLUMN_NAME', 'Package'),
            'Version'     => _t(__CLASS__ . '.COLUMN_VERSION', 'Version'),
            'Type'        => _t(__CLASS__ . '.COLUMN_TYPE', 'Type'),
            'License'     => _t(__CLASS__ . '.COLUMN_LICENSE', 'License'),
            'Description' => _t(__CLASS__ . '.COLUMN_DESCRIPTION', 'Description'),
        ]);

        $gridConfig = GridFieldConfig::create();
        $gridConfig->addComponent(GridFieldToolbarHeader::create());
        $gridConfig->addComponent(GridFieldSortableHeader::create());
        $gridConfig->addComponent($dataColumns);
        $gridConfig->addComponent(GridFieldPaginator::create(50));

        /** @var GridField $packagesField */
        $packagesField = GridField::create(
            'Packages',
            '',
            $packages,
            $gridConfig
        );

        $placeholder = _t(__CLASS__ . '.SEARCH_PLACEHOLDER', 'Search by name or description…');

        /** @var LiteralField $searchField */
        $searchField = LiteralField::create('PackagesSearch', '
            <div class="developer-tools-search-wrap" style="margin-bottom:12px">
                <input
                    type="text"
                    class="developer-tools-search text no-change-track"
                    placeholder="' . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '"
                    style="max-width:400px;width:100%"
                />
            </div>
            <script>
            (function () {
                function initSearch() {
                    var input = document.querySelector(\'.developer-tools-search\');
                    if (!input || input._dtInitialized) return;
                    input._dtInitialized = true;

                    input.addEventListener(\'input\', function () {
                        var q = this.value.toLowerCase();
                        var grid = this.closest(\'.tab\') || document;
                        var rows = grid.querySelectorAll(\'.grid-field__table tbody tr\');
                        rows.forEach(function (row) {
                            row.style.display = (q === \'\' || row.textContent.toLowerCase().includes(q)) ? \'\' : \'none\';
                        });
                    });
                }

                if (document.readyState === \'loading\') {
                    document.addEventListener(\'DOMContentLoaded\', initSearch);
                } else {
                    initSearch();
                }

                // Re-attach after PJAX replacements
                document.addEventListener(\'ajaxComplete\', initSearch);
            })();
            </script>
        ');

        return Tab::create(
            'ComposerPackages',
            _t(__CLASS__ . '.TAB_COMPOSER_PACKAGES', 'Composer Packages'),
            $searchField,
            $packagesField
        );
    }

    /**
     * Builds the "Routes" tab listing all Director rules.
     *
     * @return Tab
     */
    private function buildRoutesTab(): Tab
    {
        $routes = RoutesReader::getRoutes();

        /** @var GridFieldDataColumns $dataColumns */
        $dataColumns = GridFieldDataColumns::create();
        $dataColumns->setDisplayFields([
            'RoutePattern' => _t(__CLASS__ . '.ROUTES_COLUMN_PATTERN', 'Route'),
            'Controller'   => _t(__CLASS__ . '.ROUTES_COLUMN_CONTROLLER', 'Controller'),
            'Action'       => _t(__CLASS__ . '.ROUTES_COLUMN_ACTION', 'Action'),
            'Package'      => _t(__CLASS__ . '.ROUTES_COLUMN_PACKAGE', 'Package'),
        ]);

        $gridConfig = GridFieldConfig::create();
        $gridConfig->addComponent(GridFieldToolbarHeader::create());
        $gridConfig->addComponent(GridFieldSortableHeader::create());
        $gridConfig->addComponent($dataColumns);
        $gridConfig->addComponent(GridFieldPaginator::create(50));

        /** @var GridField $routesField */
        $routesField = GridField::create(
            'Routes',
            '',
            $routes,
            $gridConfig
        );

        $placeholder = _t(__CLASS__ . '.ROUTES_SEARCH_PLACEHOLDER', 'Search by route, controller or package…');

        /** @var LiteralField $searchField */
        $searchField = LiteralField::create('RoutesSearch', '
            <div class="developer-tools-search-wrap" style="margin-bottom:12px">
                <input
                    type="text"
                    class="developer-tools-routes-search text no-change-track"
                    placeholder="' . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '"
                    style="max-width:400px;width:100%"
                />
            </div>
            <script>
            (function () {
                function initRoutesSearch() {
                    var input = document.querySelector(\'.developer-tools-routes-search\');
                    if (!input || input._dtInitialized) return;
                    input._dtInitialized = true;

                    input.addEventListener(\'input\', function () {
                        var q = this.value.toLowerCase();
                        var grid = this.closest(\'.tab\') || document;
                        var rows = grid.querySelectorAll(\'.grid-field__table tbody tr\');
                        rows.forEach(function (row) {
                            row.style.display = (q === \'\' || row.textContent.toLowerCase().includes(q)) ? \'\' : \'none\';
                        });
                    });
                }

                if (document.readyState === \'loading\') {
                    document.addEventListener(\'DOMContentLoaded\', initRoutesSearch);
                } else {
                    initRoutesSearch();
                }

                document.addEventListener(\'ajaxComplete\', initRoutesSearch);
            })();
            </script>
        ');

        return Tab::create(
            'Routes',
            _t(__CLASS__ . '.TAB_ROUTES', 'Routes'),
            $searchField,
            $routesField
        );
    }
}
