<?php

declare(strict_types=1);

/**
 * Rozešle upozornění na zakázky po termínu. Spouští se jednou denně:
 *   docker compose exec backend php bin/send-overdue-reminders.php
 */

require __DIR__ . '/../vendor/autoload.php';

$container = App\Bootstrap::boot()->createContainer();
$reminder = $container->getByType(App\Model\Reminders\OverdueReminder::class);

$count = $reminder->sendAll();
echo "Odesláno upozornění: $count\n";
