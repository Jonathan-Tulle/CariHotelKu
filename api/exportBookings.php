<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die('Forbidden');
}

$from_month = max(1, min(12, (int)($_GET['from_month'] ?? date('n'))));
$from_year  = (int)($_GET['from_year']  ?? date('Y'));
$to_month   = max(1, min(12, (int)($_GET['to_month']   ?? date('n'))));
$to_year    = (int)($_GET['to_year']    ?? date('Y'));

// Rentang tanggal
$from_date = sprintf('%04d-%02d-01', $from_year, $from_month);
$to_date   = date('Y-m-t', mktime(0, 0, 0, $to_month, 1, $to_year));

$stmt = $conn->prepare("
    SELECT b.code, u.name AS customer_name, u.email AS customer_email, b.phone,
           h.name AS hotel_name, h.location,
           b.room_name, b.nights,
           b.checkin, b.checkout,
           b.total_price, b.status, b.created_at
    FROM bookings b
    JOIN users  u ON b.user_id  = u.id
    JOIN hotels h ON b.hotel_id = h.id
    WHERE DATE(b.created_at) BETWEEN ? AND ?
    ORDER BY b.created_at DESC
");
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Nama file
$bulanMap = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$filename = "Pesanan_CariHotelKu_{$bulanMap[$from_month]}{$from_year}-{$bulanMap[$to_month]}{$to_year}.xls";

// Output sebagai file XLS (Excel HTML format — terbuka langsung di Excel)
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$totalPendapatan = array_sum(array_column(
    array_filter($bookings, fn($b) => $b['status'] === 'confirmed'),
    'total_price'
));
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">
<head><meta charset="UTF-8"></head>
<body>

<!-- Judul Laporan -->
<table>
    <tr>
        <td colspan="13" style="font-size:18pt;font-weight:bold;color:#1e6f5c;">
            🏝️ CariHotelKu — Laporan Data Pesanan
        </td>
    </tr>
    <tr>
        <td colspan="13" style="font-size:10pt;color:#64748b;">
            Periode: <?= $bulanMap[$from_month].' '.$from_year ?> s/d <?= $bulanMap[$to_month].' '.$to_year ?>
            &nbsp;|&nbsp; Diekspor pada: <?= date('d/m/Y H:i') ?> WIB
        </td>
    </tr>
    <tr><td colspan="13">&nbsp;</td></tr>
</table>

<!-- Tabel Data -->
<table border="1" cellspacing="0" cellpadding="6">
    <thead>
        <tr style="background:#1e6f5c;color:white;font-weight:bold;text-align:center;">
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Customer</th>
            <th>Email</th>
            <th>No. Telepon</th>
            <th>Hotel</th>
            <th>Lokasi</th>
            <th>Tipe Kamar</th>
            <th>Malam</th>
            <th>Check-in</th>
            <th>Check-out</th>
            <th>Total Harga (Rp)</th>
            <th>Status</th>
            <th>Tanggal Pesan</th>
        </tr>
    </thead>
    <tbody>
<?php if (empty($bookings)): ?>
        <tr>
            <td colspan="14" style="text-align:center;color:#64748b;padding:20px;">
                Tidak ada data pesanan pada periode yang dipilih.
            </td>
        </tr>
<?php else: ?>
    <?php $no = 1; foreach ($bookings as $b):
        $stText  = $b['status'] === 'confirmed'        ? 'Dikonfirmasi'
                 : ($b['status'] === 'cancel_requested' ? 'Req. Pembatalan'
                 : 'Dibatalkan');
        $stColor = $b['status'] === 'confirmed'        ? '#065f46'
                 : ($b['status'] === 'cancel_requested' ? '#92400e'
                 : '#991b1b');
        $stBg    = $b['status'] === 'confirmed'        ? '#d1fae5'
                 : ($b['status'] === 'cancel_requested' ? '#fef3c7'
                 : '#fee2e2');
    ?>
        <tr style="<?= $no % 2 === 0 ? 'background:#f8fafc;' : '' ?>">
            <td style="text-align:center;"><?= $no++ ?></td>
            <td style="font-weight:bold;color:#1e6f5c;"><?= htmlspecialchars($b['code']) ?></td>
            <td><?= htmlspecialchars($b['customer_name']) ?></td>
            <td><?= htmlspecialchars($b['customer_email']) ?></td>
            <td><?= htmlspecialchars($b['phone']) ?></td>
            <td><?= htmlspecialchars($b['hotel_name']) ?></td>
            <td><?= htmlspecialchars($b['location']) ?></td>
            <td><?= htmlspecialchars($b['room_name']) ?></td>
            <td style="text-align:center;"><?= $b['nights'] ?></td>
            <td style="text-align:center;"><?= $b['checkin'] ?></td>
            <td style="text-align:center;"><?= $b['checkout'] ?></td>
            <td style="text-align:right;font-weight:bold;">
                <?= number_format($b['total_price'], 0, ',', '.') ?>
            </td>
            <td style="text-align:center;background:<?= $stBg ?>;color:<?= $stColor ?>;font-weight:bold;">
                <?= $stText ?>
            </td>
            <td style="text-align:center;"><?= date('d/m/Y H:i', strtotime($b['created_at'])) ?></td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>
    </tbody>
</table>

<!-- Ringkasan -->
<?php if (!empty($bookings)): ?>
<table style="margin-top:16px;">
    <tr>
        <td style="font-weight:bold;">Total Pesanan dalam periode ini:</td>
        <td style="padding-left:16px;"><?= count($bookings) ?> pesanan</td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Total Pendapatan (Dikonfirmasi):</td>
        <td style="padding-left:16px;font-weight:bold;color:#1e6f5c;">
            Rp <?= number_format($totalPendapatan, 0, ',', '.') ?>
        </td>
    </tr>
</table>
<?php endif; ?>

</body>
</html>