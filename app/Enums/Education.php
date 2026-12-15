<?php

namespace App\Enums;

/** Pendidikan terakhir (K-07, K-30: minimal SMA/sederajat). Urutan case = urutan di dropdown. */
enum Education: string
{
    case Sma = 'sma';
    case Smk = 'smk';
    case D1 = 'd1';
    case D2 = 'd2';
    case D3 = 'd3';
    case D4 = 'd4';
    case S1 = 's1';
    case S2 = 's2';

    public function label(): string
    {
        return match ($this) {
            self::Sma => 'SMA/MA',
            self::Smk => 'SMK',
            default => strtoupper($this->value),
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
