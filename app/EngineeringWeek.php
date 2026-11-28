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

    public static function render(array $data): string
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
        foreach (['languages' => ['Linguagens e formatos', 3], 'categories' => ['Atividades registradas', 4]] as $key => [$title, $limit]) {
            if (!isset($data[$key])) {
                continue;
            }
            $rows = self::rows($data[$key]);
            $labels = [];
            $tail = 0;
            foreach ($rows as $row) {
                if (count($labels) >= $limit || $row['name'] === 'Other') {
                    $tail += $row['percent'];
                } else {
                    $labels[] = self::label($row['name']) . ' `' . self::percent($row['percent']) . '`';
                }
            }
            if ($tail > 0) {
                $labels[] = 'Outros `' . self::percent($tail) . '`';
            }
            $sections[] = "**$title**\n\n" . ($labels ? implode(' · ', $labels) : 'Sem atividade no período.');
        }
        $details = [];
        if (isset($data['editors'])) {
            $rows = self::rows($data['editors']);
            $lines = ['| Editor | Tempo registrado |', '|---|---:|'];
            foreach ($rows as $row) {
                $time = isset($row['total_seconds']) ? self::duration((float) $row['total_seconds']) : self::label($row['text']);
                $lines[] = '| ' . self::label($row['name']) . ' | ' . $time . ' |';
            }
            $details[] = $rows ? implode("\n", $lines) : '**Editores** · Sem atividade no período.';
        }
        if (isset($data['operating_systems'])) {
            $items = [];
            foreach (self::rows($data['operating_systems']) as $row) {
                $items[] = self::label($row['name']) . ' `' . self::percent($row['percent']) . '`';
            }
            $details[] = '**Sistema operacional** · ' . ($items ? implode(' · ', $items) : 'Sem atividade no período.');
        }
        if ($details) {
            $sections[] = "<details>\n<summary>Ver editores e sistema operacional</summary>\n\n" . implode("\n\n", $details) . "\n\n</details>";
        }
        if (!$sections) {
            throw new UnexpectedValueException('O WakaTime não retornou métricas disponíveis.');
        }
        return implode("\n\n", $sections);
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
