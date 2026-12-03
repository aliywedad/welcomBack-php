<?php
declare(strict_types=1);

/**
 * Pure PHP inline <svg> horizontal bar chart generator (zero JS, accessible labels).
 * Follows UI/UX Pro Max chart guidance: sorted descending, direct value labels,
 * distinct accessible hues + border outlines, paired with fallback HTML table.
 */

function render_svg_horizontal_bar_chart(
    array $rows,
    string $title,
    string $unitLabel = '',
    string $accentColor = '#22C55E',
    string $secondaryColor = '#38BDF8'
): string {
    if ($rows === []) {
        return '<p class="empty-state">Aucune donnée disponible pour ce graphique.</p>';
    }

    // Sort descending by value
    usort($rows, static fn(array $a, array $b): int => $b['value'] <=> $a['value']);
    $rows = array_slice($rows, 0, 10);

    $maxVal = max(1.0, (float)max(array_column($rows, 'value')));
    $rowHeight = 38;
    $topPad = 16;
    $bottomPad = 12;
    $labelWidth = 178;
    $barMaxWidth = 340;
    $valuePad = 82;
    $width = $labelWidth + $barMaxWidth + $valuePad;
    $height = $topPad + (count($rows) * $rowHeight) + $bottomPad;

    $bars = '';
    foreach ($rows as $i => $row) {
        $y = $topPad + ($i * $rowHeight);
        $val = (float)$row['value'];
        $barW = max(6, ($val / $maxVal) * $barMaxWidth);
        $fill = ($i % 2 === 0) ? $accentColor : $secondaryColor;
        $label = mb_strimwidth((string)$row['label'], 0, 24, '…', 'UTF-8');
        $displayVal = ($val == floor($val)) ? (string)(int)$val : number_format($val, 1, ',', ' ');
        if ($unitLabel !== '') {
            $displayVal .= ' ' . $unitLabel;
        }

        $safeLabel = e($label);
        $safeDisplay = e($displayVal);

        $bars .= sprintf(
            '<g class="chart-row">
                <text x="%d" y="%d" text-anchor="end" fill="#F8FAFC" font-size="13" font-weight="500">%s</text>
                <rect x="%d" y="%d" width="%d" height="22" rx="4" fill="#272F42" stroke="#475569" stroke-width="1"/>
                <rect x="%d" y="%d" width="%.1f" height="22" rx="4" fill="%s" stroke="#F8FAFC" stroke-opacity="0.25" stroke-width="1"/>
                <text x="%.1f" y="%d" fill="#F8FAFC" font-size="12" font-weight="600">%s</text>
            </g>',
            $labelWidth - 12,
            $y + 16,
            $safeLabel,
            $labelWidth,
            $y,
            $barMaxWidth,
            $labelWidth,
            $y,
            $barW,
            $fill,
            $labelWidth + $barW + 8,
            $y + 16,
            $safeDisplay
        );
    }

    $safeTitle = e($title);
    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" class="svg-chart" role="img" aria-label="%s">
            <title>%s</title>
            %s
        </svg>',
        $width,
        $height,
        $safeTitle,
        $safeTitle,
        $bars
    );
}
