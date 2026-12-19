<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\DeveloperTools\Services;

use SilverStripe\Core\Injector\Injectable;
use SilverStripe\i18n\i18nEntityProvider;

/**
 * Translates the fixed texts of health results for display.
 *
 * Reports are stored, exported and exchanged in English; only the output is translated. Unknown texts stay unchanged.
 *
 * @package Clesson\Silverstripe\DeveloperTools
 * @subpackage Services
 */
class HealthReportTranslator implements i18nEntityProvider
{
    use Injectable;

    /** Display names of the values in the source, state, severity and priority fields. */
    private const array VALUES = [
        'SOURCE_LOCAL' => 'local',
        'SOURCE_EXTERNAL' => 'external',
        'SOURCE_MANUAL' => 'manual',
        'STATE_PASSED' => 'Passed',
        'STATE_PROBLEM' => 'Problem',
        'STATE_RECOMMENDATION' => 'Recommendation',
        'STATE_NOT_APPLICABLE' => 'Not applicable',
        'STATE_NOT_TESTABLE' => 'Not testable',
        'STATE_FAILED' => 'Failed',
        'LEVEL_NONE' => 'None',
        'LEVEL_LOW' => 'Low',
        'LEVEL_MEDIUM' => 'Medium',
        'LEVEL_HIGH' => 'High',
        'LEVEL_CRITICAL' => 'Critical',
    ];

