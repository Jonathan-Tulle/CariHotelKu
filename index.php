<?php
// index.php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CariHotelKu | Booking Hotel Sulawesi Utara</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-flex">
            <div class="logo" onclick="showPage('home')">🏝️ CariHotelKu</div>
            <!-- Real-time Clock -->
            <div class="realtime-clock" id="realtimeClock">🕐 Memuat waktu...</div>
            <div class="nav-menu">
                <button class="nav-link" onclick="showPage('home')">Beranda</button>
                <button class="nav-link" id="navExploreLink" onclick="showPage('explore')">Jelajahi</button>
                <button class="nav-link" id="navBookingsLink" style="display:none;" onclick="showPage('bookings')">Pesanan Saya</button>
                <button class="nav-link" id="navAdminLink" style="display:none;" onclick="showPage('admin')">Admin Panel</button>
                <button class="nav-link" onclick="showPage('about')">Tentang Kami</button>
                <button class="btn-auth btn-login" id="navLoginBtn" onclick="openAuthModal(false)">Masuk</button>
                <button class="btn-auth btn-register" id="navRegisterBtn" onclick="openAuthModal(true)">Daftar</button>
                <button class="btn-auth btn-login" id="navLogoutBtn" style="display:none;" onclick="logout()">Keluar</button>
            </div>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<div class="hero" id="heroSection">
    <div class="container">
        <h1>Discover <span>North Sulawesi's</span><br>Finest Stays</h1>
        <p>From luxury resorts to cozy homestays — find your perfect accommodation</p>
    </div>
    <div class="container">
        <div class="search-card" id="searchCard">
            <form class="search-form" onsubmit="searchHotels(event)">
                <div class="search-group">
                    <label>📍 DESTINASI</label>
                    <select id="searchLocation">
                        <option value="">Semua Destinasi</option>
                        <option value="Manado">Manado</option>
                        <option value="Likupang">Likupang</option>
                        <option value="Bitung">Bitung</option>
                        <option value="Tomohon">Tomohon</option>
                    </select>
                </div>
                <div class="search-group">
                    <label>💰 HARGA MIN (Rp)</label>
                    <input type="number" id="searchPriceMin" placeholder="Minimal harga" value="0" step="100000">
                </div>
                <div class="search-group">
                    <label>💰 HARGA MAX (Rp)</label>
                    <input type="number" id="searchPriceMax" placeholder="Maksimal harga" value="5000000" step="100000">
                </div>
                <div class="search-group">
                    <label>📅 CHECK-IN</label>
                    <input type="date" id="searchCheckin">
                </div>
                <div class="search-group">
                    <label>📅 CHECK-OUT</label>
                    <input type="date" id="searchCheckout">
                </div>
                <div class="search-group">
                    <label>👥 TAMU</label>
                    <select id="searchGuest">
                        <option>1 Tamu</option><option>2 Tamu</option><option>3 Tamu</option><option>4 Tamu</option>
                    </select>
                </div>
                <div class="search-group">
                    <button type="submit" class="btn-search">🔍 Cari Hotel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Main Content -->
