<?php

declare(strict_types=1);

namespace MplusC\WakatimeReadme;

use UnexpectedValueException;

final class EngineeringWeek
{
    private const FRONTS = ['backend' => 'Backend e APIs', 'web' => 'Web e produto', 'tools' => 'Ferramentas de engenharia'];
    private const PROJECTS = [
        'api' => 'backend', 'backend' => 'backend', 'web' => 'web', 'frontend' => 'web',
        'bymatheus' => 'tools', 'wakatime-readme' => 'tools', 'laravel-docker-lemp' => 'tools',
    ];
    private const LABELS = [
        'AI Coding' => 'Programação com IA', 'Coding' => 'Programação', 'Browsing' => 'Navegação',
        'Writing Docs' => 'Documentação', 'Code Reviewing' => 'Revisão de código', 'Mac' => 'macOS',
        'Other' => 'Outros',
    ];

    public static function render(array $data, array &$images = []): string
    {
        $sections = [];
        $total = $data['total_seconds_including_other_language'] ?? null;
        $days = $data['days_minus_holidays'] ?? null;
        $summary = [];
        if (is_numeric($total) && $total >= 0) {
            $summary[] = '**' . self::duration((float) $total) . '** de atividade registrada';
        }
        if (is_int($days) && $days >= 0 && $days <= 7) {
            $summary[] = $days . ($days === 1 ? ' dia ativo' : ' dias ativos');
            if (is_numeric($total) && $total >= 0 && $days > 0) {
                $summary[] = self::duration($total / $days) . ' por dia ativo';
            }
        }
        if ($summary) {
            $sections[] = implode(' · ', $summary);
        }
        $fronts = self::fronts($data['projects'] ?? []);
        if ($fronts !== '') {
            $sections[] = $fronts;
        }
        $groups = [];
        $details = [];
        foreach (['editors' => 'Editores e ferramentas', 'languages' => 'Linguagens e formatos',
                  'categories' => 'Atividades registradas', 'operating_systems' => 'Sistema operacional'] as $key => $title) {
            if (!isset($data[$key])) {
                continue;
            }
            $rows = self::rows($data[$key]);
            $groups[$title] = [];
            $lines = ["**$title**", '', '| Nome | Tempo | Participação |', '|---|---:|---:|'];
            foreach ($rows as $row) {
                $time = isset($row['total_seconds']) ? self::duration((float) $row['total_seconds']) : $row['text'];
                $percentage = self::percent($row['percent']);
                $lines[] = '| ' . self::label($row['name']) . ' | ' . self::label($time) . " | $percentage |";
                if (count($groups[$title]) < 4) {
                    $groups[$title][] = [self::LABELS[$row['name']] ?? $row['name'], $time, $row['percent']];
                }
            }
            $details[] = $rows ? implode("\n", $lines) : "**$title** · Sem atividade no período.";
        }
        if ($groups) {
            foreach ([2 => 'desktop', 1 => 'mobile'] as $columns => $layout) {
                $images["wakatime-$layout.svg"] = self::terminal($groups, $columns);
            }
            $sections[] = '<picture><source media="(max-width: 600px)" srcset="./wakatime-mobile.svg">'
                . '<img src="./wakatime-desktop.svg" alt="Rankings do WakaTime por tempo registrado. Os dados completos estão abaixo."></picture>';
            $sections[] = "<details>\n<summary>Ver todas as métricas</summary>\n\n" . implode("\n\n", $details) . "\n\n</details>";
        }
        if (!$sections) {
            throw new UnexpectedValueException('O WakaTime não retornou métricas disponíveis.');
        }
        return implode("\n\n", $sections);
    }

