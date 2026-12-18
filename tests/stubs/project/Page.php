<?php

declare(strict_types=1);

use SilverStripe\CMS\Model\SiteTree;

/**
 * Global base page for running the tests without a project.
 *
 * Installed only by the module's own require-dev (path repository), so it never
 * collides with the Page class of a project.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Tests
 */
class Page extends SiteTree
{
}