<main class="main-content">

    <!-- ========== HOME ========== -->
    <div id="homePage">
        <div class="section-header">
            <div>
                <h2 class="section-title">🏆 Rekomendasi Hotel</h2>
                <p class="section-subtitle">Pilihan terbaik untuk liburan Anda</p>
            </div>
        </div>
        <div class="hotel-grid" id="hotelGrid"></div>
    </div>

    <!-- ========== EXPLORE ========== -->
    <div id="explorePage" style="display:none;">
        <div class="section-header">
            <div>
                <h2 class="section-title">🏨 Semua Hotel</h2>
                <p class="section-subtitle">Temukan akomodasi impian Anda</p>
            </div>
        </div>
        <div class="filter-chips" id="filterChips"></div>
        <div class="hotel-grid" id="exploreGrid"></div>
    </div>

    <!-- ========== BOOKINGS (CUSTOMER) ========== -->
    <div id="bookingsPage" style="display:none;">
        <div class="section-header">
            <div>
                <h2 class="section-title">📋 Pesanan Saya</h2>
                <p class="section-subtitle">Kelola pemesanan Anda</p>
            </div>
        </div>
        <div id="bookingsList"></div>
    </div>

    <!-- ========== ADMIN PANEL ========== -->
    <div id="adminPage" style="display:none;">
        <div class="section-header">
            <div>
                <h2 class="section-title">👑 Admin Dashboard</h2>
                <p class="section-subtitle">Kelola hotel, pesanan, anggota, dan staff</p>
            </div>
        </div>

        <!-- Menu Navigasi Admin -->
        <div class="admin-nav-menu">
            <button class="btn-admin-nav active" id="navDashboard" onclick="showAdminSection('dashboard')">📊 Dashboard</button>
            <button class="btn-admin-nav" id="navHotels"    onclick="showAdminSection('hotels')">🏨 Kelola Hotel</button>
            <button class="btn-admin-nav" id="navTeam"      onclick="showAdminSection('team')">👥 Kelola Anggota</button>
            <button class="btn-admin-nav" id="navUsers"     onclick="showAdminSection('users')">👤 Staff & Admin</button>
        </div>

        <!-- ── Section: Dashboard ── -->
        <div id="adminDashboardSection">

            <!-- Baris: Stats kecil + Export Excel -->
            <div class="dashboard-top-row">
                <div class="admin-stats-small" id="adminStats"></div>
                <!-- Export Excel Card -->
                <div class="export-card">
                    <h4>📊 Export Data Pesanan</h4>
                    <p class="export-desc">Download data pesanan ke Excel/CSV</p>
                    <div class="export-form">
                        <div class="export-field">
                            <label>Dari Bulan</label>
                            <select id="exportFromMonth">
                                <option value="1">Januari</option><option value="2">Februari</option>
                                <option value="3">Maret</option><option value="4">April</option>
                                <option value="5">Mei</option><option value="6">Juni</option>
                                <option value="7">Juli</option><option value="8">Agustus</option>
                                <option value="9">September</option><option value="10">Oktober</option>
                                <option value="11">November</option><option value="12">Desember</option>
                            </select>
                        </div>
                        <div class="export-field">
                            <label>Tahun</label>
                            <select id="exportFromYear"></select>
                        </div>
                        <span class="export-dash">—</span>
                        <div class="export-field">
                            <label>Sampai Bulan</label>
                            <select id="exportToMonth">
                                <option value="1">Januari</option><option value="2">Februari</option>
                                <option value="3">Maret</option><option value="4">April</option>
                                <option value="5">Mei</option><option value="6">Juni</option>
                                <option value="7">Juli</option><option value="8">Agustus</option>
                                <option value="9">September</option><option value="10">Oktober</option>
                                <option value="11">November</option><option value="12">Desember</option>
                            </select>
                        </div>
                        <div class="export-field">
                            <label>Tahun</label>
                            <select id="exportToYear"></select>
                        </div>
                        <button class="btn-export" onclick="exportBookings()">⬇️ Export Excel</button>
                    </div>
                </div>
            </div>

            <!-- Cancel Requests Section -->
            <div id="cancelRequestsSection" style="margin-bottom:24px;">
                <div class="section-header" style="margin-bottom:12px;">
                    <h3 style="font-size:16px;">⚠️ Permintaan Pembatalan</h3>
                    <span id="cancelReqBadge" class="cancel-badge">0</span>
                </div>
                <div id="adminCancelRequestsList"></div>
            </div>

            <!-- All Bookings -->
            <h3 style="font-size:16px; margin-bottom:12px;">📋 Semua Pesanan</h3>
            <div id="adminOrdersList"></div>
        </div>

        <!-- ── Section: Kelola Hotel ── -->
        <div id="adminHotelsSection" style="display:none;">
            <h3 style="margin-bottom:16px;">🏨 Kelola Hotel</h3>
            <div id="adminHotelList"></div>
        </div>

        <!-- ── Section: Kelola Anggota ── -->
        <div id="adminTeamSection" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h3>👥 Kelola Anggota Kelompok</h3>
                <button class="btn-search" onclick="openAddTeamMemberModal()" style="margin-top:0;">+ Tambah Anggota</button>
            </div>
            <div id="adminTeamList" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr)); gap:16px;"></div>
        </div>

        <!-- ── Section: Kelola Staff & Admin ── -->
        <div id="adminUsersSection" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
                <h3>👤 Kelola Staff & Admin</h3>
                <button class="btn-search" onclick="openAddUserModal()" style="margin-top:0;">+ Tambah Staff/Admin</button>
            </div>
            <div id="adminUsersList"></div>
        </div>
    </div>

    <!-- ========== ABOUT ========== -->
    <div id="aboutPage" style="display:none;">
        <div class="section-header">
            <div>
                <h2 class="section-title">👥 Tentang Kelompok Kami</h2>
                <p class="section-subtitle">Proyek Sistem Informasi Booking Hotel - Sulawesi Utara</p>
            </div>
            <div id="aboutEditBtn" style="display:none;">
                <button class="btn-warning" onclick="showPage('admin')">✏️ Kelola Anggota</button>
            </div>
        </div>
        <div id="teamGrid" class="team-grid"></div>
    </div>