    /** English texts as they appear in reports, by translation key. */
    private const array TEXTS = [
        'TARGET_ENVIRONMENT' => 'Environment',
        'TARGET_REQUEST' => 'Current request',
        'TARGET_DEFAULT_ADMIN' => 'Environment variables SS_DEFAULT_ADMIN_*',
        'TARGET_MAIL_REDIRECT' => 'Environment variable SS_SEND_ALL_EMAILS_TO',
        'TARGET_PUBLIC_DIRECTORY' => 'Public directory',
        'TARGET_DATABASE_VERSION' => 'Database server version',
        'TARGET_RUNTIME_VERSION' => 'Installed runtime version',
        'TARGET_HEADERS' => 'Public HTTPS response headers',
        'TARGET_COOKIES' => 'Set-Cookie response headers',
        'TARGET_HTTP_ENDPOINT' => 'HTTP endpoint corresponding to configured HTTPS base URL',
        'LIVE_TRUE' => 'Director::isLive() returned true.',
        'LIVE_FALSE' => 'Director::isLive() returned false.',
        'LIVE_IMPACT' => 'Non-live runtime may expose debug information and weaker production defaults.',
        'LIVE_REMEDIATION' => 'Set runtime environment to live for production deployments.',
        'LIVE_LIMITATIONS' => 'Local configuration signal only; does not verify host-level overrides.',
        'HTTPS_CLI' => 'Executed in CLI; request transport is not observable.',
        'HTTPS_TRUE' => 'Director::is_https() returned true.',
        'HTTPS_FALSE' => 'Director::is_https() returned false.',
        'HTTPS_IMPACT' => 'Insecure transport can expose credentials and session data in transit.',
        'HTTPS_REMEDIATION' => 'Enforce HTTPS and verify edge/proxy forwarding configuration.',
        'HTTPS_LIMITATIONS' => 'Only checks this runtime context, not full edge/CDN behaviour.',
        'DEFAULT_ADMIN_SET' => 'Both SS_DEFAULT_ADMIN_USERNAME and SS_DEFAULT_ADMIN_PASSWORD are set in live mode.',
        'DEFAULT_ADMIN_NOT_SET' => 'No active default admin credentials in live mode were detected.',
        'DEFAULT_ADMIN_IMPACT' => 'Shared default credentials increase risk of unauthorized admin access.',
        'DEFAULT_ADMIN_REMEDIATION' => 'Remove default admin env variables and use managed user provisioning.',
        'DEFAULT_ADMIN_LIMITATIONS' => 'Checks env values only; does not inspect external auth integrations.',
        'MAIL_REDIRECT_SET' => 'A redirect address for all e-mails is configured.',
        'MAIL_REDIRECT_NOT_SET' => 'No valid redirect address for all e-mails is configured.',
        'MAIL_REDIRECT_IMPACT' => 'Tests can send e-mails to real customers.',
        'MAIL_REDIRECT_REMEDIATION' => 'Set SS_SEND_ALL_EMAILS_TO to your own e-mail address.',
        'MAIL_REDIRECT_LIMITATIONS' => 'Checks the Silverstripe configuration only; local mail catchers such as Mailpit are not detected.',
        'LOGGER_RESOLVED' => 'Logger service resolved successfully.',
        'LOGGER_UNRESOLVED' => 'Logger service could not be resolved.',
        'LOGGER_IMPACT' => 'Missing logging reduces incident visibility and troubleshooting quality.',
        'LOGGER_REMEDIATION' => 'Register a PSR logger service in the injector configuration.',
        'LOGGER_LIMITATIONS' => 'Resolves service only; does not validate downstream log transport.',
        'SENDER_VALID' => 'At least one valid sender address configured.',
        'SENDER_INVALID' => 'No valid admin sender address configured.',
        'SENDER_IMPACT' => 'Operational emails may fail or use unintended fallback senders.',
        'SENDER_REMEDIATION' => 'Configure a valid sender address via Email.admin_email.',
        'SENDER_LIMITATIONS' => 'Does not validate DNS/SPF/DMARC deliverability.',
        'DIRECTORY_UNREADABLE' => 'Public directory is missing or not readable.',
        'DIRECTORY_REMEDIATION' => 'Verify public directory path and read permissions.',
        'PUBLIC_PHP_UNAVAILABLE_IMPACT' => 'Unable to assess webroot script exposure risk.',
        'PUBLIC_PHP_UNAVAILABLE_LIMITATIONS' => 'No remote reachability verification is performed.',
        'PUBLIC_PHP_NONE' => 'No additional .php files detected in public root.',
        'PUBLIC_PHP_NONE_IMPACT' => 'Reduces risk of unintended executable entry points in webroot.',
        'PUBLIC_PHP_NONE_REMEDIATION' => 'Keep executable scripts outside the public root except index.php.',
        'PUBLIC_PHP_NONE_LIMITATIONS' => 'Does not prove unreachable aliases or external server mappings.',
        'PUBLIC_PHP_FOUND' => 'Detected files: {files}',
        'PUBLIC_PHP_FOUND_IMPACT' => 'Unexpected public PHP files may expose unreviewed executable endpoints.',
        'PUBLIC_PHP_FOUND_REMEDIATION' => 'Remove or relocate these files outside the public root.',
        'PUBLIC_PHP_FOUND_LIMITATIONS' => 'Presence check only; no file content analysis is performed.',
        'PUBLIC_FILE_UNAVAILABLE_IMPACT' => 'Unable to verify presence of expected public control files.',
        'PUBLIC_FILE_UNAVAILABLE_LIMITATIONS' => 'No remote HTTP fetch is attempted in this check.',
        'PUBLIC_FILE_FOUND' => '{file} found in public root.',
        'PUBLIC_FILE_NOT_FOUND' => '{file} not found in public root.',
        'PUBLIC_FILE_FOUND_IMPACT' => 'Expected control file is available for crawlers/consumers.',
        'PUBLIC_FILE_MISSING_IMPACT' => 'Missing control file can reduce indexing or operational transparency.',
        'PUBLIC_FILE_REMEDIATION' => 'Provide and deploy the file when applicable for this project.',
        'PUBLIC_FILE_LIMITATIONS' => 'Checks local filesystem presence only, not effective external delivery.',
        'NODE_INCOMPLETE' => 'Node requirement discovery exceeded limits or encountered unreadable paths.',
        'NODE_INCOMPLETE_IMPACT' => 'Dependency runtime support picture may be incomplete.',
        'NODE_INCOMPLETE_REMEDIATION' => 'Reduce scan complexity or fix permissions for relevant directories.',
        'NODE_INCOMPLETE_LIMITATIONS' => 'Bounded local scan by design; does not inspect every path unconditionally.',
        'NODE_DETECTED' => 'Detected declared Node requirement: {version}',
        'NODE_INVALID' => 'Node requirement file unreadable, invalid or out of scope.',
        'NODE_IMPACT' => 'Unsupported Node versions can break builds and security update paths.',
        'NODE_REMEDIATION' => 'Set a supported Node build version and keep it updated.',
        'NODE_LIMITATIONS' => 'Assesses declared requirement, not necessarily installed runtime at deploy time.',
        'DATABASE_PRODUCT' => 'Detected database product: {product}',
        'DATABASE_IMPACT' => 'Lifecycle status for this database family cannot be determined automatically.',
        'DATABASE_REMEDIATION' => 'Use a supported database family or provide explicit lifecycle metadata.',
        'DATABASE_LIMITATIONS' => 'Automated lookup currently supports official MySQL and MariaDB channels only.',
        'VERSION_NOT_COMPARABLE' => 'Installed version could not be normalized for a trusted comparison.',
        'VERSION_EOL' => 'Lifecycle source indicates this cycle is past end-of-life date.',
        'VERSION_BEHIND' => 'Installed version is behind latest stable release metadata.',
        'VERSION_NOT_BEHIND' => 'Installed version is not behind latest stable metadata.',
        'VERSION_NO_SOURCE' => 'No assessable official data source could be confirmed.',
        'VERSION_NO_CYCLE' => 'No matching lifecycle cycle found.',
        'VERSION_DETAILS' => 'Installed={installed}; Latest={latest}; EOL={eol}',
        'VERSION_IMPACT' => 'Outdated or unsupported platform versions increase exploit and maintenance risk.',
        'VERSION_REMEDIATION' => 'Plan and execute supported-version upgrades with compatibility testing.',
        'VERSION_LIMITATIONS' => 'Lifecycle metadata may differ by distribution/vendor support policies.',
        'RELEASE_REQUEST_FAILED' => 'Release source request failed.',
        'RELEASE_NO_METADATA' => 'No public release metadata is available.',
        'RELEASE_HTTP_STATUS' => 'Release source returned HTTP {code}.',
        'RELEASE_TIMEOUT' => 'Release source response timed out.',
        'RELEASE_STALLED' => 'Release source response stalled.',
        'RELEASE_TOO_LARGE' => 'Release source response exceeded the size limit.',
        'RELEASE_INVALID_JSON' => 'Release source returned invalid JSON.',
        'RELEASE_INVALID_DOCUMENT' => 'Release source returned an invalid document.',
        'RELEASE_INVALID_PACKAGE' => 'Release source returned invalid package metadata.',
        'RELEASE_UNSUPPORTED' => 'Unsupported release source.',
        'RELEASE_INVALID_DATABASE_RELEASES' => 'Release source returned invalid database releases.',
        'RELEASE_INVALID_DATABASE_METADATA' => 'Release source returned invalid database metadata.',
        'RELEASE_NO_STABLE' => 'No assessable stable release was found.',
        'MAIL_CONFIG_MISSING' => 'No valid sender domain could be derived from Email.admin_email configuration.',
        'MAIL_CONFIG_IMPACT' => 'Mail DNS checks cannot be scoped without explicit sender domains.',
        'MAIL_CONFIG_REMEDIATION' => 'Configure explicit sender domains first, then run SPF/DMARC checks.',
        'MAIL_CONFIG_LIMITATIONS' => 'Domain inference from website host is intentionally avoided.',
        'MAIL_IMPACT' => 'Weak sender DNS policy can reduce spoofing resistance and mail trust.',
        'MAIL_REMEDIATION' => 'Align sender domains, SPF and DMARC policies with observed legitimate mail flows.',
        'MAIL_LIMITATIONS' => 'DNS-only analysis; alignment and DKIM effectiveness require real sending validation.',
        'DNS_BUDGET' => 'Execution budget expired before DNS lookup.',
        'DNS_NO_RESULT' => 'TXT DNS lookup returned no reliable result.',
        'SPF_NONE' => 'No TXT record with v=spf1 prefix detected.',
        'SPF_NONE_REMEDIATION' => 'Publish exactly one SPF record for this sending domain.',
        'SPF_ISSUE_MISSING' => 'No SPF record with v=spf1 was detected.',
        'SPF_ISSUE_MISSING_EVIDENCE' => 'No TXT record with SPF version marker was found.',
        'SPF_ISSUE_MISSING_REMEDIATION' => 'Publish one SPF TXT record for this sender domain.',
        'SPF_MULTIPLE' => 'Detected more than one TXT record starting with v=spf1.',
        'SPF_MULTIPLE_REMEDIATION' => 'Merge policy terms into one single SPF record.',
        'SPF_ISSUE_MULTIPLE' => 'Multiple SPF records detected.',
        'SPF_ISSUE_MULTIPLE_EVIDENCE' => 'More than one TXT record starts with v=spf1.',
        'SPF_ISSUE_MULTIPLE_REMEDIATION' => 'Keep exactly one SPF TXT record.',
        'SPF_PLUS_ALL' => 'SPF term +all detected.',
        'SPF_PLUS_ALL_REMEDIATION' => 'Replace +all with a restrictive policy after validating legitimate senders.',
        'SPF_ISSUE_PLUS_ALL' => 'SPF contains +all.',
        'SPF_ISSUE_PLUS_ALL_EVIDENCE' => 'SPF term +all allows all sending hosts.',
        'SPF_ISSUE_PLUS_ALL_REMEDIATION' => 'Replace +all with a restrictive policy.',
        'SPF_COMPLEX_REMEDIATION' => 'Review include/redirect chains and avoid recursive or overly complex SPF structures.',
        'SPF_COMPLEX_LIMITATIONS' => 'String-level SPF analysis only; no full recursive DNS evaluation is performed.',
        'SPF_ISSUE_COMPLEX' => 'SPF complexity hint',
        'SPF_ISSUE_COMPLEX_REMEDIATION' => 'Review include/redirect terms and simplify SPF structure when possible.',
        'SPF_INCLUDE_RECURSION' => 'SPF include points to the same domain and may recurse.',
        'SPF_REDIRECT_RECURSION' => 'SPF redirect points to the same domain and may recurse.',
        'SPF_MULTIPLE_REDIRECTS' => 'SPF contains multiple redirect= terms.',
        'SPF_REDIRECT_WITH_INCLUDES' => 'SPF combines redirect= with several include mechanisms.',
        'SPF_LOOKUP_COUNT' => 'Heuristic SPF DNS-triggering mechanism count: {number}.',
        'SPF_LOOKUP_REMEDIATION' => 'Reduce includes/mechanisms and validate effective DNS resolution behaviour.',
        'SPF_LOOKUP_LIMITATIONS' => 'Heuristic count only; full recursive SPF evaluation is not performed.',
        'SPF_ISSUE_LOOKUPS' => 'SPF lookup complexity appears high.',
        'SPF_ISSUE_LOOKUPS_EVIDENCE' => 'Heuristic DNS-triggering mechanism count is {number} (more than 10).',
        'SPF_ISSUE_LOOKUPS_REMEDIATION' => 'Reduce DNS-triggering mechanisms and verify recursive SPF evaluation paths.',
        'SPF_VALID' => 'One SPF record detected without +all. Heuristic DNS-triggering mechanism count: {number}.',
        'DMARC_NONE_FOUND' => 'No TXT record with v=DMARC1 prefix detected.',
        'DMARC_NONE_FOUND_REMEDIATION' => 'Publish a DMARC record and review policy rollout by monitoring alignment results.',
        'DMARC_ISSUE_MISSING' => 'No DMARC record with v=DMARC1 was detected.',
        'DMARC_ISSUE_MISSING_EVIDENCE' => 'No TXT record with DMARC version marker was found.',
        'DMARC_ISSUE_MISSING_REMEDIATION' => 'Publish one DMARC TXT record for this sender domain.',
        'DMARC_MULTIPLE' => 'Detected more than one TXT record starting with v=DMARC1.',
        'DMARC_MULTIPLE_REMEDIATION' => 'Keep a single DMARC TXT record for the domain.',
        'DMARC_ISSUE_MULTIPLE' => 'Multiple DMARC records detected.',
        'DMARC_ISSUE_MULTIPLE_EVIDENCE' => 'More than one TXT record starts with v=DMARC1.',
        'DMARC_ISSUE_MULTIPLE_REMEDIATION' => 'Keep exactly one DMARC TXT record.',
        'DMARC_INVALID' => 'DMARC tag p is absent or malformed.',
        'DMARC_INVALID_REMEDIATION' => 'Set a valid p=none|quarantine|reject policy.',
        'DMARC_ISSUE_INVALID' => 'DMARC p= policy is missing or invalid.',
        'DMARC_ISSUE_INVALID_EVIDENCE' => 'DMARC record has no valid p= policy tag.',
        'DMARC_ISSUE_INVALID_REMEDIATION' => 'Set p=none, p=quarantine or p=reject.',
        'DMARC_POLICY_NONE' => 'DMARC policy tag p=none detected.',
        'DMARC_POLICY_NONE_REMEDIATION' => 'After validating legitimate senders and alignment, consider stronger DMARC policy.',
        'DMARC_POLICY_NONE_LIMITATIONS' => 'Policy hardening should follow monitored traffic analysis, not blanket escalation.',
        'DMARC_ISSUE_POLICY_NONE' => 'DMARC policy is set to p=none (monitoring only).',
        'DMARC_ISSUE_POLICY_NONE_EVIDENCE' => 'DMARC policy p=none does not enforce reject/quarantine for spoofed mail.',
        'DMARC_ISSUE_POLICY_NONE_REMEDIATION' => 'After sender alignment review, consider p=quarantine or p=reject.',
        'DMARC_VALID' => 'DMARC policy tag present with value {policy}.',
        'ENDPOINT_MISSING' => 'Public HTTPS target URL could not be derived from configured base URL.',
        'ENDPOINT_IMPACT' => 'Transport behaviour cannot be assessed without a valid public destination.',
        'ENDPOINT_REMEDIATION' => 'Configure a valid public base URL and ensure it resolves publicly.',
        'ENDPOINT_LIMITATIONS' => 'Check is intentionally restricted to validated public targets.',
        'CERTIFICATE_BUDGET' => 'Shared execution budget expired before certificate probe.',
        'CERTIFICATE_UNPARSED' => 'TLS handshake succeeded but X.509 parse did not return required fields.',
        'CERTIFICATE_EXPIRED' => 'Peer certificate expired {days} day(s) ago.',
        'CERTIFICATE_EXPIRING' => 'Peer certificate valid for {days} more day(s).',
        'CERTIFICATE_VALID' => 'Peer verification succeeded, certificate valid for {days} day(s), chain entries: {number}.',
        'CERTIFICATE_REJECTED' => 'Destination rejected by public endpoint validation.',
        'CERTIFICATE_CONNECTION_FAILED' => 'TLS connection failed before a trusted peer certificate could be confirmed.',
        'CERTIFICATE_IMPACT' => 'Certificate issues can break confidentiality, authenticity or user trust.',
        'CERTIFICATE_REMEDIATION' => 'Use a valid certificate chain for the public hostname and renew before expiry.',
        'CERTIFICATE_LIMITATIONS' => 'Single endpoint probe; alternate hostnames and edge paths may differ.',
        'HEADERS_BUDGET' => 'Execution budget expired before external header probe.',
        'HEADERS_REJECTED' => 'Destination was rejected by public URL validation.',
        'HEADERS_INCOMPLETE' => 'Header probe did not return complete response headers.',
        'HEADERS_HSTS_MISSING' => 'Strict-Transport-Security missing.',
        'HEADERS_NOSNIFF_MISSING' => 'X-Content-Type-Options missing or not set to nosniff.',
        'HEADERS_REFERRER_MISSING' => 'Referrer-Policy missing.',
        'HEADERS_FRAMING_MISSING' => 'No framing protection (X-Frame-Options or CSP frame-ancestors) detected.',
        'HEADERS_PRESENT' => 'HSTS, nosniff, Referrer-Policy and framing protection detected.',
        'HEADERS_IMPACT' => 'Missing headers can weaken browser-side transport and content protections.',
        'HEADERS_REMEDIATION' => 'Configure baseline security headers at app and edge layers, then verify effective delivery.',
        'HEADERS_LIMITATIONS' => 'Single response sample only; other routes and caches may differ.',
        'HEADERS_UNTESTED_IMPACT' => 'Security header and cookie posture remains unassessed.',
        'HEADERS_UNTESTED_REMEDIATION' => 'Retry against an explicitly reachable public endpoint.',
        'HEADERS_UNTESTED_LIMITATIONS' => 'Network and destination validation safeguards may intentionally block this check.',
        'COOKIES_NONE' => 'No cookie names matching session heuristics were present.',
        'COOKIES_NONE_IMPACT' => 'Session cookie policy cannot be assessed from this response.',
        'COOKIES_NONE_REMEDIATION' => 'Probe an authenticated/session-establishing flow or mark check as not applicable.',
        'COOKIES_NONE_LIMITATIONS' => 'Not every endpoint sets session cookies; result is not a pass/fail claim.',
        'COOKIES_SECURE_MISSING' => 'Secure missing',
        'COOKIES_HTTPONLY_MISSING' => 'HttpOnly missing',
        'COOKIES_SAMESITE_MISSING' => 'SameSite missing',
        'COOKIES_PRESENT' => 'Observed session-like cookies include Secure, HttpOnly and SameSite.',
        'COOKIES_IMPACT' => 'Missing cookie flags can increase exposure to session theft and CSRF risks.',
        'COOKIES_REMEDIATION' => 'Set Secure, HttpOnly and context-appropriate SameSite for session cookies.',
        'COOKIES_LIMITATIONS' => 'Heuristic cookie-name matching and single-response sampling.',
        'REDIRECT_INCOMPLETE' => 'Destination validation failed or response headers were incomplete.',
        'REDIRECT_FOUND' => 'Single unambiguous HTTPS Location header observed for HTTP request.',
        'REDIRECT_MISSING' => 'No direct, valid single-step HTTPS redirect was observed.',
        'REDIRECT_IMPACT' => 'Missing direct HTTPS redirect can allow insecure entry points and downgrade risks.',
        'REDIRECT_REMEDIATION' => 'Configure a canonical single-step redirect from HTTP to HTTPS.',
        'REDIRECT_LIMITATIONS' => 'Single endpoint probe; CDN/proxy path variants are not exhaustively covered.',
        'BUDGET_EXCEEDED' => 'Global healthcheck execution budget was exceeded before completion.',
        'BUDGET_IMPACT' => 'Report is incomplete; unexecuted checks must not be interpreted as passed.',
        'BUDGET_REMEDIATION' => 'Run checks explicitly, adjust scheduling, or split expensive checks.',
        'BUDGET_LIMITATIONS' => 'Budget is a cooperative execution bound, not a full isolation sandbox.',
        'TARGET_EMAIL' => 'Config: Email.admin_email',
    ];

