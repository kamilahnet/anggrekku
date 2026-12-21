<?php
/**
 * Public OPAC Page: Laporan Pengunjung berdasarkan Hari
 * Route: index.php?p=pengunjung
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

$monthsId = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember',
];

$dayNamesId = [
    0 => 'Minggu',
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
];

$currentYear = (int)date('Y');
$minYear = 2020;
$yrQuery = @$dbs->query("SELECT MIN(YEAR(checkin_date)), MAX(YEAR(checkin_date)) FROM visitor_count");
if ($yrQuery && ($yrRow = $yrQuery->fetch_row())) {
    if (!empty($yrRow[0]) && (int)$yrRow[0] < $minYear) {
        $minYear = (int)$yrRow[0];
    }
}

$selectedYear = isset($_GET['year']) && preg_match('/^\d{4}$/', (string)$_GET['year'])
    ? (int)$_GET['year']
    : $currentYear;
if ($selectedYear < 2000 || $selectedYear > ($currentYear + 1)) {
    $selectedYear = $currentYear;
}

$selectedMonth = isset($_GET['month']) && array_key_exists((string)$_GET['month'], $monthsId)
    ? (string)$_GET['month']
    : date('m');

$ymPrefix = sprintf('%04d-%s', $selectedYear, $selectedMonth);
$daysInMonth = (int)date('t', strtotime($ymPrefix . '-01'));
$firstWeekday = (int)date('w', strtotime($ymPrefix . '-01')); // 0=Sun..6=Sat

// Fetch daily aggregates (member vs guest breakdown, keeping member names private)
$dailyData = [];
for ($d = 1; $d <= $daysInMonth; $d++) {
    $dailyData[$d] = [
        'total' => 0,
        'member' => 0,
        'guest' => 0,
    ];
}

$sqlDaily = "SELECT DAY(checkin_date) AS d,
                    COUNT(visitor_id) AS total_cnt,
                    SUM(CASE WHEN member_id IS NOT NULL AND member_id <> '' THEN 1 ELSE 0 END) AS member_cnt,
                    SUM(CASE WHEN member_id IS NULL OR member_id = '' THEN 1 ELSE 0 END) AS guest_cnt
             FROM visitor_count
             WHERE checkin_date LIKE '{$ymPrefix}-%'
             GROUP BY DATE(checkin_date)
             ORDER BY d ASC";
$qDaily = @$dbs->query($sqlDaily);

$monthTotal = 0;
$activeDays = 0;
$peakCount = 0;
$peakDay = null;
$memberMonthTotal = 0;
$guestMonthTotal = 0;

if ($qDaily) {
    while ($row = $qDaily->fetch_assoc()) {
        $d = (int)$row['d'];
        if ($d >= 1 && $d <= $daysInMonth) {
            $tot = (int)$row['total_cnt'];
            $mem = (int)$row['member_cnt'];
            $gst = (int)$row['guest_cnt'];
            $dailyData[$d] = [
                'total' => $tot,
                'member' => $mem,
                'guest' => $gst,
            ];
            $monthTotal += $tot;
            $memberMonthTotal += $mem;
            $guestMonthTotal += $gst;
            if ($tot > 0) {
                $activeDays++;
            }
            if ($tot > $peakCount) {
                $peakCount = $tot;
                $peakDay = $d;
            }
        }
    }
}

// Member type breakdown for selected month
$typeBreakdown = [];
$sqlTypes = "SELECT COALESCE(NULLIF(mmt.member_type_name, ''), 'Tamu / Non-Anggota') AS tipe, COUNT(vc.visitor_id) AS cnt
             FROM visitor_count vc
             LEFT JOIN member m ON vc.member_id = m.member_id
             LEFT JOIN mst_member_type mmt ON m.member_type_id = mmt.member_type_id
             WHERE vc.checkin_date LIKE '{$ymPrefix}-%'
             GROUP BY tipe
             ORDER BY cnt DESC";
$qTypes = @$dbs->query($sqlTypes);
if ($qTypes) {
    while ($row = $qTypes->fetch_assoc()) {
        $typeBreakdown[] = $row;
    }
}

// Available recent months with data for quick navigation
$recentMonths = [];
$qRecent = @$dbs->query("SELECT DATE_FORMAT(checkin_date, '%Y-%m') AS ym, COUNT(*) AS cnt
                         FROM visitor_count
                         GROUP BY ym
                         ORDER BY ym DESC
                         LIMIT 6");
if ($qRecent) {
    while ($row = $qRecent->fetch_assoc()) {
        $recentMonths[] = $row;
    }
}

$avgPerActiveDay = $activeDays > 0 ? round($monthTotal / $activeDays, 1) : 0;
$monthLabel = $monthsId[$selectedMonth] . ' ' . $selectedYear;
$todayStr = date('Y-m-d');
$maxBarVal = max(1, $peakCount);
?>

<div class="anggrek-visitor-report">
    <!-- Filter & Actions -->
    <div class="d-flex flex-wrap justify-content-between align-items-center bg-light rounded-lg p-3 mb-4 border" style="border-radius: 16px !important;">
        <form method="get" action="index.php" class="form-inline flex-wrap" style="gap: 10px;">
            <input type="hidden" name="p" value="pengunjung"/>
            <div class="d-flex align-items-center">
                <label for="vr-month" class="font-weight-bold small mr-2 mb-0 text-muted">Bulan</label>
                <select name="month" id="vr-month" class="custom-select custom-select-sm">
                    <?php foreach ($monthsId as $mCode => $mName) : ?>
                        <option value="<?= $mCode ?>" <?= ($mCode === $selectedMonth) ? 'selected' : '' ?>><?= $mName ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="d-flex align-items-center">
                <label for="vr-year" class="font-weight-bold small mr-2 mb-0 text-muted">Tahun</label>
                <select name="year" id="vr-year" class="custom-select custom-select-sm">
                    <?php for ($y = $currentYear; $y >= $minYear; $y--) : ?>
                        <option value="<?= $y ?>" <?= ($y === $selectedYear) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 font-weight-bold">
                <i class="fas fa-filter mr-1"></i> Tampilkan
            </button>
        </form>

        <div class="d-flex align-items-center mt-2 mt-md-0" style="gap: 8px;">
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary rounded-pill px-3 no-print">
                <i class="fas fa-print mr-1"></i> Cetak
            </button>
        </div>
    </div>

    <?php if (count($recentMonths) > 0) : ?>
    <div class="d-flex flex-wrap align-items-center mb-4 no-print" style="gap: 6px;">
        <span class="small font-weight-bold text-muted mr-1">Periode dengan data:</span>
        <?php foreach ($recentMonths as $rm) :
            list($rmY, $rmM) = explode('-', $rm['ym']);
            $isActiveChip = ($rm['ym'] === $ymPrefix);
            $chipTitle = ($monthsId[$rmM] ?? $rmM) . ' ' . $rmY . ' (' . (int)$rm['cnt'] . ')';
            ?>
            <a href="index.php?p=pengunjung&amp;year=<?= $rmY ?>&amp;month=<?= $rmM ?>"
               class="btn btn-xs <?= $isActiveChip ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 py-1 small">
                <?= htmlspecialchars($chipTitle, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-6 col-lg-3 mb-3">
            <div class="p-3 rounded-lg border h-100" style="background: linear-gradient(135deg, var(--anggrek-dark-deep), var(--anggrek-dark)); color: #fff; border-radius: 16px !important;">
                <div class="small" style="color: #ddd6fe;">Total Kunjungan</div>
                <div class="h3 font-weight-bold mb-1 mt-1"><?= number_format($monthTotal) ?></div>
                <div class="small text-warning font-weight-bold"><?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="p-3 rounded-lg border bg-light h-100" style="border-radius: 16px !important;">
                <div class="small text-muted">Hari Aktif Kunjungan</div>
                <div class="h3 font-weight-bold mb-1 mt-1 text-dark"><?= $activeDays ?> <span class="small font-weight-normal text-muted">/ <?= $daysInMonth ?> hari</span></div>
                <div class="small text-muted">Rata-rata: <strong><?= $avgPerActiveDay ?></strong> / hari aktif</div>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="p-3 rounded-lg border bg-light h-100" style="border-radius: 16px !important;">
                <div class="small text-muted">Puncak Kunjungan</div>
                <div class="h3 font-weight-bold mb-1 mt-1 text-dark"><?= number_format($peakCount) ?></div>
                <div class="small text-muted">
                    <?= $peakDay ? 'Tanggal ' . str_pad((string)$peakDay, 2, '0', STR_PAD_LEFT) . ' ' . $monthLabel : 'Belum ada kunjungan' ?>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="p-3 rounded-lg border bg-light h-100" style="border-radius: 16px !important;">
                <div class="small text-muted">Kategori Pengunjung</div>
                <?php if (count($typeBreakdown) > 0) : ?>
                    <div class="mt-2">
                        <?php foreach ($typeBreakdown as $tb) : ?>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-dark font-weight-medium"><?= htmlspecialchars($tb['tipe'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge badge-pill" style="background: var(--anggrek-violet-soft); color: var(--anggrek-dark);"><?= (int)$tb['cnt'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <div class="small text-muted mt-2">Tidak ada data</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Daily Bar Chart (CSP-safe pure HTML/CSS flexbox bars) -->
    <div class="card border mb-4" style="border-radius: 18px; overflow: hidden;">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="font-weight-bold mb-0">
                <i class="fas fa-chart-bar mr-2 text-primary"></i>Grafik Kunjungan Harian &mdash; <?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?>
            </h5>
            <span class="small text-muted">Tanggal 01 &ndash; <?= $daysInMonth ?></span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="anggrek-bar-chart">
                <?php for ($d = 1; $d <= $daysInMonth; $d++) :
                    $cnt = $dailyData[$d]['total'];
                    $pct = $cnt > 0 ? max(8, (int)round(($cnt / $maxBarVal) * 100)) : 2;
                    $dPad = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                    $barTitle = $dPad . ' ' . $monthLabel . ': ' . $cnt . ' kunjungan (' . $dailyData[$d]['member'] . ' anggota, ' . $dailyData[$d]['guest'] . ' tamu)';
                    ?>
                    <div class="anggrek-bar-col" title="<?= htmlspecialchars($barTitle, ENT_QUOTES, 'UTF-8') ?>">
                        <span class="anggrek-bar-val"><?= $cnt > 0 ? $cnt : '' ?></span>
                        <div class="anggrek-bar-track">
                            <div class="anggrek-bar-fill <?= $cnt > 0 ? 'has-data' : '' ?>" style="height: <?= $pct ?>%;"></div>
                        </div>
                        <span class="anggrek-bar-day"><?= $d ?></span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- Calendar Grid -->
    <div class="card border mb-4" style="border-radius: 18px; overflow: hidden;">
        <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center">
            <h5 class="font-weight-bold mb-0">
                <i class="far fa-calendar-check mr-2 text-primary"></i>Kalender Pengunjung &mdash; <?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?>
            </h5>
            <span class="small text-muted">Angka di dalam kotak menunjukkan total kunjungan pada tanggal tersebut</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0 anggrek-cal-table">
                <thead>
                    <tr>
                        <?php foreach ($dayNamesId as $dn) : ?>
                            <th class="text-center small font-weight-bold text-muted py-2"><?= $dn ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $cell = 0;
                    echo '<tr>';
                    for ($empty = 0; $empty < $firstWeekday; $empty++) {
                        echo '<td class="anggrek-cal-empty"></td>';
                        $cell++;
                    }
                    for ($d = 1; $d <= $daysInMonth; $d++) {
                        if ($cell > 0 && $cell % 7 === 0) {
                            echo '</tr><tr>';
                        }
                        $dPad = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                        $fullDate = $ymPrefix . '-' . $dPad;
                        $isToday = ($fullDate === $todayStr);
                        $cnt = $dailyData[$d]['total'];
                        $memCnt = $dailyData[$d]['member'];
                        $gstCnt = $dailyData[$d]['guest'];
                        $cellClass = $cnt > 0 ? 'anggrek-cal-day has-visits' : 'anggrek-cal-day';
                        if ($isToday) $cellClass .= ' is-today';
                        ?>
                        <td class="<?= $cellClass ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="anggrek-cal-num"><?= $d ?></span>
                                <?php if ($isToday) : ?>
                                    <span class="badge badge-warning text-dark" style="font-size: 0.65rem;">Hari ini</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($cnt > 0) : ?>
                                <div class="anggrek-cal-count"><?= number_format($cnt) ?> <small>org</small></div>
                                <div class="anggrek-cal-meta">Agt: <?= $memCnt ?> &bull; Tamu: <?= $gstCnt ?></div>
                            <?php else : ?>
                                <div class="anggrek-cal-zero">0</div>
                            <?php endif; ?>
                        </td>
                        <?php
                        $cell++;
                    }
                    while ($cell % 7 !== 0) {
                        echo '<td class="anggrek-cal-empty"></td>';
                        $cell++;
                    }
                    echo '</tr>';
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Daily Breakdown Table (Days with visits) -->
    <div class="card border" style="border-radius: 18px; overflow: hidden;">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="font-weight-bold mb-0">
                <i class="fas fa-list-alt mr-2 text-primary"></i>Rincian Harian (Hari dengan Kunjungan)
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th class="text-center">Anggota</th>
                        <th class="text-center">Tamu / Non-Anggota</th>
                        <th class="text-right">Total Kunjungan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $hasRows = false;
                    for ($d = 1; $d <= $daysInMonth; $d++) :
                        if ($dailyData[$d]['total'] <= 0) continue;
                        $hasRows = true;
                        $dPad = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                        $ts = strtotime($ymPrefix . '-' . $dPad);
                        $hari = $dayNamesId[(int)date('w', $ts)] ?? '';
                        ?>
                        <tr>
                            <td class="font-weight-bold"><?= $dPad . ' ' . htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $hari ?></td>
                            <td class="text-center"><?= number_format($dailyData[$d]['member']) ?></td>
                            <td class="text-center"><?= number_format($dailyData[$d]['guest']) ?></td>
                            <td class="text-right">
                                <span class="badge badge-pill px-3 py-1" style="background: var(--anggrek-violet-soft); color: var(--anggrek-dark); font-size: 0.85rem;">
                                    <?= number_format($dailyData[$d]['total']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endfor; ?>
                    <?php if (!$hasRows) : ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Tidak ada data kunjungan pada periode <?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?>.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
