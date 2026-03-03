<?php

declare(strict_types=1);

/**
 * Lead generation and follow-up management example.
 *
 * Features:
 * - Capture leads (name, email, source, score)
 * - Store leads and follow-ups in SQLite
 * - Schedule, complete, and list follow-ups
 */

final class LeadRepository
{
    private PDO $pdo;

    public function __construct(string $databaseFile = 'leads.sqlite')
    {
        $this->pdo = new PDO('sqlite:' . $databaseFile);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->initializeSchema();
    }

    private function initializeSchema(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS leads (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                source TEXT NOT NULL,
                score INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT "new",
                created_at TEXT NOT NULL
            )'
        );

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS follow_ups (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                lead_id INTEGER NOT NULL,
                follow_up_date TEXT NOT NULL,
                note TEXT,
                completed INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                FOREIGN KEY(lead_id) REFERENCES leads(id)
            )'
        );
    }

    public function addLead(string $fullName, string $email, string $source, int $score): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO leads (full_name, email, source, score, status, created_at)
             VALUES (:full_name, :email, :source, :score, :status, :created_at)'
        );

        $stmt->execute([
            ':full_name' => $fullName,
            ':email' => strtolower(trim($email)),
            ':source' => $source,
            ':score' => $score,
            ':status' => 'new',
            ':created_at' => date(DATE_ATOM),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateLeadStatus(int $leadId, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE leads SET status = :status WHERE id = :id');
        $stmt->execute([
            ':id' => $leadId,
            ':status' => $status,
        ]);
    }

    public function addFollowUp(int $leadId, DateTimeInterface $followUpDate, string $note): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO follow_ups (lead_id, follow_up_date, note, created_at)
             VALUES (:lead_id, :follow_up_date, :note, :created_at)'
        );

        $stmt->execute([
            ':lead_id' => $leadId,
            ':follow_up_date' => $followUpDate->format(DATE_ATOM),
            ':note' => $note,
            ':created_at' => date(DATE_ATOM),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function completeFollowUp(int $followUpId): void
    {
        $stmt = $this->pdo->prepare('UPDATE follow_ups SET completed = 1 WHERE id = :id');
        $stmt->execute([':id' => $followUpId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getOpenFollowUps(): array
    {
        $stmt = $this->pdo->query(
            'SELECT f.id, l.full_name, l.email, l.status, f.follow_up_date, f.note
             FROM follow_ups f
             JOIN leads l ON l.id = f.lead_id
             WHERE f.completed = 0
             ORDER BY f.follow_up_date ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function getLeads(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM leads ORDER BY created_at DESC');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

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

// ---- Example usage (CLI) ----
$repository = new LeadRepository();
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