    /** Patterns of placeholders that may contain spaces or be empty; all others are single words. */
    private const array PLACEHOLDERS = [
        'files' => '.+',
        'product' => '.+',
        'installed' => '[^;]*',
        'latest' => '[^;]*',
        'eol' => '[^;]*',
    ];

    /** Fields of a health result that hold prose. */
    private const array TEXT_FIELDS = ['message', 'target', 'evidence', 'impact', 'remediation', 'limitations'];

    /** Translates the prose of one result; IDs, states and all other values stay as they are. */
    public function translateRow(array $row): array
    {
        foreach (self::TEXT_FIELDS as $field) {
            if (isset($row[$field])) {
                $row[$field] = $this->translate((string) $row[$field]);
            }
        }
        return $row;
    }

    /** Translates a text, also when it consists of several known texts; returns it unchanged otherwise. */
    public function translate(string $text): string
    {
        return $text === '' ? '' : $this->translateKnown($text) ?? $text;
    }

    /** Returns the display name of a source, e.g. "external". */
    public function sourceLabel(string $source): string
    {
        return $this->valueLabel('SOURCE_', $source);
    }

    /** Returns the display name of a state, e.g. "Not testable". */
    public function stateLabel(string $state): string
    {
        return $this->valueLabel('STATE_', $state);
    }

