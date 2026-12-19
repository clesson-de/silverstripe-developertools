<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Helpers;

use InvalidArgumentException;
use SilverStripe\Control\Email\Email;

/**
 * Describes Silverstripe's redirect of all outgoing e-mails, for example on review websites.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Helpers
 */
class MailRedirect
{
    /**
     * Returns the translated label of the redirect information.
     */
    public static function label(): string
    {
        return _t(__CLASS__ . '.LABEL', 'All e-mails are redirected to');
    }

    /**
     * Returns the redirect addresses, or null when e-mails reach their real recipients.
     *
     * Covers both the configuration Email.send_all_emails_to and SS_SEND_ALL_EMAILS_TO.
     */
    public static function recipients(): ?string
    {
        $addresses = self::addresses();
        if ($addresses === null) {
            return _t(__CLASS__ . '.INVALID', 'Invalid e-mail address configured');
        }
        return $addresses === [] ? null : implode(', ', $addresses);
    }

    /**
     * Tells whether all outgoing e-mails go to a valid redirect address.
     */
    public static function isActive(): bool
    {
        return (self::addresses() ?? []) !== [];
    }

    /**
     * Returns the configured addresses without duplicates, or null when one of them is invalid.
     *
     * @return list<string>|null
     */
    private static function addresses(): ?array
    {
        try {
            $addresses = Email::getSendAllEmailsTo();
        } catch (InvalidArgumentException) {
            return null;
        }
        return array_values(array_unique(array_map(static fn($address): string => $address->getAddress(), $addresses)));
    }
}
