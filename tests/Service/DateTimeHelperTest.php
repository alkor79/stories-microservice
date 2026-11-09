<?php

namespace App\Tests\Service;

use App\Service\DateTimeHelper;
use DateInterval;
use DateTime;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class DateTimeHelperTest extends TestCase
{
    private DateTimeHelper $helper;

    protected function setUp(): void
    {
        $this->helper = new DateTimeHelper(new NullLogger());
    }

    private function madrid(string $time): DateTime
    {
        $dt = new DateTime($time, new DateTimeZone('Europe/Madrid'));
        // Zero out microseconds so interval math in the helper is deterministic.
        $dt->setTime((int) $dt->format('H'), (int) $dt->format('i'), (int) $dt->format('s'));

        return $dt;
    }

    public function testGetTimeDifferenceTextReturnsNowWhenNoTimeHasPassed(): void
    {
        $from = $this->madrid('now');

        self::assertSame('Ahora mismo', $this->helper->getTimeDifferenceText($from));
    }

    public function testGetTimeDifferenceTextReturnsMinutesWhenUnderAnHour(): void
    {
        $from = $this->madrid('-5 minutes');

        self::assertSame('Hace 5 min.', $this->helper->getTimeDifferenceText($from));
    }

    public function testGetTimeDifferenceTextReturnsHoursAndMinutes(): void
    {
        $to = $this->madrid('now');
        $from = (clone $to)->modify('-2 hours -10 minutes');

        self::assertSame('Hace 2h  y 10 min. ', $this->helper->getTimeDifferenceText($from, $to));
    }

    public function testGetTimeDifferenceTextIgnoresSourceTimezoneAndReusesWallClockDigits(): void
    {
        // The helper does not convert $from to Madrid time when its timezone differs;
        // it re-labels the same Y-m-d H:i:s digits as Europe/Madrid instead. Build $from
        // from $to's own wall-clock digits (tagged as UTC) so the test is independent of
        // whatever the real Madrid/UTC offset happens to be on the day it runs.
        $to = $this->madrid('now');
        $from = new DateTime($to->format('Y-m-d H:i:s'), new DateTimeZone('UTC'));
        $from->modify('-5 minutes');

        self::assertSame('Hace 5 min.', $this->helper->getTimeDifferenceText($from, $to));
    }

    public function testGetTimeLeftTextReturnsEmptyWithinTheSameMinute(): void
    {
        $now = $this->madrid('now');

        self::assertSame('', $this->helper->getTimeLeftText($now, $now));
    }

    public function testGetTimeLeftTextIsDirectionAgnosticForMinutes(): void
    {
        // diff() yields an absolute interval, so the method reports the same text whether
        // $from is 10 minutes in the future or 10 minutes in the past relative to $to.
        $to = $this->madrid('now');
        $plus10 = (clone $to)->modify('+10 minutes');
        $minus10 = (clone $to)->modify('-10 minutes');

        self::assertSame('10 m ', $this->helper->getTimeLeftText($plus10, $to));
        self::assertSame('10 m ', $this->helper->getTimeLeftText($minus10, $to));
    }

    public function testGetTimeLeftTextReturnsHoursAndMinutesRemaining(): void
    {
        $to = $this->madrid('now');
        $from = (clone $to)->modify('+3 hours +15 minutes');

        self::assertSame('3 h  15 m  ', $this->helper->getTimeLeftText($from, $to));
    }

    public function testIsExpiredReturnsTrueForPastDate(): void
    {
        self::assertTrue($this->helper->isExpired($this->madrid('-1 day')));
    }

    public function testIsExpiredReturnsFalseForFutureDate(): void
    {
        self::assertFalse($this->helper->isExpired($this->madrid('+1 day')));
    }

    public function testIsExpiredConvertsNonMadridTimezone(): void
    {
        $utcPast = new DateTime('-1 day', new DateTimeZone('UTC'));

        self::assertTrue($this->helper->isExpired($utcPast));
    }

    public function testCanReactivateIsTrueWithinTwoDayThreshold(): void
    {
        self::assertTrue($this->helper->canReactivate($this->madrid('-1 day')));
    }

    public function testCanReactivateIsFalseWhenExpiredTooLongAgo(): void
    {
        self::assertFalse($this->helper->canReactivate($this->madrid('-3 days')));
    }

    public function testCanReactivateIsFalseWhenNotYetExpired(): void
    {
        self::assertFalse($this->helper->canReactivate($this->madrid('+1 day')));
    }

    public function testGetExpirationReturnsDateTimeInTheFuture(): void
    {
        $now = $this->madrid('now');

        $expiration = $this->helper->getExpiration();

        self::assertInstanceOf(DateTime::class, $expiration);
        self::assertGreaterThan($now, $expiration);
    }

    public function testDifftoStringReturnsNowForZeroInterval(): void
    {
        self::assertSame('Ahora mismo', $this->helper->difftoString(new DateInterval('PT0S')));
    }

    public function testDifftoStringReturnsMinutesOnly(): void
    {
        self::assertSame('Hace 7 min.', $this->helper->difftoString(new DateInterval('PT7M')));
    }

    public function testDifftoStringReturnsHoursAndMinutes(): void
    {
        self::assertSame('Hace 1h  y 30 min. ', $this->helper->difftoString(new DateInterval('PT1H30M')));
    }

    public function testDifftoStringReturnsDaysHoursAndMinutes(): void
    {
        // Note the literal "día s" spacing below reflects a string-concatenation quirk
        // in difftoString() itself ('día ' . ($d > 1 ? 's' : '')), not a typo in the test.
        self::assertSame('Hace 2 día s 5h . ', $this->helper->difftoString(new DateInterval('P2DT5H')));
    }
}
