<?php

namespace App\Support;

use App\Exceptions\RuleViolation;

/**
 * The boxes and arrows a student draws in the visual editor.
 * The browser sends them as JSON; this checks every field and turns them into Mermaid text,
 * so the stored text never contains anything the student typed except quoted labels.
 */
class FlowGraph
{
    public const MAX_NODES = 60;

    public const MAX_EDGES = 120;

    private const SHAPES = [
        'process' => ['[', ']'],
        'decision' => ['{', '}'],
        'terminator' => ['([', '])'],
        'database' => ['[(', ')]'],
        'io' => ['[/', '/]'],
    ];

    private const SIDES = ['top', 'right', 'bottom', 'left'];

    /** @return array{direction: string, nodes: list<array>, edges: list<array>} the cleaned graph */
    public static function clean(mixed $input): array
    {
        if (! is_array($input) || ! isset($input['nodes']) || ! is_array($input['nodes'])) {
            throw new RuleViolation('The drawing could not be read.');
        }

        $nodes = array_values($input['nodes']);
        $edges = array_values(is_array($input['edges'] ?? null) ? $input['edges'] : []);

        if ($nodes === []) {
            throw new RuleViolation('Add at least one box first.');
        }
        if (count($nodes) > self::MAX_NODES || count($edges) > self::MAX_EDGES) {
            throw new RuleViolation('The drawing is too big (at most '.self::MAX_NODES.' boxes and '.self::MAX_EDGES.' arrows).');
        }

        $ids = [];
        $cleanNodes = [];
        foreach ($nodes as $n) {
            $id = is_array($n) ? ($n['id'] ?? null) : null;
            if (! is_string($id) || ! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,19}$/', $id) || isset($ids[$id])) {
                throw new RuleViolation('The drawing has an invalid box.');
            }
            if (! is_string($n['shape'] ?? null) || ! isset(self::SHAPES[$n['shape']])) {
                throw new RuleViolation('The drawing has a box with an unknown shape.');
            }
            $label = self::label($n['label'] ?? '');
            if ($label === '') {
                throw new RuleViolation('Every box needs a name.');
            }
            $ids[$id] = true;
            $cleanNodes[] = ['id' => $id, 'shape' => $n['shape'], 'label' => $label, 'x' => self::coord($n['x'] ?? 0), 'y' => self::coord($n['y'] ?? 0)];
        }

        $cleanEdges = [];
        $edgeIds = [];
        foreach ($edges as $e) {
            $id = is_array($e) ? ($e['id'] ?? null) : null;
            if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id) || isset($edgeIds[$id])) {
                throw new RuleViolation('The drawing has an invalid arrow.');
            }
            $source = $e['source'] ?? null;
            $target = $e['target'] ?? null;
            if (! is_string($source) || ! is_string($target) || ! isset($ids[$source]) || ! isset($ids[$target]) || $source === $target) {
                throw new RuleViolation('The drawing has an arrow that does not join two boxes.');
            }
            $edgeIds[$id] = true;
            $cleanEdges[] = [
                'id' => $id, 'source' => $source, 'target' => $target, 'label' => self::label($e['label'] ?? ''),
                'sh' => in_array($e['sh'] ?? null, self::SIDES, true) ? $e['sh'] : null,
                'th' => in_array($e['th'] ?? null, self::SIDES, true) ? $e['th'] : null,
            ];
        }

        return ['direction' => ($input['direction'] ?? 'TD') === 'LR' ? 'LR' : 'TD', 'nodes' => $cleanNodes, 'edges' => $cleanEdges];
    }

    /** Mermaid flowchart text for a cleaned graph. Box ids are rebuilt as N1, N2... so nothing typed becomes syntax. */
    public static function toMermaid(array $graph): string
    {
        $map = [];
        $lines = ['flowchart '.$graph['direction']];

        foreach ($graph['nodes'] as $i => $n) {
            $map[$n['id']] = 'N'.($i + 1);
            [$open, $close] = self::SHAPES[$n['shape']];
            $lines[] = '    '.$map[$n['id']].$open.'"'.self::escape($n['label']).'"'.$close;
        }
        foreach ($graph['edges'] as $e) {
            $arrow = $e['label'] === '' ? '-->' : '-->|"'.self::escape($e['label']).'"|';
            $lines[] = '    '.$map[$e['source']].' '.$arrow.' '.$map[$e['target']];
        }

        return implode("\n", $lines);
    }

    private static function label(mixed $value): string
    {
        $text = is_scalar($value) ? trim(preg_replace('/\s+/u', ' ', (string) $value)) : '';

        return mb_substr($text, 0, 120);
    }

    private static function coord(mixed $v): int
    {
        return is_numeric($v) ? (int) max(-5000, min(5000, round((float) $v))) : 0;
    }

    /** Inside Mermaid's quoted text, only a few characters matter; each becomes an entity. */
    private static function escape(string $text): string
    {
        return strtr($text, ['"' => '#quot;', '<' => '#lt;', '>' => '#gt;', '`' => '#96;', '|' => '#124;', '\\' => '#92;']);
    }
}
