<?php

declare(strict_types=1);

namespace LaunchDarkly\Impl\Evaluation;

use DateTime;
use DateTimeInterface;
use Exception;
use LaunchDarkly\Impl\SemanticVersion;
use LaunchDarkly\Impl\Util;

/**
 * Internal class used in feature flag evaluations.
 *
 * @ignore
 * @internal
 */
class Operators
{
    /** @var string */
    const RFC3339 = 'Y-m-d\TH:i:s.uP';

    /** @var string */
    const VERSION_NUMBERS_REGEX = '/^\\d+(\\.\\d+)?(\\.\\d+)?/';

    /**
     * The PCRE delimiter for the "matches" operator.
     *
     * PHP requires a delimiter around each pattern. A pattern from flag data can contain
     * "/" or brackets. A delimiter of "/" or "(" would make it necessary to rewrite the
     * pattern, and escaping is not reliable inside \Q...\E. This control character does
     * not occur in realistic patterns, so the pattern goes to PCRE unchanged. A pattern
     * that contains a raw 0x01 byte does not compile, and the clause does not match.
     *
     * @var string
     */
    private const MATCHES_DELIMITER = "\x01";

    public static function apply(?string $op, mixed $u, mixed $c): bool
    {
        try {
            if ($u === null || $c === null) {
                return false;
            }
            switch ($op) {
                case "in":
                    if ($u === $c) {
                        return true;
                    }
                    if (self::is_numeric($u) && self::is_numeric($c)) {
                        return $u == $c;
                    }
                    break;
                case "endsWith":
                    if (is_string($u) && is_string($c)) {
                        return $c === "" || (($temp = strlen($u) - strlen($c)) >= 0 && strpos($u, $c, $temp) !== false);
                    }
                    break;
                case "startsWith":
                    if (is_string($u) && is_string($c)) {
                        return strpos($u, $c) === 0;
                    }
                    break;
                case "matches":
                    if (is_string($u) && is_string($c)) {
                        $d = self::MATCHES_DELIMITER;
                        return preg_match($d . $c . $d, $u) === 1;
                    }
                    break;
                case "contains":
                    if (is_string($u) && is_string($c)) {
                        return strpos($u, $c) !== false;
                    }
                    break;
                case "lessThan":
                    if (self::is_numeric($u) && self::is_numeric($c)) {
                        return $u < $c;
                    }
                    break;
                case "lessThanOrEqual":
                    if (self::is_numeric($u) && self::is_numeric($c)) {
                        return $u <= $c;
                    }
                    break;
                case "greaterThan":
                    if (self::is_numeric($u) && self::is_numeric($c)) {
                        return $u > $c;
                    }
                    break;
                case "greaterThanOrEqual":
                    if (self::is_numeric($u) && self::is_numeric($c)) {
                        return $u >= $c;
                    }
                    break;
                case "before":
                    $uTime = self::parseTime($u);
                    if ($uTime !== null) {
                        $cTime = self::parseTime($c);
                        if ($cTime !== null) {
                            return $uTime < $cTime;
                        }
                    }
                    break;
                case "after":
                    $uTime = self::parseTime($u);
                    if ($uTime !== null) {
                        $cTime = self::parseTime($c);
                        if ($cTime !== null) {
                            return $uTime > $cTime;
                        }
                    }
                    break;
                case "semVerEqual":
                    return self::semver_operator($u, $c, 0);
                case "semVerLessThan":
                    return self::semver_operator($u, $c, -1);
                case "semVerGreaterThan":
                    return self::semver_operator($u, $c, 1);
            }
        } catch (Exception $ignored) {
        }
        return false;
    }

    private static function semver_operator(mixed $u, mixed $c, int $expectedComparisonResult): bool
    {
        if (!is_string($u) || !is_string($c)) {
            return false;
        }
        $uVer = self::parseSemVer($u);
        $cVer = self::parseSemVer($c);
        return ($uVer != null) && ($cVer != null) && $uVer->comparePrecedence($cVer) == $expectedComparisonResult;
    }

    /**
     * A stricter version of the built-in is_numeric checker.
     *
     * This version will check if the provided value is numeric, but isn't a
     * string. This helps us stay consistent with the way flag evaluations work
     * in more strictly typed languages.
     *
     * @param mixed $value
     * @return bool
     */
    public static function is_numeric(mixed $value): bool
    {
        return is_numeric($value) && !is_string($value);
    }

    /**
     * @param mixed $in
     * @return ?int
     */
    public static function parseTime(mixed $in): ?int
    {
        if (is_string($in)) {
            $dateTime = DateTime::createFromFormat(DateTimeInterface::RFC3339_EXTENDED, $in);
            if ($dateTime == null) {
                // try the same format but without fractional seconds
                $dateTime = DateTime::createFromFormat(DateTimeInterface::RFC3339, $in);
            }
            if ($dateTime == null) {
                // LaunchDarkly accepts up to nine fractional digits. The formats above take at most
                // three, and DateTime takes at most six. Truncate seven to nine digits to microseconds.
                // A fraction with more than nine digits stays unchanged, so the parse fails.
                $truncated = preg_replace('/(:\d{2}\.\d{6})\d{1,3}(?!\d)/', '$1', $in, 1);
                if (is_string($truncated)) {
                    $dateTime = DateTime::createFromFormat(self::RFC3339, $truncated);
                }
            }
            if ($dateTime == null) {
                return null;
            }
            return Util::dateTimeToUnixMillis($dateTime);
        }

        if (is_int($in)) {
            return $in;
        }

        if (is_float($in)) {
            // A cast to int changes NAN and INF to 0, which is the Unix epoch. Reject them.
            return is_finite($in) ? (int)$in : null;
        }

        if ($in instanceof DateTime) {
            return Util::dateTimeToUnixMillis($in);
        }

        return null;
    }

    public static function parseSemVer(string $in): ?SemanticVersion
    {
        try {
            return SemanticVersion::parse($in, true);
        } catch (\InvalidArgumentException $e) {
            return null;
        }
    }
}
