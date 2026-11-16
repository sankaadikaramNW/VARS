<?php
require_once __DIR__ . '/../db.php';
$pdo = getPDO();

function formatVisitDuration(?string $inDt, ?string $outDt): string
{
    if (empty($inDt) || empty($outDt)) {
        return 'Still Inside';
    }
    $diff = max(0, strtotime($outDt) - strtotime($inDt));
    $days = intdiv($diff, 86400);
    $hrs  = intdiv($diff % 86400, 3600);
    $mins = intdiv($diff % 3600, 60);
    $parts = [];
    if ($days > 0) $parts[] = $days . 'd';
    if ($hrs > 0)  $parts[] = $hrs . 'h';
    $parts[] = $mins . 'm';
    return implode(' ', $parts);
}

function testBuildReport(PDO $pdo, bool $isAdmin, string $currentLocation, array $input): array
{
    $loc = $isAdmin ? strtoupper(trim((string)($input['loc'] ?? 'ALL'))) : $currentLocation;
    if ($loc === '') {
        $loc = $isAdmin ? 'ALL' : $currentLocation;
    }

    $status = $input['status'] ?? 'all';
    if (!in_array($status, ['all', 'in', 'out'], true)) {
        $status = 'all';
    }
    $dateField = $input['date_field'] ?? 'any';
    if (!in_array($dateField, ['any', 'in', 'out'], true)) {
        $dateField = 'any';
    }
    $q         = trim((string)($input['q'] ?? ''));
    $fromDate  = trim((string)($input['from_date'] ?? ''));
    $fromTime  = trim((string)($input['from_time'] ?? ''));
    $toDate    = trim((string)($input['to_date'] ?? ''));
    $toTime    = trim((string)($input['to_time'] ?? ''));

    $fromDt = null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
        $t = preg_match('/^\d{2}:\d{2}$/', $fromTime) ? $fromTime . ':00' : '00:00:00';
        $fromDt = $fromDate . ' ' . $t;
    }
    $toDt = null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
        $t = preg_match('/^\d{2}:\d{2}$/', $toTime) ? $toTime . ':59' : '23:59:59';
        $toDt = $toDate . ' ' . $t;
    }

    $where  = [];
    $params = [];

    // Camp filter: Regular users only see their own camp. Admin can see ALL or filter by camp.
    if (!$isAdmin || $loc !== 'ALL') {
        $targetLoc = $isAdmin ? $loc : $currentLocation;
        $where[] = '(m.origin_camp = :r_loc1 OR m.destination_camp = :r_loc2)';
        $params[':r_loc1'] = $targetLoc;
        $params[':r_loc2'] = $targetLoc;
    }

    // In / Out status filter
    if ($status === 'in') {
        $where[] = "m.movement_status = 'ARRIVED_DESTINATION'";
    } elseif ($status === 'out') {
        $where[] = "m.movement_status != 'ARRIVED_DESTINATION'";
    }

    // Search query
    if ($q !== '') {
        $where[] = '(m.movement_ref LIKE :rq1 OR m.svs_no LIKE :rq2 OR m.name LIKE :rq3 OR m.rank LIKE :rq4 OR m.nic_no LIKE :rq5 OR m.origin_camp LIKE :rq6 OR m.destination_camp LIKE :rq7 OR m.movement_reason LIKE :rq8 OR m.purpose_of_visit LIKE :rq9 OR m.authority_name LIKE :rq10)';
        $searchTerm = '%' . $q . '%';
        for ($i = 1; $i <= 10; $i++) {
            $params[":rq{$i}"] = $searchTerm;
        }
    }

    // Date range filter
    if ($fromDt !== null || $toDt !== null) {
        $buildBetween = function (string $col, string $prefix) use ($fromDt, $toDt, &$params): string {
            $sub = [];
            if ($fromDt !== null) {
                $sub[] = "{$col} >= :{$prefix}_from";
                $params[":{$prefix}_from"] = $fromDt;
            }
            if ($toDt !== null) {
                $sub[] = "{$col} <= :{$prefix}_to";
                $params[":{$prefix}_to"] = $toDt;
            }
            return '(' . implode(' AND ', $sub) . ')';
        };

        if ($dateField === 'in') {
            $cond1 = '(m.actual_in_at IS NOT NULL AND ' . $buildBetween('m.actual_in_at', 'in1') . ')';
            $cond2 = '(m.actual_return_in_at IS NOT NULL AND ' . $buildBetween('m.actual_return_in_at', 'in2') . ')';
            $where[] = "({$cond1} OR {$cond2})";
        } elseif ($dateField === 'out') {
            $cond1 = '(m.actual_out_at IS NOT NULL AND ' . $buildBetween('m.actual_out_at', 'out1') . ')';
            $cond2 = '(m.actual_dest_out_at IS NOT NULL AND ' . $buildBetween('m.actual_dest_out_at', 'out2') . ')';
            $where[] = "({$cond1} OR {$cond2})";
        } else {
            $cond1 = '(m.actual_out_at IS NOT NULL AND ' . $buildBetween('m.actual_out_at', 'any_out1') . ')';
            $cond2 = '(m.actual_in_at IS NOT NULL AND ' . $buildBetween('m.actual_in_at', 'any_in1') . ')';
            $cond3 = '(m.actual_dest_out_at IS NOT NULL AND ' . $buildBetween('m.actual_dest_out_at', 'any_out2') . ')';
            $cond4 = '(m.actual_return_in_at IS NOT NULL AND ' . $buildBetween('m.actual_return_in_at', 'any_in2') . ')';
            $cond5 = '(m.created_at IS NOT NULL AND ' . $buildBetween('m.created_at', 'any_ca') . ')';
            $where[] = "({$cond1} OR {$cond2} OR {$cond3} OR {$cond4} OR {$cond5})";
        }
    }

    $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

    $rowSql = 'SELECT m.*, u.name AS recorded_by_user, u.rank AS recorded_by_rank
               FROM inter_camp_movements m
               LEFT JOIN users u ON u.id = m.created_by'
            . $whereSql
            . ' ORDER BY m.id DESC LIMIT 1000';
    $rowStmt = $pdo->prepare($rowSql);
    $rowStmt->execute($params);
    $rows = $rowStmt->fetchAll();

    $total      = count($rows);
    $stillIn    = 0;
    $checkedOut = 0;
    $campMap    = [];

    foreach ($rows as &$r) {
        $isInside = ($r['movement_status'] === 'ARRIVED_DESTINATION');
        if ($isInside) {
            $stillIn++;
        } else {
            $checkedOut++;
        }

        $camp = strtoupper($r['destination_camp'] ?: ($r['origin_camp'] ?: 'SJP'));
        if (!isset($campMap[$camp])) {
            $campMap[$camp] = ['location' => $camp, 'total' => 0, 'still_in' => 0, 'checked_out' => 0];
        }
        $campMap[$camp]['total']++;
        if ($isInside) {
            $campMap[$camp]['still_in']++;
        } else {
            $campMap[$camp]['checked_out']++;
        }

        $inTs  = !empty($r['actual_in_at']) ? $r['actual_in_at'] : (!empty($r['actual_return_in_at']) ? $r['actual_return_in_at'] : null);
        $outTs = !empty($r['actual_dest_out_at']) ? $r['actual_dest_out_at'] : (!empty($r['actual_out_at']) ? $r['actual_out_at'] : null);

        $displayOutTs = $isInside ? null : $outTs;
        $displayInTs  = $inTs ?: $r['actual_out_at'];

        $r['location']     = $r['origin_camp'] . ' → ' . $r['destination_camp'];
        $r['parent_camp']  = $r['origin_camp'];
        $r['in_datetime']  = $displayInTs;
        $r['out_datetime'] = $displayOutTs;

        $r['in_date_fmt']  = !empty($displayInTs) ? date('d M Y', strtotime($displayInTs)) : '—';
        $r['in_time_fmt']  = !empty($displayInTs) ? date('H:i:s', strtotime($displayInTs)) : '';
        $r['out_date_fmt'] = !empty($displayOutTs) ? date('d M Y', strtotime($displayOutTs)) : '';
        $r['out_time_fmt'] = !empty($displayOutTs) ? date('H:i:s', strtotime($displayOutTs)) : '';

        if ($isInside) {
            $r['duration_fmt'] = formatVisitDuration($displayInTs, null);
        } elseif (!empty($displayInTs) && !empty($displayOutTs)) {
            $r['duration_fmt'] = formatVisitDuration(min($displayInTs, $displayOutTs), max($displayInTs, $displayOutTs));
        } else {
            $r['duration_fmt'] = '—';
        }

        $r['remarks']      = $r['movement_reason'] ?: ($r['purpose_of_visit'] ?: 'Official Movement');

        $authParts = [];
        if (!empty($r['authority_rank'])) $authParts[] = $r['authority_rank'];
        if (!empty($r['authority_name'])) $authParts[] = $r['authority_name'];
        elseif (!empty($r['authority_svs'])) $authParts[] = $r['authority_svs'];
        $r['authority_by'] = $authParts ? implode(' ', $authParts) : '—';

        $r['recorded_by']  = trim(($r['recorded_by_rank'] ?? '') . ' ' . ($r['recorded_by_user'] ?? ''));
        if ($r['recorded_by'] === '') $r['recorded_by'] = 'Operator';

        $r['is_inside']    = $isInside;

        switch ($r['movement_status']) {
            case 'ARRIVED_DESTINATION':
                $r['status_label'] = 'Inside';
                break;
            case 'DEPARTED_ORIGIN':
                $r['status_label'] = 'En Route';
                break;
            case 'DEPARTED_DESTINATION':
                $r['status_label'] = 'Returning';
                break;
            case 'RETURNED_ORIGIN':
            case 'COMPLETED':
                $r['status_label'] = 'Completed';
                break;
            case 'CANCELLED':
                $r['status_label'] = 'Cancelled';
                break;
            default:
                $r['status_label'] = $isInside ? 'Inside' : 'Out';
        }
    }
    unset($r);

    ksort($campMap);

    return [
        'rows'           => $rows,
        'summary'        => [
            'total'       => $total,
            'still_in'    => $stillIn,
            'checked_out' => $checkedOut,
        ],
        'camp_breakdown' => array_values($campMap),
        'loc_filter'     => $loc,
        'generated_at'   => date('d M Y, H:i:s'),
    ];
}

