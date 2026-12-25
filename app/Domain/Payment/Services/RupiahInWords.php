<?php

namespace App\Domain\Payment\Services;

/**
 * Writes an amount in Indonesian words ("terbilang"), as printed on a receipt.
 */
class RupiahInWords
{
    private const UNITS = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    private const SCALES = [1_000_000_000_000 => 'triliun', 1_000_000_000 => 'miliar', 1_000_000 => 'juta'];

    public function convert(int $amount): string
    {
        if ($amount === 0) {
            return 'nol rupiah';
        }

        return trim((string) preg_replace('/\s+/', ' ', $this->words(abs($amount)).' rupiah'));
    }

    private function words(int $number): string
    {
        return match (true) {
            $number < 12 => self::UNITS[$number],
            $number < 20 => self::UNITS[$number - 10].' belas',
            $number < 100 => self::UNITS[intdiv($number, 10)].' puluh '.self::UNITS[$number % 10],
            $number < 200 => 'seratus '.$this->words($number - 100),
            $number < 1000 => self::UNITS[intdiv($number, 100)].' ratus '.$this->words($number % 100),
            $number < 2000 => 'seribu '.$this->words($number - 1000),
            $number < 1_000_000 => $this->words(intdiv($number, 1000)).' ribu '.$this->words($number % 1000),
            default => $this->scaled($number),
        };
    }

    private function scaled(int $number): string
    {
        foreach (self::SCALES as $size => $name) {
            if ($number >= $size) {
                return $this->words(intdiv($number, $size)).' '.$name.' '.$this->words($number % $size);
            }
        }

        return '';
    }
}
