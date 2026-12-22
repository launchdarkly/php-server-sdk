<?php

namespace LaunchDarkly\Tests\Impl\Evaluation;

use LaunchDarkly\Impl\Evaluation\Operators;
use PHPUnit\Framework\TestCase;

class OperatorsTest extends TestCase
{
    public function testIn()
    {
        $this->assertTrue(Operators::apply("in", "A string to match", "A string to match"));
        $this->assertFalse(Operators::apply("in", "A string to match", true));
        $this->assertTrue(Operators::apply("in", 34, 34));
        $this->assertTrue(Operators::apply("in", 34, 34.0));
        $this->assertFalse(Operators::apply("in", 34, true));
        $this->assertTrue(Operators::apply("in", false, false));
        $this->assertTrue(Operators::apply("in", true, true));
        $this->assertFalse(Operators::apply("in", true, false));
        $this->assertFalse(Operators::apply("in", false, true));
    }

    public function testInDoesNotCoerceStringsAndNumbers()
    {
        $this->assertFalse(Operators::apply("in", "1", 1));
        $this->assertFalse(Operators::apply("in", 1, "1"));
        $this->assertFalse(Operators::apply("in", "1.0", "1"));
        $this->assertFalse(Operators::apply("in", "007", "7"));
        $this->assertFalse(Operators::apply("in", "1e3", "1000"));
        $this->assertFalse(Operators::apply("in", " 1", "1"));
    }

    public function testStartsWith()
    {
        $this->assertTrue(Operators::apply("startsWith", "start", "start"));
        $this->assertTrue(Operators::apply("startsWith", "start plus more", "start"));
        $this->assertFalse(Operators::apply("startsWith", "does not contain", "start"));
        $this->assertFalse(Operators::apply("startsWith", "does not start with", "start"));
    }

    public function testEndsWith()
    {
        $this->assertTrue(Operators::apply("endsWith", "end", "end"));
        $this->assertTrue(Operators::apply("endsWith", "something somethingend", "end"));
        $this->assertFalse(Operators::apply("endsWith", "does not contain", "end"));
        $this->assertFalse(Operators::apply("endsWith", "does not end with", "end"));
    }

    public function testMatches()
    {
        $this->assertTrue(Operators::apply("matches", "anything", ".*"));
        $this->assertTrue(Operators::apply("matches", "darn", "(\\W|^)(baloney|darn|drat|fooey|gosh\\sdarnit|heck)(\\W|$)"));
    }

    public function testMatchesWithParenthesesInCharacterClasses()
    {
        $this->assertTrue(Operators::apply('matches', 'Mozilla(X11)', 'Mozilla\([^)]+\)'));
        $this->assertFalse(Operators::apply('matches', 'Mozilla()', 'Mozilla\([^)]+\)'));
        $this->assertTrue(Operators::apply('matches', '(a', '^[(]a'));
        $this->assertTrue(Operators::apply('matches', 'a)', '^a[)]$'));
    }

    public function testMatchesWithSlashes()
    {
        $this->assertTrue(Operators::apply('matches', 'https://example.com/foo', '^https://example\.com/foo$'));
        $this->assertTrue(Operators::apply('matches', 'https://example.com/foo', '^https:\/\/example\.com\/foo$'));
        $this->assertTrue(Operators::apply('matches', 'a\/b', '^a\\\\/b$'));
        $this->assertTrue(Operators::apply('matches', 'a\/b', '^a\\\\\/b$'));
    }

    public function testMatchesWithQuotedSlashes()
    {
        $this->assertTrue(Operators::apply('matches', 'a/b', '^\Qa/b\E$'));
        $this->assertFalse(Operators::apply('matches', 'a\/b', '^\Qa/b\E$'));
    }

    public function testMatchesWithQuotedParentheses()
    {
        $this->assertTrue(Operators::apply('matches', '(', '^\Q(\E$'));
        $this->assertTrue(Operators::apply('matches', ')', '^\Q)\E$'));
    }

    public function testMatchesWithInvalidPatternReturnsFalse()
    {
        $this->assertFalse(@Operators::apply('matches', '(', '('));
        $this->assertFalse(@Operators::apply('matches', '[', '['));
        $this->assertFalse(@Operators::apply('matches', 'a\\', 'a\\'));
    }

