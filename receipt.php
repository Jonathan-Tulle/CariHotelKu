<?php
require_once 'config.php';

$code = trim($_GET['code'] ?? '');
if (!$code) {
    die('<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;"><p>Kode booking tidak valid. <a href="index.php">Kembali</a></p></body></html>');
}

$stmt = $conn->prepare("
    SELECT b.*, 
           h.name  AS hotel_name,
           h.location AS hotel_location,
           h.icon  AS hotel_icon,
           u.name  AS guest_name,
           u.email AS guest_email
    FROM bookings b
    JOIN hotels h ON b.hotel_id = h.id
    JOIN users  u ON b.user_id  = u.id
    WHERE b.code = ?
");
$stmt->bind_param("s", $code);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    die('<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;"><p>Booking tidak ditemukan. <a href="index.php">Kembali</a></p></body></html>');
}

// Keamanan: customer hanya bisa lihat struk miliknya sendiri
if (isLoggedIn() && $_SESSION['role'] === 'customer' && $_SESSION['user_id'] != $booking['user_id']) {
    die('<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;"><p>Akses ditolak.</p></body></html>');
}

$nights   = (int)$booking['nights'];
$total    = (int)$booking['total_price'];
$perNight = $nights > 0 ? round($total / $nights) : 0;

$statusMap = [
    'confirmed'        => ['text'=>'✓ BOOKING DIKONFIRMASI',            'color'=>'#065f46','bg'=>'#d1fae5','border'=>'#10b981'],
    'cancel_requested' => ['text'=>'⏳ MENUNGGU KONFIRMASI PEMBATALAN', 'color'=>'#92400e','bg'=>'#fef3c7','border'=>'#f59e0b'],
    'cancelled'        => ['text'=>'✗ BOOKING DIBATALKAN',              'color'=>'#991b1b','bg'=>'#fee2e2','border'=>'#dc2626'],
];
$st = $statusMap[$booking['status']] ?? $statusMap['confirmed'];

