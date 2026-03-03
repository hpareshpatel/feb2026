<?php

declare(strict_types=1);

namespace LeadManager\Service;

use DateTimeImmutable;
use LeadManager\Repository\LeadRepository;

final class FollowUpManager
{
    public function __construct(private LeadRepository $repository)
    {
    }

    public function createLeadWithFollowUp(
        string $name,
        string $email,
        string $source,
        int $score,
        string $note
    ): int {
        $leadId = $this->repository->addLead($name, $email, $source, $score);

        $nextContactDate = new DateTimeImmutable('+2 days');
        $this->repository->addFollowUp($leadId, $nextContactDate, $note);

        return $leadId;
    }
}
