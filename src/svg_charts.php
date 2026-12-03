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

/**
 * Vertical column chart (e.g. hours per month), drawn as inline <svg> by PHP.
 * Rows keep their given order; non-zero values are printed above each column.
 */
function render_svg_column_chart(array $rows, string $title, string $unitLabel = ''): string
{
    if ($rows === [] || max(array_column($rows, 'value')) <= 0) {
        return '<p class="empty">' . e(t('chart.empty')) . '</p>';
    }

    $values = array_map('floatval', array_column($rows, 'value'));
    $maxVal = max($values);
    $topIndex = array_search($maxVal, $values, true);
    $colWidth = 46;
    $barWidth = 28;
    $plotHeight = 140;
    $top = 22;
    $width = count($rows) * $colWidth;
    $baseline = $top + $plotHeight;
    $height = $baseline + 26;

    $out = '';
    foreach (array_values($rows) as $i => $row) {
        $val = $values[$i];
        $x = $i * $colWidth + ($colWidth - $barWidth) / 2;
        $center = $i * $colWidth + $colWidth / 2;
        if ($val > 0) {
            $h = max(2.0, ($val / $maxVal) * $plotHeight);
            $out .= sprintf(
                '<rect class="chart-bar%s" x="%.1f" y="%.1f" width="%d" height="%.1f"/>'
                . '<text class="chart-value" x="%.1f" y="%.1f" text-anchor="middle">%s</text>',
                $i === $topIndex ? ' chart-bar--top' : '',
                $x,
                $baseline - $h,
                $barWidth,
                $h,
                $center,
                $baseline - $h - 6,
                e(fmt_num($val, $val == floor($val) ? 0 : 1) . ($unitLabel !== '' ? ' ' . $unitLabel : ''))
            );
        }
        $out .= sprintf(
            '<text class="chart-label" x="%.1f" y="%d" text-anchor="middle">%s</text>',
            $center,
            $baseline + 18,
            e((string)$row['label'])
        );
    }
    $out .= sprintf('<line class="chart-axis" x1="0" y1="%1$d" x2="%2$d" y2="%1$d"/>', $baseline, $width);

    return sprintf(
        '<svg class="bar-chart" viewBox="0 0 %d %d" role="img" aria-label="%s"><title>%s</title>%s</svg>',
        $width,
        $height,
        e($title),
        e($title),
        $out
    );
}