function fmtRp($n) {
    return 'Rp ' . number_format((int)$n, 0, ',', '.');
}
function fmtTgl($d) {
    if (!$d) return '-';
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni',
            'Juli','Agustus','September','Oktober','November','Desember'];
    $ts  = strtotime($d);
    return date('d', $ts) . ' ' . $bln[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Booking – <?= htmlspecialchars($booking['code']) ?></title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#f0f2f5;color:#1a1a2e;}

        .page{max-width:640px;margin:32px auto;padding:0 16px 48px;}

        .action-bar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;}
        .btn{padding:10px 22px;border:none;border-radius:30px;cursor:pointer;font-size:13px;font-weight:600;transition:.2s;}
        .btn-print{background:#1e6f5c;color:white;}
        .btn-print:hover{background:#155a4a;}
        .btn-close{background:white;color:#64748b;border:1px solid #e2e8f0;}
        .btn-close:hover{background:#f8fafc;}

        /* ── Kartu struk ── */
        .receipt{background:white;border-radius:20px;overflow:hidden;box-shadow:0 6px 28px rgba(0,0,0,.1);}

        /* Header */
        .rh{background:linear-gradient(135deg,#0f2b3d,#1e6f5c);padding:30px;text-align:center;color:white;}
        .rh-logo{font-size:26px;font-weight:800;letter-spacing:.5px;}
        .rh-sub{font-size:12px;opacity:.8;margin-top:5px;}

        /* Status & kode */
        .rs{padding:22px 30px;text-align:center;border-bottom:2px dashed #e2e8f0;}
        .rs-badge{display:inline-block;padding:9px 24px;border-radius:30px;font-weight:700;font-size:13px;border:2px solid;margin-bottom:12px;}
        .rs-code{font-size:26px;font-weight:900;color:#1e6f5c;letter-spacing:2px;}
        .rs-date{font-size:12px;color:#94a3b8;margin-top:5px;}

        /* Section */
        .sec{padding:18px 30px;border-bottom:1px dashed #e2e8f0;}
        .sec-title{font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1.2px;margin-bottom:13px;}
        .row{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:9px;gap:16px;}
        .row-lbl{color:#64748b;font-size:13px;flex-shrink:0;}
        .row-val{font-weight:600;font-size:13px;text-align:right;max-width:65%;}

        /* Total */
        .tot{background:#f8fafc;padding:20px 30px;}
        .tot-row{display:flex;justify-content:space-between;margin-bottom:8px;font-size:13px;}
        .divider{border:none;border-top:2px solid #e2e8f0;margin:13px 0;}
        .tot-final{font-size:22px;font-weight:900;color:#1e6f5c;}
        .paid-badge{padding:2px 14px;border-radius:20px;font-size:11px;font-weight:700;}

        /* Cancel box */
        .cancel-box{background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;padding:13px 16px;font-size:12px;color:#9a3412;margin-top:16px;}

        /* Footer */
        .rf{padding:20px 30px;text-align:center;font-size:11px;color:#94a3b8;border-top:1px solid #f0f2f5;}
        .rf p{margin-bottom:4px;}

        /* Watermark diagonal di cetak */
        @media print {
            body{background:white;}
            .page{margin:0;padding:0;}
            .action-bar{display:none!important;}
            .receipt{box-shadow:none;border-radius:0;}
        }
        @media(max-width:480px){
            .rs-code{font-size:20px;}
            .tot-final{font-size:17px;}
            .rh-logo{font-size:20px;}
        }
    </style>
</head>
<body>
<div class="page">

    <div class="action-bar">
        <button class="btn btn-close" onclick="window.close()">← Tutup</button>
        <button class="btn btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    </div>

    <div class="receipt">

        <!-- Header -->
        <div class="rh">
            <div class="rh-logo">🏝️ CariHotelKu</div>
            <div class="rh-sub">Booking Hotel Sulawesi Utara</div>
        </div>

        <!-- Status & Kode -->
        <div class="rs">
            <div class="rs-badge"
                 style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;border-color:<?= $st['border'] ?>;">
                <?= $st['text'] ?>
            </div>
            <div class="rs-code"><?= htmlspecialchars($booking['code']) ?></div>
            <div class="rs-date">Dipesan pada: <?= date('d M Y, H:i', strtotime($booking['created_at'])) ?> WIB</div>
        </div>

        <!-- Informasi Hotel -->
        <div class="sec">
            <div class="sec-title">🏨 Informasi Hotel</div>
            <div class="row">
                <span class="row-lbl">Hotel</span>
                <span class="row-val"><?= htmlspecialchars($booking['hotel_icon'].' '.$booking['hotel_name']) ?></span>
            </div>
            <div class="row">
                <span class="row-lbl">Lokasi</span>
                <span class="row-val">📍 <?= htmlspecialchars($booking['hotel_location']) ?></span>
            </div>
            <div class="row">
                <span class="row-lbl">Tipe Kamar</span>
                <span class="row-val">🛏️ <?= htmlspecialchars($booking['room_name']) ?></span>
            </div>
            <div class="row">
                <span class="row-lbl">Check-in</span>
                <span class="row-val"><?= fmtTgl($booking['checkin']) ?></span>
            </div>
            <div class="row">
                <span class="row-lbl">Check-out</span>
                <span class="row-val"><?= fmtTgl($booking['checkout']) ?></span>
            </div>
            <div class="row">
                <span class="row-lbl">Durasi Menginap</span>
                <span class="row-val"><?= $nights ?> malam</span>
            </div>
        </div>

        <!-- Data Tamu -->
        <div class="sec">
            <div class="sec-title">👤 Data Tamu</div>
            <div class="row">
                <span class="row-lbl">Nama Lengkap</span>
                <span class="row-val"><?= htmlspecialchars($booking['guest_name']) ?></span>
            </div>
            <div class="row">
                <span class="row-lbl">Email</span>
                <span class="row-val"><?= htmlspecialchars($booking['guest_email']) ?></span>
            </div>
            <div class="row">
                <span class="row-lbl">No. Telepon</span>
                <span class="row-val"><?= htmlspecialchars($booking['phone']) ?></span>
            </div>
        </div>

        <!-- Rincian Pembayaran -->
        <div class="tot">
            <div class="sec-title" style="margin-bottom:13px;">💳 Rincian Pembayaran</div>
            <div class="tot-row">
                <span style="color:#64748b;">Harga kamar per malam</span>
                <span><?= fmtRp($perNight) ?></span>
            </div>
            <div class="tot-row">
                <span style="color:#64748b;">Jumlah malam</span>
                <span><?= $nights ?> malam</span>
            </div>
            <hr class="divider">
            <div class="tot-row" style="align-items:center;">
                <strong style="font-size:15px;">TOTAL PEMBAYARAN</strong>
                <strong class="tot-final"><?= fmtRp($total) ?></strong>
            </div>
            <div class="tot-row" style="margin-top:10px;">
                <span style="color:#64748b;font-size:12px;">Status Pembayaran</span>
                <?php if ($booking['status'] === 'confirmed'): ?>
                    <span class="paid-badge" style="background:#d1fae5;color:#065f46;">✓ LUNAS</span>
                <?php elseif ($booking['status'] === 'cancel_requested'): ?>
                    <span class="paid-badge" style="background:#fef3c7;color:#92400e;">⏳ PROSES BATAL</span>
                <?php else: ?>
                    <span class="paid-badge" style="background:#fee2e2;color:#991b1b;">✗ DIBATALKAN</span>
                <?php endif; ?>
            </div>

            <?php if ($booking['status'] === 'cancelled' && $booking['cancel_reason']): ?>
            <div class="cancel-box">
                <strong>Alasan Pembatalan:</strong><br><?= htmlspecialchars($booking['cancel_reason']) ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="rf">
            <p>📋 Tunjukkan struk ini saat check-in di hotel</p>
            <p>Kode unik booking Anda: <strong><?= htmlspecialchars($booking['code']) ?></strong></p>
            <p style="margin-top:8px;">© 2026 CariHotelKu — Sulawesi Utara, Indonesia</p>
        </div>

    </div><!-- /receipt -->
</div>
</body>
</html>