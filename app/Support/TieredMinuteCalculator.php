<?php

namespace App\Support;

class TieredMinuteCalculator
{
    /**
     * Normalize, clean, and sort tiered minute ranges by ascending start minute.
     *
     * @param  array<int, array<string, mixed>>  $tiers
     * @return array<int, array{from_minute: int, to_minute: int|null, amount: float, nominal: float, penalty_amount: float, description: string|null}>
     */
    public static function sanitize(array $tiers, string $amountKey = 'nominal'): array
    {
        $cleaned = [];

        foreach ($tiers as $tier) {
            if (! is_array($tier) || ! isset($tier['from_minute']) || $tier['from_minute'] === '') {
                continue;
            }

            $amount = (float) ($tier[$amountKey] ?? $tier['amount'] ?? $tier['nominal'] ?? $tier['penalty_amount'] ?? 0);
            $to = isset($tier['to_minute']) && $tier['to_minute'] !== '' && $tier['to_minute'] !== null
                ? (int) $tier['to_minute']
                : null;

            $cleaned[] = [
                'from_minute' => max(0, (int) $tier['from_minute']),
                'to_minute' => $to,
                $amountKey => $amount,
                'description' => isset($tier['description']) ? trim((string) $tier['description']) : null,
            ];
        }

        usort($cleaned, static fn (array $a, array $b): int => [
            $a['from_minute'],
            $a['to_minute'] ?? PHP_INT_MAX,
        ] <=> [
            $b['from_minute'],
            $b['to_minute'] ?? PHP_INT_MAX,
        ]);

        return $cleaned;
    }

    /**
     * Resolve the nominal/penalty amount for a duration in minutes against configured tiers.
     *
     * @param  array<int, array<string, mixed>>  $tiers
     */
    public static function calculate(
        int $minutes,
        array $tiers,
        bool $allowZeroFallback = false,
        bool $capAtHighestTier = true,
    ): float {
        if ($tiers === []) {
            return 0.0;
        }

        $sorted = $tiers;
        usort($sorted, static fn (array $a, array $b): int => [
            (int) ($a['from_minute'] ?? 0),
            isset($a['to_minute']) && $a['to_minute'] !== '' && $a['to_minute'] !== null ? (int) $a['to_minute'] : PHP_INT_MAX,
        ] <=> [
            (int) ($b['from_minute'] ?? 0),
            isset($b['to_minute']) && $b['to_minute'] !== '' && $b['to_minute'] !== null ? (int) $b['to_minute'] : PHP_INT_MAX,
        ]);

        $firstNonZeroAmount = 0.0;
        $highestTierAmount = 0.0;
        $maxTierMinute = 0;

        foreach ($sorted as $tier) {
            $amount = (float) ($tier['nominal'] ?? $tier['penalty_amount'] ?? $tier['amount'] ?? 0);
            if ($firstNonZeroAmount === 0.0 && $amount > 0) {
                $firstNonZeroAmount = $amount;
            }

            $from = (int) ($tier['from_minute'] ?? 0);
            $to = isset($tier['to_minute']) && $tier['to_minute'] !== '' && $tier['to_minute'] !== null
                ? (int) $tier['to_minute']
                : null;

            if ($to !== null) {
                if ($to >= $maxTierMinute) {
                    $maxTierMinute = $to;
                    $highestTierAmount = $amount;
                }
            } else {
                $highestTierAmount = $amount;
            }

            if ($minutes >= $from && ($to === null || $minutes <= $to)) {
                return round($amount, 2);
            }
        }

        if ($capAtHighestTier && $maxTierMinute > 0 && $minutes > $maxTierMinute && $highestTierAmount > 0) {
            return round($highestTierAmount, 2);
        }

        if ($allowZeroFallback && $minutes <= 0 && $firstNonZeroAmount > 0) {
            return round($firstNonZeroAmount, 2);
        }

        return 0.0;
    }
}
