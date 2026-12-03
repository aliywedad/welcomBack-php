<?php
declare(strict_types=1);

/**
 * Horizontal bar chart drawn as inline <svg> by PHP (no JavaScript).
 * Colours come from the page stylesheet through CSS classes, so the chart
 * follows the site palette. Rows are sorted descending and every bar carries
 * its value as text, so the chart never relies on colour alone.
 */

function render_svg_horizontal_bar_chart(array $rows, string $title, string $unitLabel = '', ?string $unitSingular = null): string
{
    if ($rows === []) {
        return '<p class="empty">' . e(t('chart.empty')) . '</p>';
    }

    usort($rows, static fn(array $a, array $b): int => $b['value'] <=> $a['value']);
    $rows = array_slice($rows, 0, 10);

    $maxVal = max(1.0, (float)max(array_column($rows, 'value')));
    $rowHeight = 34;
    $top = 6;
    $labelWidth = 200;
    $barMax = 290;
    $valueRoom = 90;
    $width = $labelWidth + $barMax + $valueRoom;
    $height = $top + count($rows) * $rowHeight + 6;

    $out = '';
    foreach ($rows as $i => $row) {
        $y = $top + $i * $rowHeight;
        $val = (float)$row['value'];
        $barW = max(3.0, ($val / $maxVal) * $barMax);
        $label = mb_strimwidth((string)$row['label'], 0, 28, '…', 'UTF-8');
        $shown = ($val == floor($val)) ? (string)(int)$val : fmt_num($val, 1);
        if ($unitLabel !== '') {
            $shown .= ' ' . (($unitSingular !== null && $val == 1.0) ? $unitSingular : $unitLabel);
        }

        $out .= sprintf(
            '<text class="chart-label" x="%d" y="%d" text-anchor="end">%s</text>'
            . '<rect class="chart-bar%s" x="%d" y="%d" width="%.1f" height="16"/>'
            . '<text class="chart-value" x="%.1f" y="%d">%s</text>',
            $labelWidth - 12,
            $y + 17,
            e($label),
            $i === 0 ? ' chart-bar--top' : '',
            $labelWidth,
            $y + 4,
            $barW,
            $labelWidth + $barW + 8,
            $y + 17,
            e($shown)
        );
    }

    // Baseline
    $out .= sprintf(
        '<line class="chart-axis" x1="%1$d" y1="%2$d" x2="%1$d" y2="%3$d"/>',
        $labelWidth,
        $top,
        $height - 4
    );

    return sprintf(
        '<svg class="bar-chart" viewBox="0 0 %d %d" role="img" aria-label="%s"><title>%s</title>%s</svg>',
        $width,
        $height,
        e($title),
        e($title),
        $out
    );
}
