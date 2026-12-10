<?php

class DateMetier
{
    private const TIME_ZONE = 'Indian/Antananarivo';

    public static function timeZone(): DateTimeZone
    {
        return new DateTimeZone(self::TIME_ZONE);
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::timeZone());
    }

    public static function nowForDatabase(): string
    {
        return self::now()->format('Y-m-d H:i:s');
    }

    public static function parse(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, self::timeZone());
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || $date->format('Y-m-d H:i:s') !== $value
            || $errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)
        ) {
            return null;
        }

        return $date;
    }

    public static function paymentDeadline(array $departures, DateTimeImmutable $createdAt): string
    {
        $deadline = $createdAt->modify('+48 hours');
        foreach ($departures as $departureValue) {
            $departure = self::parse((string) $departureValue);
            if ($departure !== null && $departure < $deadline) {
                $deadline = $departure;
            }
        }

        return $deadline->format('Y-m-d H:i:s');
    }
}
