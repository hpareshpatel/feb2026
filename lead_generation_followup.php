<?php

declare(strict_types=1);

use LeadManager\Database\Connection;
use LeadManager\Repository\LeadRepository;
use LeadManager\Service\FollowUpManager;
use LeadManager\Service\LeadScoring;

require_once __DIR__ . '/bootstrap.php';

$repository = new LeadRepository(Connection::sqlite(__DIR__ . '/leads.sqlite'));
$scoring = new LeadScoring();
$manager = new FollowUpManager($repository);

$incomingLead = [
    'name' => 'Alicia Hart',
    'email' => 'alicia.hart@acme.com',
    'source' => 'LinkedIn',
];

$score = $scoring->calculateScore(
    $incomingLead['source'],
    str_contains($incomingLead['email'], '@') && !str_contains($incomingLead['email'], '@gmail.com')
);

$leadId = $manager->createLeadWithFollowUp(
    $incomingLead['name'],
    $incomingLead['email'],
    $incomingLead['source'],
    $score,
    'Send intro email with case study and set qualification call.'
);

$repository->updateLeadStatus($leadId, 'contacted');

echo "Lead #{$leadId} created and follow-up scheduled.\n\n";
echo "Open follow-ups:\n";

foreach ($repository->getOpenFollowUps() as $followUp) {
    echo sprintf(
        "- [%s] %s (%s) | Status: %s\n  Note: %s\n",
        $followUp['follow_up_date'],
        $followUp['full_name'],
        $followUp['email'],
        $followUp['status'],
        $followUp['note']
    );
}
