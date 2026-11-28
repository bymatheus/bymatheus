<?php

declare(strict_types=1);

use MplusC\WakatimeReadme\EngineeringWeek;

require dirname(__DIR__) . '/app/EngineeringWeek.php';

function verify(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function metric(string $name, float $percent, int $seconds): array
{
    return ['name' => $name, 'text' => '1 hr', 'percent' => $percent, 'total_seconds' => $seconds];
}

putenv('WAKATIME_PROJECT_GROUPS={"backend":["projeto-a"],"web":["projeto-b"]}');
$data = [
    'projects' => [metric('projeto-a', 60, 21600), metric('projeto-b', 30, 10800), metric('externo', 10, 3600)],
    'total_seconds_including_other_language' => 36000,
    'days_minus_holidays' => 2,
    'languages' => [metric('PHP', 80, 28800), metric('Other', 20, 7200)],
    'categories' => [], 'editors' => [metric('A|B', 100, 36000)],
    'operating_systems' => [metric('Mac', 100, 36000)],
];
$out = EngineeringWeek::render($data);
foreach (['10 h 00 min', '2 dias ativos', '5 h 00 min por dia ativo', '| Backend e APIs | 6 h 00 min | 60% |',
          '| Web e produto | 3 h 00 min | 30% |', 'Outros `20%`', 'Sem atividade', 'A&#124;B', 'macOS', '<details>'] as $expected) {
    verify(str_contains($out, $expected), $expected);
}
foreach (['projeto-a', 'projeto-b', 'externo'] as $privateName) {
    verify(!str_contains($out, $privateName), 'Exposição de projeto');
}
unset($data['projects'], $data['editors'], $data['days_minus_holidays']);
$out = EngineeringWeek::render($data);
verify(!str_contains($out, '| Frente') && !str_contains($out, 'dia ativo'), 'Campos privados/ausentes');
verify(str_contains($out, 'PHP') && str_contains($out, 'macOS'), 'Categorias independentes');
verify(!str_contains(EngineeringWeek::render(['days_minus_holidays' => 0]), 'por dia ativo'), 'Divisão por zero');
verify(!str_contains(EngineeringWeek::render(['languages' => [], 'projects' => [metric('externo', 100, 1)]]), '| Frente'), 'Projeto sem mapeamento');
echo "Resumo semanal, privacidade e divulgação parcial verificados.\n";
