<?php

class Dashboard
{
    public static function clientCount(PDO $database): int
    {
        return (int) $database->query('SELECT COUNT(*) FROM clients')->fetchColumn();
    }
}