    /** Returns the display name of a severity or priority, e.g. "High". */
    public function levelLabel(string $level): string
    {
        return $this->valueLabel('LEVEL_', $level);
    }

    /** @return array<string, string> */
    public function provideI18nEntities(): array
    {
        $entities = [];
        foreach (self::VALUES + self::TEXTS as $key => $text) {
            $entities[self::class . '.' . $key] = $text;
        }
        return $entities;
    }

    /** Looks up the display name of a value and falls back to the value itself. */
    private function valueLabel(string $prefix, string $value): string
    {
        $key = $prefix . strtoupper($value);
        return isset(self::VALUES[$key]) ? _t(self::class . '.' . $key, self::VALUES[$key]) : $value;
    }

    /** Returns null unless the whole text can be translated, so no half-translated text is shown. */
    private function translateKnown(string $text): ?string
    {
        foreach (self::TEXTS as $key => $english) {
            $values = $this->match($english, $text);
            if ($values !== null) {
                return _t(self::class . '.' . $key, $english, $values);
            }
        }
        foreach (self::TEXTS as $key => $english) {
            foreach ([' ', '; '] as $separator) {
                if (!str_starts_with($text, $english . $separator)) {
                    continue;
                }
                $rest = $this->translateKnown(substr($text, strlen($english . $separator)));
                if ($rest !== null) {
                    return _t(self::class . '.' . $key, $english) . $separator . $rest;
                }
            }
        }
        return null;
    }

    /**
     * Compares a text with an English source text and returns the placeholder values, or null without a match.
     *
     * @return array<string, string>|null
     */
    private function match(string $english, string $text): ?array
    {
        if (!str_contains($english, '{')) {
            return $english === $text ? [] : null;
        }
        $pattern = preg_replace_callback(
            '/\\\\\{(\w+)\\\\\}/',
            static fn(array $found): string => sprintf('(?<%s>%s)', $found[1], self::PLACEHOLDERS[$found[1]] ?? '\S+'),
            preg_quote($english, '/')
        );
        return preg_match('/\A' . $pattern . '\z/Du', $text, $values) === 1
            ? array_filter($values, 'is_string', ARRAY_FILTER_USE_KEY)
            : null;
    }
}
