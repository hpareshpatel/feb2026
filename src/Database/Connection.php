<?php

declare(strict_types=1);

namespace LeadManager\Database;

use PDO;

final class Connection
{
    public static function sqlite(string $databaseFile): PDO
    {
        $pdo = new PDO('sqlite:' . $databaseFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return $pdo;
    }
}