    public function testMatchesWithRawDelimiterByteReturnsFalse()
    {
        // The pattern delimiter is a raw 0x01 byte, so a pattern that contains one does not compile.
        $this->assertFalse(@Operators::apply('matches', "a\x01b", "a\x01b"));
        // The escape sequence \x01 is not the raw byte, so it still matches.
        $this->assertTrue(Operators::apply('matches', "a\x01b", 'a\x01b'));
    }

    public function testParseTime()
    {
        $this->assertEquals(0, Operators::parseTime(0));
        $this->assertEquals(100, Operators::parseTime(100));
        $this->assertEquals(100, Operators::parseTime(100));
        $this->assertEquals(1000, Operators::parseTime("1970-01-01T00:00:01Z"));
        $this->assertEquals(1001, Operators::parseTime("1970-01-01T00:00:01.001Z"));


        $this->assertEquals(null, Operators::parseTime(null));
        $this->assertEquals(null, Operators::parseTime(true));
        $this->assertEquals(null, Operators::parseTime(""));
        $this->assertEquals(null, Operators::parseTime("100"));
        $this->assertEquals(null, Operators::parseTime("NOT A REAL TIMESTAMP"));
        $this->assertEquals(null, Operators::parseTime("1970-01-01"));    // RFC3339 requires both date and time
        $this->assertEquals(null, Operators::parseTime("00:00:01.001Z")); // ditto
        $this->assertEquals(null, Operators::parseTime([]));
    }

    /**
     * @testWith ["1970-01-01T00:00:01.1234Z", 1123]
     *           ["1970-01-01T00:00:01.12345Z", 1123]
     *           ["1970-01-01T00:00:01.123456Z", 1123]
     *           ["1970-01-01T00:00:01.1234567Z", 1123]
     *           ["1970-01-01T00:00:01.123456789Z", 1123]
     *           ["1970-01-01T00:00:01.999999999Z", 1999]
     *           ["1970-01-01T09:00:01.123456+09:00", 1123]
     *           ["1969-12-31T19:00:01.1234567-05:00", 1123]
     */
    public function testParseTimeWithMoreThanThreeFractionDigits(string $input, int $expected)
    {
        // LaunchDarkly accepts up to nine fractional digits. Digits below milliseconds are truncated.
        $this->assertSame($expected, Operators::parseTime($input));
    }

    /**
     * @testWith ["1970-01-01T00:00:01.Z"]
     *           ["1970-01-01T00:00:01.123456"]
     *           ["1970-01-01T00:00.123456Z"]
     *           ["1970-01-01 00:00:01.123456Z"]
     *           ["1970-01-01T00:00:01.1234567890Z"]
     *           ["1970-01-01T00:00:01.1234567890123Z"]
     */
    public function testParseTimeRejectsMalformedTimestampWithFraction(string $input)
    {
        $this->assertNull(Operators::parseTime($input));
    }

    public function testDateOperatorsCompareTimestampsWithMicroseconds()
    {
        $this->assertTrue(Operators::apply('before', '2020-01-01T00:00:00.123456Z', '2020-01-01T00:00:00.124Z'));
        $this->assertTrue(Operators::apply('after', '2020-01-01T00:00:00.125999Z', '2020-01-01T00:00:00.124Z'));
        $this->assertFalse(Operators::apply('before', '2020-01-01T00:00:00.123456789Z', '2020-01-01T00:00:00.123Z'));
    }

    public function testDateOperatorsAcceptTheUnixEpochAsEitherOperand()
    {
        $this->assertTrue(Operators::apply('before', 0, 1000));
        $this->assertTrue(Operators::apply('before', '1970-01-01T00:00:00Z', '2020-01-01T00:00:00Z'));
        $this->assertTrue(Operators::apply('after', 1000, 0));
        $this->assertTrue(Operators::apply('after', '2020-01-01T00:00:00Z', '1970-01-01T00:00:00Z'));
        $this->assertFalse(Operators::apply('before', 0, 0));
        $this->assertFalse(Operators::apply('after', 0, 0));
        $this->assertFalse(Operators::apply('after', 0, 1000));
    }

    public function testParseTimeRejectsNonFiniteNumbers()
    {
        $this->assertNull(Operators::parseTime(NAN));
        $this->assertNull(Operators::parseTime(INF));
        $this->assertNull(Operators::parseTime(-INF));
        $this->assertSame(1000, Operators::parseTime(1000.9));
    }