</main>

<footer class="footer">
    <div class="container">
        <p>© 2026 CariHotelKu - Sulawesi Utara, Indonesia</p>
    </div>
</footer>

<!-- ═══════════════ MODALS ═══════════════ -->

<!-- Hotel Detail Modal -->
<div id="hotelModal" class="modal">
    <div class="modal-container">
        <div class="modal-header">
            <h2 id="modalHotelName">Hotel</h2>
            <span class="modal-close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<!-- Booking Form Modal -->
<div id="bookingModal" class="modal">
    <div class="modal-container" style="max-width:500px;">
        <div class="modal-header">
            <h2>Form Pemesanan</h2>
            <span class="modal-close" onclick="closeBookingModal()">&times;</span>
        </div>
        <div class="modal-body" id="bookingForm"></div>
    </div>
</div>

<!-- Cancel Request Modal (Customer) -->
<div id="cancelRequestModal" class="modal">
    <div class="modal-container" style="max-width:440px;">
        <div class="modal-header">
            <h2>❌ Batalkan Pemesanan</h2>
            <span class="modal-close" onclick="closeCancelRequestModal()">&times;</span>
        </div>
        <div class="modal-body">
            <p style="margin-bottom:16px; color:#64748b; font-size:14px;">
                Permintaan pembatalan akan dikirim ke admin untuk dikonfirmasi.
            </p>
            <div class="form-group">
                <label>Hotel: <strong id="cancelHotelName"></strong></label>
                <input type="hidden" id="cancelBookingId">
            </div>
            <div class="form-group">
                <label>Alasan Pembatalan <span style="color:#dc2626;">*</span></label>
                <textarea id="cancelReason" rows="3"
                    style="width:100%; padding:10px; border-radius:12px; border:1px solid #e2e8f0; resize:vertical;"
                    placeholder="Tuliskan alasan pembatalan Anda..."></textarea>
            </div>
            <button class="btn-submit" style="background:#dc2626;" onclick="submitCancelRequest()">
                Kirim Permintaan Pembatalan
            </button>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div id="reviewModal" class="modal">
    <div class="modal-container" style="max-width:500px;">
        <div class="modal-header">
            <h2>⭐ Beri Rating & Review</h2>
            <span class="modal-close" onclick="closeReviewModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form onsubmit="submitReview(event)">
                <input type="hidden" id="reviewBookingId">
                <input type="hidden" id="reviewHotelId">
                <input type="hidden" id="reviewRating" value="0">
                <div class="form-group">
                    <label>Hotel: <strong id="reviewHotelName"></strong></label>
                </div>
                <div class="form-group">
                    <label>Rating Anda:</label>
                    <div class="star-rating">
                        <span class="star" onclick="setRating(1)">★</span>
                        <span class="star" onclick="setRating(2)">★</span>
                        <span class="star" onclick="setRating(3)">★</span>
                        <span class="star" onclick="setRating(4)">★</span>
                        <span class="star" onclick="setRating(5)">★</span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Komentar (opsional):</label>
                    <textarea id="reviewComment" rows="4"
                        style="width:100%; padding:10px; border-radius:12px; border:1px solid #e2e8f0;"
                        placeholder="Ceritakan pengalaman Anda menginap di sini..."></textarea>
                </div>
                <button type="submit" class="btn-submit">Kirim Review</button>
            </form>
        </div>
    </div>
