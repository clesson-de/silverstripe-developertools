<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Extensions;

use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Shows a DEV or LIVE badge next to the website name at the top left of the CMS.
 *
 * The badge is drawn by CSS only, so no CMS template has to be overridden.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Extensions
 *
 * @extends Extension<LeftAndMain>
 */
class EnvironmentBadgeExtension extends Extension
{
    /**
     * Loads the badge of the current environment; everything except live counts as DEV.
     */
    protected function onInit(): void
    {
        $environment = Director::isLive() ? 'live' : 'dev';
        Requirements::css("clesson-de/silverstripe-developertools:client/admin/dist/environment-$environment.css");
    }
}