    public function testDateOperatorsDoNotTreatNonFiniteNumbersAsTheUnixEpoch()
    {
        $this->assertFalse(Operators::apply('before', NAN, 1000));
        $this->assertFalse(Operators::apply('before', -INF, 1000));
        $this->assertFalse(Operators::apply('after', 1000, INF));
        $this->assertFalse(Operators::apply('after', 1000, NAN));
    }

    public function testSemVer()
    {
        $this->assertTrue(Operators::apply("semVerEqual", "2.0.0", "2.0.0"));
        $this->assertTrue(Operators::apply("semVerEqual", "2.0", "2.0.0"));
        $this->assertTrue(Operators::apply("semVerEqual", "2", "2.0.0"));
        $this->assertTrue(Operators::apply("semVerEqual", "2-rc1", "2.0.0-rc1"));
        $this->assertTrue(Operators::apply("semVerEqual", "2+build2", "2.0.0+build2"));
        $this->assertFalse(Operators::apply("semVerEqual", "2.0.0", "2.0.1"));
        $this->assertTrue(Operators::apply("semVerLessThan", "2.0.0", "2.0.1"));
        $this->assertTrue(Operators::apply("semVerLessThan", "2.0", "2.0.1"));
        $this->assertFalse(Operators::apply("semVerLessThan", "2.0.1", "2.0.0"));
        $this->assertTrue(Operators::apply("semVerLessThan", "2.0.0-rc", "2.0.0"));
        $this->assertTrue(Operators::apply("semVerLessThan", "2.0.0-rc", "2.0.0-rc.beta"));
        $this->assertTrue(Operators::apply("semVerGreaterThan", "2.0.1", "2.0.0"));
        $this->assertFalse(Operators::apply("semVerGreaterThan", "2.0.0", "2.0.1"));
        $this->assertTrue(Operators::apply("semVerGreaterThan", "2.0.0-rc.1", "2.0.0-rc.0"));
        $this->assertFalse(Operators::apply("semVerLessThan", "2.0.0", "xbad%ver"));
        $this->assertFalse(Operators::apply("semVerGreaterThan", "2.0.0", "xbad%ver"));

        // numeric values are always invalid - must be a string
        $this->assertFalse(Operators::apply("semVerEqual", 2, "2.0.0"));
        $this->assertFalse(Operators::apply("semVerLessThan", 2, "2.0.1"));
        $this->assertFalse(Operators::apply("semVerGreaterThan", 3, "2.0.1"));
    }

    public function comparisonOperators(): array
    {
        return [
            ["lessThan", 100, 200, true],
            ["lessThan", 200, 100, false],
            ["lessThan", 100, 100, false],
            ["lessThan", "100", 200, false],
            ["lessThan", "100", "200", false],
            ["lessThan", 100, "200", false],
            ["lessThan", 100, true, false],
            ["lessThan", true, 100, false],
            ["lessThan", true, true, false],

            ["lessThanOrEqual", 100, 200, true],
            ["lessThanOrEqual", 200, 100, false],
            ["lessThanOrEqual", 100, 100, true],
            ["lessThanOrEqual", "100", 200, false],
            ["lessThanOrEqual", "100", "200", false],
            ["lessThanOrEqual", 100, "200", false],
            ["lessThanOrEqual", 100, true, false],
            ["lessThanOrEqual", true, 100, false],
            ["lessThanOrEqual", true, true, false],

            ["greaterThan", 100, 200, false],
            ["greaterThan", 200, 100, true],
            ["greaterThan", 100, 100, false],
            ["greaterThan", "100", 200, false],
            ["greaterThan", "100", "200", false],
            ["greaterThan", 100, "200", false],
            ["greaterThan", 100, true, false],
            ["greaterThan", true, 100, false],
            ["greaterThan", true, true, false],

            ["greaterThanOrEqual", 100, 200, false],
            ["greaterThanOrEqual", 200, 100, true],
            ["greaterThanOrEqual", 100, 100, true],
            ["greaterThanOrEqual", "100", 200, false],
            ["greaterThanOrEqual", "100", "200", false],
            ["greaterThanOrEqual", 100, "200", false],
            ["greaterThanOrEqual", 100, true, false],
            ["greaterThanOrEqual", true, 100, false],
            ["greaterThanOrEqual", true, true, false]
        ];
    }

    /**
     * @dataProvider comparisonOperators
     */
    public function testComparisonOperators($operator, $lhs, $rhs, $expected)
    {
        $this->assertEquals($expected, Operators::apply($operator, $lhs, $rhs));
    }
}
