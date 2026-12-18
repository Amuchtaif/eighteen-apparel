<?php

namespace Core;

use DateTimeImmutable;
use DateTimeZone;
use JsonSerializable;

class DateTimeHelper implements JsonSerializable
{
    private DateTimeImmutable $dt;

    public function __construct(string|DateTimeImmutable|null $time = 'now', ?DateTimeZone $tz = null)
    {
        $tz = $tz ?? new DateTimeZone(date_default_timezone_get() ?: 'Asia/Jakarta');
        if ($time instanceof DateTimeImmutable) {
            $this->dt = $time->setTimezone($tz);
        } elseif ($time === null || $time === '' || $time === 'now') {
            $this->dt = new DateTimeImmutable('now', $tz);
        } else {
            $this->dt = new DateTimeImmutable($time, $tz);
        }
    }

    public static function now(): self
    {
        return new self('now');
    }

    public static function today(): self
    {
        return (new self('now'))->startOfDay();
    }

    public static function parse(string|self|DateTimeImmutable $time): self
    {
        if ($time instanceof self) {
            return $time->copy();
        }
        if ($time instanceof DateTimeImmutable) {
            return new self($time);
        }
        return new self($time);
    }

    public function copy(): self
    {
        return new self($this->dt);
    }

    public function startOfDay(): self
    {
        return new self($this->dt->setTime(0, 0, 0));
    }

    public function setDate(int $year, int $month, int $day): self
    {
        return new self($this->dt->setDate($year, $month, $day));
    }

    public function addMinutes(int $minutes): self
    {
        return new self($this->dt->modify(($minutes >= 0 ? '+' : '') . $minutes . ' minutes'));
    }

    public function addDays(int $days): self
    {
        return new self($this->dt->modify(($days >= 0 ? '+' : '') . $days . ' days'));
    }

    public function greaterThan(self $other): bool
    {
        return $this->dt > $other->dt;
    }

    public function isPast(): bool
    {
        return $this->dt < (new DateTimeImmutable('now', $this->dt->getTimezone()));
    }

    public function isSameDay(self $other): bool
    {
        return $this->dt->format('Y-m-d') === $other->dt->format('Y-m-d');
    }

    public function isToday(): bool
    {
        return $this->dt->format('Y-m-d') === (new DateTimeImmutable('now', $this->dt->getTimezone()))->format('Y-m-d');
    }

    public function diffInMinutes(self $other, bool $absolute = true): int
    {
        $diff = intdiv($other->dt->getTimestamp() - $this->dt->getTimestamp(), 60);
        return $absolute ? abs($diff) : $diff;
    }

    public function diffInDays(self $other, bool $absolute = true): int
    {
        $diff = intdiv($other->dt->getTimestamp() - $this->dt->getTimestamp(), 86400);
        return $absolute ? abs($diff) : $diff;
    }

    public function toDateString(): string
    {
        return $this->dt->format('Y-m-d');
    }

    public function toDateTimeString(): string
    {
        return $this->dt->format('Y-m-d H:i:s');
    }

    public function format(string $format): string
    {
        return $this->dt->format($format);
    }

    public function translatedFormat(string $format): string
    {
        $months = [
            'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
            'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
            'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
            'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
            'Jan' => 'Jan', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Apr',
            'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Agu', 'Sep' => 'Sep',
            'Oct' => 'Okt', 'Nov' => 'Nov', 'Dec' => 'Des',
        ];
        $days = [
            'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu',
            'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam',
            'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min',
        ];
        $str = $this->dt->format($format);
        return strtr($str, $months + $days);
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'year' => (int) $this->dt->format('Y'),
            'month' => (int) $this->dt->format('m'),
            'day' => (int) $this->dt->format('d'),
            default => null,
        };
    }

    public function __toString(): string
    {
        return $this->toDateTimeString();
    }

    public function jsonSerialize(): string
    {
        return $this->dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.000000\Z');
    }
}
