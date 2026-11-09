<?php

namespace App\Tests\Service;

use App\Service\DateTimeHelper;
use DateTime;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class DateTimeHelperTest extends TestCase
{
    private DateTimeHelper $helper;

    protected function setUp(): void
    {
        $this->helper = new DateTimeHelper();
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

        self::assertSame('just now', $this->helper->getTimeDifferenceText($from));
    }

    public function testGetTimeDifferenceTextReturnsMinutesWhenUnderAnHour(): void
    {
        $from = $this->madrid('-5 minutes');

        self::assertSame('5 minutes ago', $this->helper->getTimeDifferenceText($from));
    }

    public function testGetTimeDifferenceTextReturnsHoursAndMinutes(): void
    {
        $to = $this->madrid('now');
        $from = (clone $to)->modify('-2 hours -10 minutes');

        self::assertSame('2 hours and 10 minutes ago', $this->helper->getTimeDifferenceText($from, $to));
    }

    public function testGetTimeDifferenceTextComparesRealInstantsAcrossTimezones(): void
    {
        // The same instant expressed in UTC must give the same answer as in Madrid time.
        $to = $this->madrid('now');
        $from = (clone $to)->modify('-5 minutes')->setTimezone(new DateTimeZone('UTC'));

        self::assertSame('5 minutes ago', $this->helper->getTimeDifferenceText($from, $to));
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
}