// Test with CBY user, matching the exact inputs from the screenshot:
$screenshotInput = [
    'from_date'  => '2026-11-09',
    'from_time'  => '00:00',
    'to_date'    => '2026-11-15',
    'to_time'    => '23:59',
    'date_field' => 'any',
    'status'     => 'all',
    'q'          => '',
];

$res = testBuildReport($pdo, false, 'CBY', $screenshotInput);
echo "=== Test with screenshot input (CBY, Last 7 Days) ===\n";
echo "Total: " . $res['summary']['total'] . "\n";
echo "Still In: " . $res['summary']['still_in'] . "\n";
echo "Checked Out: " . $res['summary']['checked_out'] . "\n";
echo "Rows count: " . count($res['rows']) . "\n";
if (!empty($res['rows'])) {
    echo "First row:\n";
    echo "  Ref: " . $res['rows'][0]['movement_ref'] . "\n";
    echo "  Svs No: " . $res['rows'][0]['svs_no'] . "\n";
    echo "  Name: " . $res['rows'][0]['name'] . "\n";
    echo "  Location: " . $res['rows'][0]['location'] . "\n";
    echo "  In: " . $res['rows'][0]['in_date_fmt'] . ' ' . $res['rows'][0]['in_time_fmt'] . "\n";
    echo "  Out: " . $res['rows'][0]['out_date_fmt'] . ' ' . $res['rows'][0]['out_time_fmt'] . "\n";
    echo "  Duration: " . $res['rows'][0]['duration_fmt'] . "\n";
    echo "  Status Label: " . $res['rows'][0]['status_label'] . "\n";
}