</div>

<!-- Edit Hotel Modal -->
<div id="editHotelModal" class="modal">
    <div class="modal-container" style="max-width:500px;">
        <div class="modal-header">
            <h2>✏️ Edit Hotel</h2>
            <span class="modal-close" onclick="closeEditHotelModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="editHotelForm" onsubmit="saveHotelEdit(event)">
                <input type="hidden" id="editHotelId">
                <div class="form-group">
                    <label>Nama Hotel</label>
                    <input type="text" id="editHotelName" required>
                </div>
                <div class="form-group">
                    <label>Lokasi</label>
                    <select id="editHotelLocation" required>
                        <option value="Manado">Manado</option>
                        <option value="Likupang">Likupang</option>
                        <option value="Bitung">Bitung</option>
                        <option value="Tomohon">Tomohon</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Harga per malam (Rp)</label>
                    <input type="number" id="editHotelPrice" required>
                </div>
                <div class="form-group">
                    <label>Rating (0 - 5)</label>
                    <input type="number" step="0.1" min="0" max="5" id="editHotelRating" required>
                </div>
                <div class="form-group">
                    <label>Icon (emoji)</label>
                    <input type="text" id="editHotelIcon" placeholder="🏨" required>
                </div>
                <!-- GAMBAR HOTEL -->
                <div class="form-group">
                    <label>Path / URL Gambar Hotel</label>
                    <input type="text" id="editHotelImage" placeholder="images/hotels/nama-hotel.jpg">
                    <small style="color:#64748b; font-size:11px;">
                        Contoh: images/hotels/grand-whiz.jpg · Kosongkan jika memakai ikon emoji
                    </small>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea id="editHotelDescription" rows="3"
                        style="width:100%; padding:8px; border-radius:12px; border:1px solid #e2e8f0;"></textarea>
                </div>
                <div class="form-group">
                    <label>Fasilitas (pisahkan dengan koma)</label>
                    <input type="text" id="editHotelAmenities" placeholder="Kolam Renang, WiFi, Parkir">
                </div>
                <button type="submit" class="btn-submit">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>

<!-- Team Member Modal -->
<div id="teamMemberModal" class="modal">
    <div class="modal-container" style="max-width:450px;">
        <div class="modal-header">
            <h2 id="teamModalTitle">Tambah Anggota</h2>
            <span class="modal-close" onclick="closeTeamMemberModal()">&times;</span>
        </div>
        <div class="modal-body" id="teamMemberForm"></div>
    </div>
</div>

<!-- Auth Modal -->
<div id="authModal" class="modal auth-modal">
    <div class="modal-container">
        <div class="modal-header">
            <h2 id="authTitle">Masuk</h2>
            <span class="modal-close" onclick="closeAuthModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="auth-tabs">
                <button class="auth-tab active" onclick="switchAuthTab('login')">Masuk</button>
                <button class="auth-tab" onclick="switchAuthTab('register')">Daftar</button>
            </div>
            <div id="authFormContainer"></div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-container" style="max-width:450px;">
        <div class="modal-header">
            <h2>Tambah Staff / Admin</h2>
            <span class="modal-close" onclick="closeAddUserModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="addUserFormModal">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" id="newUserName" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="newUserEmail" required>
                </div>
                <div class="form-group">
                    <label>Password (min. 6 karakter)</label>
                    <input type="password" id="newUserPassword" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select id="newUserRole">
                        <option value="staff">Staff (Kelola Hotel & Booking)</option>
                        <option value="admin">Admin (Semua Akses)</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Tambah Akun</button>
            </form>
        </div>
    </div>
</div>

<div id="toast" class="toast"></div>
<script src="script.js"></script>
</body>
</html>