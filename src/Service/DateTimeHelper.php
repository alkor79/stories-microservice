<?php
namespace App\Service;

use DateTime;

class DateTimeHelper
{
    public function getTimeDifferenceText(\DateTimeInterface $from, \DateTimeInterface $to = null): string
    {
        $to = $to ?? new \DateTime();
        
        $interval = $from->diff($to);
        
        if ($interval->y > 0) {
            return $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
        }
        if ($interval->m > 0) {
            return $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
        }
        if ($interval->d > 0) {
            return $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
        }
        if ($interval->h > 0) {
            $text = $interval->h . ' hour' . ($interval->h > 1 ? 's' : '');
            if ($interval->i > 0) {
                $text .= ' and ' . $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
            }
            return $text . ' ago';
        }
        if ($interval->i > 0) {
            return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
        }
        
        return 'just now';
    }

     public function getTimeLeftText(\DateTimeInterface $from, \DateTimeInterface $to = null): string
    {
        $to = $to ?? new \DateTime();
        
        $interval = $to->diff($from);
        $text = "";
        if ($interval->h > 0) {
            $text .= $interval->h . ' h' . ($interval->h > 1 ? ' ' : '');

            if ($interval->i > 0) {
                $text .= ' ' . $interval->i . ' m' . ($interval->i > 1 ? ' ' : '');
            }
            return $text . ' ';
        }
        if ($interval->i > 0) {
            return $interval->i . ' m' . ($interval->i > 1 ? '' : '') . ' ';
        }
        
        return '';
    }

    public function isExpired(\DateTimeInterface $expire):bool{
       $now = new DateTime();
       return ($expire < $now);
    }

    public function canReactivate(\DateTimeInterface $expire):bool{
        $threshHold = new dateTime("-2 days");
        $now = new DateTime();
        return (($expire > $threshHold) && ($expire < $now ));
    }
}