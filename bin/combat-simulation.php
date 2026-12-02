<?php

declare(strict_types=1);

use App\Combat\Application\Simulation\FightSimulator;
use App\Combat\Domain\Model\Fighter;
use App\Combat\Domain\Service\FightEngine;
use App\Shared\Infrastructure\Random\PhpRandomIntProvider;

require dirname(__DIR__).'/vendor/autoload.php';

const MAX_LEVEL = 8;
const COMBAT_STATS = 3;
const POINTS_PER_LEVEL = 2;

function evenPlayer(int $level): Fighter
{
    $points = COMBAT_STATS + POINTS_PER_LEVEL * ($level - 1);
    [$strength, $endurance, $technique] = array_map(
        static fn (int $slot): int => intdiv($points, COMBAT_STATS) + ($slot < $points % COMBAT_STATS ? 1 : 0),
        range(0, COMBAT_STATS - 1),
    );

    return new Fighter(sprintf('Poziom %d', $level), $level, $strength, $endurance, $technique, 1);
}

$fights = max(1, (int) ($argv[1] ?? 1000));
$simulator = new FightSimulator(new FightEngine(new PhpRandomIntProvider()));
$levels = range(1, MAX_LEVEL);

printf("%d walk na parę. Gracz z poziomem L ma %d + %d × (L-1) punktów siły, kondycji i techniki rozłożonych równo.\n", $fights, COMBAT_STATS, POINTS_PER_LEVEL);
printf("Wiersz: atakujący, kolumna: obrońca, wartość: %% wygranych atakującego.\n\n");
printf('%-8s', 'Atak\\Obr');
foreach ($levels as $level) {
    printf('%7s', 'L'.$level);
}
echo "\n";

foreach ($levels as $attackerLevel) {
    printf('%-8s', 'L'.$attackerLevel);
    foreach ($levels as $defenderLevel) {
        printf('%6.0f%%', 100 * $simulator->winRate(evenPlayer($attackerLevel), evenPlayer($defenderLevel), $fights));
    }
    echo "\n";
}