    private static function terminal(array $groups, int $columns): string
    {
        $width = 440 * $columns;
        $height = 66 + (int) ceil(count($groups) / $columns) * 170;
        $svg = ['<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height
            . '" viewBox="0 0 ' . $width . ' ' . $height . '" font-family="ui-monospace,monospace">',
            '<rect width="100%" height="100%" rx="14" fill="#101820"/>',
            '<text x="20" y="37" fill="#7de1bb" font-size="22" font-weight="bold">semana.log</text>'];
        $text = static function (int $x, int $y, string $value, string $color, string $anchor = 'start'): string {
            return sprintf('<text x="%d" y="%d" fill="%s" font-size="14" text-anchor="%s">%s</text>',
                $x, $y, $color, $anchor, htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        };
        $index = 0;
        foreach ($groups as $title => $rows) {
            $x = 20 + ($index % $columns) * 440;
            $y = 70 + intdiv($index, $columns) * 170;
            $color = $index++ % 2 ? '#7bc9ff' : '#7de1bb';
            $svg[] = $text($x, $y, $title, $color);
            if (!$rows) {
                $svg[] = $text($x, $y + 32, 'Sem atividade no período.', '#b9c8d4');
            }
            foreach ($rows as [$name, $time, $percent]) {
                $y += 29;
                $short = preg_replace('/^(.{15}).{2,}$/us', '$1…', $name);
                $svg[] = $text($x, $y, $short, '#ecf3f7');
                $svg[] = sprintf('<rect x="%d" y="%d" width="84" height="8" rx="3" fill="#31414d"/>', $x + 145, $y - 9);
                $svg[] = sprintf('<rect x="%d" y="%d" width="%d" height="8" rx="3" fill="%s"/>',
                    $x + 145, $y - 9, round(0.84 * $percent), $color);
                $svg[] = $text($x + 332, $y, $time, '#d1dde5', 'end');
                $svg[] = $text($x + 407, $y, self::percent($percent), '#d1dde5', 'end');
            }
        }
        $svg[] = '</svg>';
        return implode("\n", $svg) . "\n";
    }

    private static function rows(mixed $rows): array
    {
        if (!is_array($rows) || !array_is_list($rows)) {
            throw new UnexpectedValueException('Grupo de métricas inválido.');
        }
        foreach ($rows as $row) {
            if (!is_string($row['name'] ?? null) || !is_string($row['text'] ?? null)
                || !is_numeric($row['percent'] ?? null) || $row['percent'] < 0 || $row['percent'] > 100
                || (isset($row['total_seconds']) && (!is_numeric($row['total_seconds']) || $row['total_seconds'] < 0))) {
                throw new UnexpectedValueException('Métrica inválida.');
            }
        }
        usort($rows, static fn($a, $b) => $b['percent'] <=> $a['percent']);
        return $rows;
    }

    private static function fronts(mixed $projects): string
    {
        if (!$projects) {
            return '';
        }
        $map = self::PROJECTS;
        $config = getenv('WAKATIME_PROJECT_GROUPS');
        if ($config !== false && trim($config) !== '') {
            $groups = json_decode($config, true, flags: JSON_THROW_ON_ERROR);
            if (!is_array($groups)) {
                throw new UnexpectedValueException('Mapeamento de projetos inválido.');
            }
            foreach ($groups as $front => $names) {
                if (!isset(self::FRONTS[$front]) || !is_array($names) || !array_is_list($names)) {
                    throw new UnexpectedValueException('Frente de engenharia inválida.');
                }
                foreach ($names as $name) {
                    if (!is_string($name) || trim($name) === '') {
                        throw new UnexpectedValueException('Nome inválido no mapeamento privado.');
                    }
                    $map[strtolower(trim($name))] = $front;
                }
            }
        }
        $seconds = [];
        $total = 0;
        foreach (self::rows($projects) as $project) {
            $time = $project['total_seconds'] ?? null;
            if (!is_numeric($time) || $time < 0) {
                throw new UnexpectedValueException('Tempo de projeto inválido.');
            }
            $total += $time;
            $key = $map[strtolower(trim($project['name']))] ?? null;
            if ($key !== null && $time > 0) {
                $seconds[$key] = ($seconds[$key] ?? 0) + $time;
            }
        }
        if (!$seconds) {
            return '';
        }
        $lines = ['| Frente de trabalho | Tempo registrado | % do tempo em projetos |', '|---|---:|---:|'];
        foreach (self::FRONTS as $key => $name) {
            if (isset($seconds[$key])) {
                $lines[] = "| $name | " . self::duration($seconds[$key]) . ' | ' . self::percent(100 * $seconds[$key] / $total) . ' |';
            }
        }
        if (array_sum($seconds) < $total - 0.01) {
            $lines[] = "\nA tabela mostra apenas as frentes mapeadas.";
        }
        return implode("\n", $lines);
    }

    private static function label(string $label): string
    {
        $label = preg_replace('/[[:cntrl:]]+/u', ' ', self::LABELS[$label] ?? $label);
        return preg_replace_callback('~[[:punct:]]~', static fn($m) => '&#' . ord($m[0]) . ';', $label);
    }

    private static function duration(float $seconds): string
    {
        $minutes = (int) floor($seconds / 60);
        return $minutes >= 60 ? sprintf('%d h %02d min', intdiv($minutes, 60), $minutes % 60) : ($seconds > 0 && !$minutes ? '<1 min' : "$minutes min");
    }

    private static function percent(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',') . '%';
    }
}
