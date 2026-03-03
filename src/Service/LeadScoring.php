<?php

declare(strict_types=1);

namespace LeadManager\Service;

final class LeadScoring
{
    public function calculateScore(string $source, bool $hasCompanyEmail): int
    {
        $base = match (strtolower($source)) {
            'referral' => 80,
            'linkedin' => 70,
            'website' => 60,
            default => 40,
        };

        return $hasCompanyEmail ? $base + 15 : $base;
    }
}
