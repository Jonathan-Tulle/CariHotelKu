// script.js — CariHotelKu (versi lengkap dengan semua fitur baru)
const API_BASE = 'api/';
let currentUser  = null;
let currentHotel = null;
let editingMemberId = null;

const roomTypes = [
    { name: "Deluxe Room",    multiplier: 1.0, capacity: 2, bed: "1 King Bed" },
    { name: "Executive Suite",multiplier: 1.6, capacity: 3, bed: "1 King Bed + Sofa" },
    { name: "Family Room",    multiplier: 1.8, capacity: 4, bed: "2 Queen Beds" }
];

// ══════════════════════════════════════════════
//  REAL-TIME CLOCK
// ══════════════════════════════════════════════
function updateClock() {
    const now = new Date();
    const options = {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    };
    const clockEl = document.getElementById('realtimeClock');
    if (clockEl) clockEl.textContent = '🕐 ' + now.toLocaleString('id-ID', options);
}
setInterval(updateClock, 1000);

// ══════════════════════════════════════════════
//  DATE CONSTRAINTS (search form)
// ══════════════════════════════════════════════
function setDateConstraints() {
    const today    = new Date();
    today.setHours(0, 0, 0, 0);
    const todayStr = today.toISOString().split('T')[0];

    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    const tomorrowStr = tomorrow.toISOString().split('T')[0];

    const dayAfter = new Date(today);
    dayAfter.setDate(dayAfter.getDate() + 3);
    const dayAfterStr = dayAfter.toISOString().split('T')[0];

    const checkinEl  = document.getElementById('searchCheckin');
    const checkoutEl = document.getElementById('searchCheckout');

    if (!checkinEl || !checkoutEl) return;

    // Minimum hari ini untuk check-in, besok untuk check-out
    checkinEl.min  = todayStr;
    checkoutEl.min = tomorrowStr;

    // Default values
    checkinEl.value  = tomorrowStr;
    checkoutEl.value = dayAfterStr;

    checkinEl.addEventListener('change', function () {
        if (!this.value) return;
        const next = new Date(this.value);
        next.setDate(next.getDate() + 1);
        const nextStr = next.toISOString().split('T')[0];
        checkoutEl.min = nextStr;
        if (checkoutEl.value <= this.value) {
            checkoutEl.value = nextStr;
        }
    });

    checkoutEl.addEventListener('change', function () {
        if (this.value && checkinEl.value && this.value <= checkinEl.value) {
            showToast('Tanggal check-out harus setelah check-in!', 'error');
            const next = new Date(checkinEl.value);
            next.setDate(next.getDate() + 1);
            this.value = next.toISOString().split('T')[0];
        }
    });
}

// ══════════════════════════════════════════════
//  HELPERS
// ══════════════════════════════════════════════
function showToast(msg, type) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.style.display = 'block';
    toast.style.background = type === 'error' ? '#dc2626' : '#1e293b';
    setTimeout(() => toast.style.display = 'none', 3500);
}

async function fetchAPI(endpoint, options = {}) {
    const res  = await fetch(API_BASE + endpoint, { credentials: 'include', ...options });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Terjadi kesalahan');
    return data;
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

// ══════════════════════════════════════════════
//  AUTH
// ══════════════════════════════════════════════
async function checkAuth() {
    try {
        const data = await fetchAPI('getUser.php');
        if (data.loggedIn) {
            currentUser = { id: data.id, name: data.name, email: data.email, role: data.role };
            updateNav();
            if (currentUser.role === 'admin') {
                renderAdminDashboard();
                setTimeout(() => { loadAdminHotels(); renderAdminTeamList(); }, 100);
            } else if (currentUser.role === 'customer') {
                await renderBookings();
                await checkForCancelledBookings();
            }
        } else {
            currentUser = null;
            updateNav();
        }
    } catch(e) { console.error(e); }
}

function updateNav() {
    const loggedIn = !!currentUser;
    const isAdmin  = currentUser && currentUser.role === 'admin';
    document.getElementById('navLoginBtn').style.display     = loggedIn ? 'none' : 'block';
    document.getElementById('navRegisterBtn').style.display  = loggedIn ? 'none' : 'block';
    document.getElementById('navLogoutBtn').style.display    = loggedIn ? 'block' : 'none';
    document.getElementById('navBookingsLink').style.display = (loggedIn && !isAdmin) ? 'block' : 'none';
    document.getElementById('navAdminLink').style.display    = isAdmin ? 'block' : 'none';
    document.getElementById('navExploreLink').style.display  = !isAdmin ? 'block' : 'none';
    document.getElementById('searchCard').style.display      = !isAdmin ? 'block' : 'none';
}

function openAuthModal(isRegister) {
    document.getElementById('authTitle').innerText = isRegister ? 'Daftar Akun' : 'Masuk';
    document.getElementById('authFormContainer').innerHTML = isRegister
        ? `<form class="auth-form" onsubmit="register(event)">
               <input type="text"     id="regName"     placeholder="Nama Lengkap" required>
               <input type="email"    id="regEmail"    placeholder="Email" required>
               <input type="password" id="regPassword" placeholder="Password (min. 6 karakter)" required>
               <input type="password" id="regConfirm"  placeholder="Konfirmasi Password" required>
               <button class="btn-submit">Daftar</button>
           </form>
           <p style="text-align:center;margin-top:12px;font-size:12px;color:#666;">
               Dengan mendaftar, Anda menyetujui Syarat &amp; Ketentuan</p>`
        : `<form class="auth-form" onsubmit="login(event)">
               <input type="email"    id="loginEmail"    placeholder="Email" required>
               <input type="password" id="loginPassword" placeholder="Password" required>
               <button class="btn-submit">Masuk</button>
           </form>
           <hr>
           <button onclick="demoLogin()"  style="width:100%;margin-top:8px;padding:10px;background:white;border:1px solid #e2e8f0;border-radius:30px;cursor:pointer;">🔑 Demo Customer</button>
           <button onclick="adminLogin()" style="width:100%;margin-top:8px;padding:10px;background:white;border:1px solid #e2e8f0;border-radius:30px;cursor:pointer;">👑 Demo Admin</button>`;
    document.getElementById('authModal').classList.add('active');
}

async function login(e) {
    e.preventDefault();
    const email    = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    try {
        const data  = await fetchAPI('login.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({email, password}) });
        currentUser = { id:data.id, name:data.name, email:data.email, role:data.role };
        showToast(`Selamat datang, ${data.name}`);
        closeAuthModal();
        updateNav();
        if (currentUser.role === 'admin') {
            await renderAdminDashboard(); await loadAdminHotels(); await renderAdminTeamList();
            showPage('admin');
        } else {
            showPage('home'); await renderBookings(); await checkForCancelledBookings();
        }
    } catch(e) { showToast(e.message, 'error'); }
}

async function register(e) {
    e.preventDefault();
    const name     = document.getElementById('regName').value.trim();
    const email    = document.getElementById('regEmail').value.trim();
    const password = document.getElementById('regPassword').value;
    const confirm  = document.getElementById('regConfirm').value;
    if (name.length < 3)                         { showToast('Nama minimal 3 karakter', 'error'); return; }
    if (!/^[a-zA-Z\s]+$/.test(name))             { showToast('Nama hanya boleh huruf dan spasi', 'error'); return; }
    if (!email.includes('@'))                     { showToast('Email tidak valid', 'error'); return; }
    if (password.length < 6)                     { showToast('Password minimal 6 karakter', 'error'); return; }
    if (password !== confirm)                    { showToast('Konfirmasi password tidak cocok', 'error'); return; }
    try {
        await fetchAPI('register.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({name, email, password}) });
        showToast('Pendaftaran berhasil! Silakan login');
        ['regName','regEmail','regPassword','regConfirm'].forEach(id => document.getElementById(id).value = '');
        switchAuthTab('login');
    } catch(e) { showToast(e.message, 'error'); }
}

async function demoLogin() {
    try {
        const data  = await fetchAPI('login.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({email:'customer@example.com', password:'password'}) });
        currentUser = { id:data.id, name:data.name, email:data.email, role:data.role };
        showToast(`Selamat datang, ${data.name}`);
        closeAuthModal(); updateNav(); showPage('home');
        await renderBookings(); await checkForCancelledBookings();
    } catch(e) { showToast('Demo gagal', 'error'); }
}

async function adminLogin() {
    try {
        const data  = await fetchAPI('login.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({email:'admin@CariHotelKu.com', password:'password'}) });
        currentUser = { id:data.id, name:data.name, email:data.email, role:data.role };
        showToast(`Selamat datang, ${data.name} (Admin)`);
        closeAuthModal(); updateNav();
        await renderAdminDashboard(); await loadAdminHotels(); await renderAdminTeamList();
        showPage('admin');
    } catch(e) { showToast('Demo admin gagal', 'error'); }
}

async function logout() {
    await fetchAPI('logout.php', { method:'POST' });
    currentUser = null; updateNav(); showPage('home');
    showToast('Logout berhasil');
}

function switchAuthTab(tab) { openAuthModal(tab === 'register'); }

// ══════════════════════════════════════════════
//  HOTEL RENDERING (with image support)
// ══════════════════════════════════════════════
async function renderHotels(containerId, hotelsList) {
    const container = document.getElementById(containerId);
    if (!container) return;
    let html = '';
    for (let hotel of hotelsList) {
        let amenities = [];
        try { amenities = JSON.parse(hotel.amenities); } catch(e) { amenities = []; }

        // Gambar hotel: pakai image_path jika ada, fallback ke ikon emoji
        const imageContent = hotel.image_path
            ? `<img src="${escapeHtml(hotel.image_path)}" alt="${escapeHtml(hotel.name)}"
                    style="width:100%;height:100%;object-fit:cover;"
                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
               <span class="hotel-fallback-icon" style="display:none;font-size:48px;">${hotel.icon}</span>`
            : `<!-- Gambar hotel taruh disini -->
               <span style="font-size:48px;">${hotel.icon}</span>`;

        html += `
        <div class="hotel-card" onclick="openHotelModal(${hotel.id})">
            <div class="hotel-image">
                ${imageContent}
                <span class="hotel-badge">⭐ ${parseFloat(hotel.rating).toFixed(1)}</span>
                <span class="hotel-price-tag">Rp ${parseInt(hotel.price).toLocaleString('id-ID')}</span>
            </div>
            <div class="hotel-info">
                <h3 class="hotel-name">${escapeHtml(hotel.name)}</h3>
                <div class="hotel-location">📍 ${escapeHtml(hotel.location)}</div>
                <div class="rating">
                    <span class="rating-score">${parseFloat(hotel.rating).toFixed(1)}</span>⭐ Ulasan
                </div>
                <div class="price-row">
                    <span>${amenities.slice(0,3).join(' • ')}</span>
                    <span class="price-amount">Rp ${parseInt(hotel.price).toLocaleString('id-ID')}<span style="font-size:11px;">/malam</span></span>
                </div>
            </div>
        </div>`;
    }
    container.innerHTML = html || '<p style="grid-column:1/-1;text-align:center;padding:40px;color:#64748b;">Tidak ada hotel ditemukan.</p>';
}

async function loadHotels() {
    try {
        const data = await fetchAPI('getHotels.php');
        window.allHotels = data;
        renderHotels('hotelGrid', data.slice(0, 4));
    } catch(e) { showToast('Gagal memuat hotel', 'error'); }
}

async function openHotelModal(hotelId) {
    try {
        currentHotel = await fetchAPI(`getHotelById.php?id=${hotelId}`);

        // Ambil tanggal dari form search (atau default)
        const today    = new Date();
        const checkinEl= document.getElementById('searchCheckin');
        const checkoutEl=document.getElementById('searchCheckout');

        let checkin  = checkinEl.value;
        let checkout = checkoutEl.value;
        const todayStr   = today.toISOString().split('T')[0];
        const tomorrowStr= new Date(today.getTime() + 86400000).toISOString().split('T')[0];
        const dayAfterStr= new Date(today.getTime() + 3*86400000).toISOString().split('T')[0];

        if (!checkin || checkin < todayStr)  checkin  = tomorrowStr;
        if (!checkout|| checkout <= checkin) checkout = dayAfterStr;

        const nights = Math.max(1, Math.ceil((new Date(checkout) - new Date(checkin)) / 86400000));

        document.getElementById('modalHotelName').innerHTML = currentHotel.icon + ' ' + escapeHtml(currentHotel.name);

        let amenities = [];
        try { amenities = JSON.parse(currentHotel.amenities); } catch(e) { amenities = []; }

        // Gambar di modal
        const modalImage = currentHotel.image_path
            ? `<div style="width:100%;height:200px;border-radius:16px;overflow:hidden;margin-bottom:16px;">
                   <img src="${escapeHtml(currentHotel.image_path)}" alt="${escapeHtml(currentHotel.name)}"
                        style="width:100%;height:100%;object-fit:cover;"
                        onerror="this.parentElement.style.display='none';">
               </div>`
            : `<!-- Gambar hotel taruh disini -->`;

        let roomsHtml = `
            ${modalImage}
            <p><strong>⭐ Rating:</strong> ${parseFloat(currentHotel.rating).toFixed(1)} / 5</p>
            <p><strong>📝 Deskripsi:</strong> ${escapeHtml(currentHotel.description)}</p>
            <p><strong>✨ Fasilitas:</strong> ${amenities.join(' • ')}</p>
            <hr>
            <h3>🛏️ Pilih Tipe Kamar <small style="font-weight:400;font-size:14px;">(${nights} malam: ${checkin} → ${checkout})</small></h3>`;

        for (let room of roomTypes) {
            const totalPrice = Math.round(currentHotel.price * room.multiplier * nights);
            roomsHtml += `
            <div class="room-option" onclick="openBookingForm('${room.name}', ${room.multiplier}, ${nights}, ${totalPrice}, '${checkin}', '${checkout}')">
                <div>
                    <strong>${room.name}</strong><br>
                    ${room.bed} • ${room.capacity} tamu
                </div>
                <div class="room-price">
                    Rp ${Math.round(currentHotel.price * room.multiplier).toLocaleString('id-ID')}<br>
                    <small>/malam</small><br>
                    <strong>Total: Rp ${totalPrice.toLocaleString('id-ID')}</strong>
                </div>
            </div>`;
        }

        // Review section
        try {
            const reviews = await fetchAPI(`getReviews.php?hotel_id=${hotelId}`);
            roomsHtml += `
            <hr>
            <div style="margin-top:20px;">
                <h3 style="margin-bottom:15px;">📝 Ulasan Pengunjung
                    <span style="font-size:12px;font-weight:400;color:#666;">(${reviews.length} ulasan)</span>
                </h3>`;

            if (reviews.length > 0) {
                roomsHtml += `<div style="max-height:300px;overflow-y:auto;">`;
                for (let r of reviews) {
                    const stars = Array.from({length:5}, (_,i) => i < r.rating ? '⭐' : '☆').join('');
                    roomsHtml += `
                    <div style="background:#f8fafc;border-radius:12px;padding:12px;margin-bottom:12px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                            <strong>👤 ${escapeHtml(r.user_name)}</strong>
                            <span style="color:#f5a623;font-size:14px;">${stars}</span>
                        </div>
                        <div style="font-size:13px;color:#444;margin-top:8px;font-style:italic;">"${escapeHtml(r.comment)}"</div>
                        <div style="font-size:10px;color:#999;margin-top:8px;">📅 ${r.created_at}</div>
                    </div>`;
                }
                roomsHtml += `</div>`;
            } else {
                roomsHtml += `
                <div style="text-align:center;padding:20px;background:#f8fafc;border-radius:12px;color:#999;">
                    <p>📝 Belum ada ulasan untuk hotel ini.</p>
                    <p style="font-size:12px;">Jadilah yang pertama memberikan review setelah menginap!</p>
                </div>`;
            }
            roomsHtml += `</div>`;
        } catch(e) { console.error('Gagal memuat review:', e); }

        document.getElementById('modalBody').innerHTML = roomsHtml;
        document.getElementById('hotelModal').classList.add('active');
    } catch(e) { showToast('Gagal memuat detail hotel', 'error'); }
}

// ══════════════════════════════════════════════
//  BOOKING FORM
// ══════════════════════════════════════════════
async function openBookingForm(roomName, multiplier, nights, totalPrice, checkin, checkout) {
    if (!currentUser) { showToast('Silakan login terlebih dahulu', 'error'); openAuthModal(false); return; }
    if (currentUser.role !== 'customer') { showToast('Hanya customer yang bisa booking', 'error'); return; }

    // ── Validasi tanggal (real-time) ──
    const today       = new Date(); today.setHours(0,0,0,0);
    const checkinDate = new Date(checkin);
    const checkoutDate= new Date(checkout);

    if (checkinDate < today) {
        showToast('⚠️ Tanggal check-in sudah berlalu! Silakan pilih tanggal lain.', 'error');
        return;
    }
    if (checkoutDate <= checkinDate) {
        showToast('⚠️ Tanggal check-out harus setelah tanggal check-in!', 'error');
        return;
    }

    document.getElementById('bookingForm').innerHTML = `
    <form onsubmit="processBooking(event,'${roomName}',${multiplier},${nights},${totalPrice},'${checkin}','${checkout}')">
        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" id="fullname" value="${escapeHtml(currentUser.name)}" required
                   onkeypress="return hanyaHurufDanSpasi(event)" style="background:white;">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" id="email" value="${escapeHtml(currentUser.email)}" required style="background:white;">
        </div>
        <div class="form-group">
            <label>No. Telepon</label>
            <input type="tel" id="phone" placeholder="08123456789" required
                   onkeypress="return hanyaAngka(event)" style="background:white;">
        </div>
        <div class="form-group">
            <label>Hotel</label>
            <input type="text" value="${escapeHtml(currentHotel.name)}" readonly style="background:#f0f2f5;">
        </div>
        <div class="form-group">
            <label>Tipe Kamar</label>
            <input type="text" value="${roomName}" readonly style="background:#f0f2f5;">
        </div>
        <div class="form-group">
            <label>Check-in</label>
            <input type="text" value="${checkin}" readonly>
        </div>
        <div class="form-group">
            <label>Check-out</label>
            <input type="text" value="${checkout}" readonly>
        </div>
        <div class="form-group">
            <label>Jumlah Malam</label>
            <input type="text" value="${nights} malam" readonly>
        </div>
        <div class="form-group">
            <label>Total Harga</label>
            <input type="text" value="Rp ${totalPrice.toLocaleString('id-ID')}" readonly
                   style="background:#f0f2f5;font-weight:bold;color:#1e6f5c;">
        </div>
        <button type="submit" class="btn-submit">Konfirmasi Booking</button>
    </form>`;

    document.getElementById('bookingModal').classList.add('active');
}

function hanyaHurufDanSpasi(e) {
    const char = String.fromCharCode(e.which || e.keyCode);
    if (/[a-zA-Z\s]/.test(char)) return true;
    e.preventDefault(); return false;
}
function hanyaAngka(e) {
    const char = String.fromCharCode(e.which || e.keyCode);
    if (/[0-9]/.test(char)) return true;
    e.preventDefault(); return false;
}

async function processBooking(event, roomName, multiplier, nights, totalPrice, checkin, checkout) {
    event.preventDefault();
    const name  = document.getElementById('fullname').value.trim();
    const email = document.getElementById('email').value.trim();
    const phone = document.getElementById('phone').value.trim();

    if (!name || name.length < 3)             { showToast('Nama minimal 3 karakter', 'error'); return; }
    if (!/^[a-zA-Z\s]+$/.test(name))         { showToast('Nama hanya boleh huruf dan spasi', 'error'); return; }
    if (!email || !email.includes('@'))       { showToast('Email tidak valid', 'error'); return; }
    if (!phone || !/^[0-9]+$/.test(phone))   { showToast('No. telepon hanya boleh angka', 'error'); return; }
    if (phone.length < 10 || phone.length > 13) { showToast('No. telepon harus 10-13 digit', 'error'); return; }

    // Cek lagi tanggal sebelum submit (pastikan belum berlalu sejak modal dibuka)
    const today       = new Date(); today.setHours(0,0,0,0);
    const checkinDate = new Date(checkin);
    const checkoutDate= new Date(checkout);
    if (checkinDate < today)            { showToast('Tanggal check-in sudah berlalu!', 'error'); closeBookingModal(); return; }
    if (checkoutDate <= checkinDate)    { showToast('Tanggal check-out harus setelah check-in!', 'error'); return; }

    try {
        const data = await fetchAPI('createBooking.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ hotelId:currentHotel.id, roomName, nights, checkin, checkout, totalPrice, phone })
        });
        showToast(`✅ Booking berhasil! Kode: ${data.code}`);
        closeBookingModal(); closeModal();
        if (currentUser.role === 'customer') showPage('bookings');
        await renderBookings();
    } catch(e) { showToast(e.message, 'error'); }
}

// ══════════════════════════════════════════════
//  CUSTOMER: RENDER BOOKINGS
// ══════════════════════════════════════════════
async function renderBookings() {
    if (!currentUser || currentUser.role !== 'customer') return;
    try {
        const bookings  = await fetchAPI('getMyBookings.php');
        const container = document.getElementById('bookingsList');
        if (bookings.length === 0) {
            container.innerHTML = '<div style="padding:40px;text-align:center;background:white;border-radius:16px;">Belum ada pesanan. Yuk booking hotel!</div>';
            return;
        }
        const today = new Date(); today.setHours(0,0,0,0);
        let html = '';
        for (let b of bookings) {
            const checkoutDate = new Date(b.checkout); checkoutDate.setHours(0,0,0,0);
            const checkinDate  = new Date(b.checkin);  checkinDate.setHours(0,0,0,0);

            let statusBadge = '', cancelInfo = '', actionButtons = '';

            if (b.status === 'confirmed') {
                statusBadge = '<span class="status-badge status-confirmed">✓ Dikonfirmasi</span>';
                // Tombol review (hanya kalau sudah checkout)
                if (checkoutDate < today) {
                    actionButtons += `<button class="btn-review" onclick="openReviewModal(${b.id},${b.hotel_id},'${escapeHtml(b.hotel_name)}')">✍️ Beri Review</button> `;
                }
                // Tombol request cancel (hanya kalau belum check-in)
                if (checkinDate >= today) {
                    actionButtons += `<button class="btn-cancel-req" onclick="openCancelRequestModal(${b.id},'${escapeHtml(b.hotel_name)}')">❌ Batalkan</button> `;
                }
            } else if (b.status === 'cancel_requested') {
                statusBadge  = '<span class="status-badge status-pending">⏳ Menunggu Konfirmasi</span>';
                cancelInfo   = `<div style="font-size:11px;color:#92400e;margin-top:5px;">Alasan: ${escapeHtml(b.cancel_request_reason || '-')}</div>`;
            } else if (b.status === 'cancelled') {
                statusBadge = '<span class="status-badge status-cancelled">✗ Dibatalkan</span>';
                if (b.cancel_reason) {
                    cancelInfo = `<div style="font-size:11px;color:#dc2626;margin-top:5px;">Alasan: ${escapeHtml(b.cancel_reason)}</div>`;
                }
            }

            // Struk selalu tersedia
            const struktBtn = `<a href="receipt.php?code=${b.code}" target="_blank" class="btn-receipt">🧾 Struk</a>`;

            html += `
            <div class="booking-item">
                <div class="booking-info">
                    <strong>${escapeHtml(b.hotel_name)}</strong><br>
                    ${escapeHtml(b.room_name)} • ${b.nights} malam<br>
                    ${b.checkin} → ${b.checkout}<br>
                    <span style="font-size:12px;color:#64748b;">Kode: <strong>${b.code}</strong></span>
                    ${cancelInfo}
                    <div class="booking-actions" style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
                        ${actionButtons}${struktBtn}
                    </div>
                </div>
                <div class="booking-right">
                    ${statusBadge}<br>
                    <span class="price-amount" style="font-size:16px;">Rp ${parseInt(b.total_price).toLocaleString('id-ID')}</span>
                </div>
            </div>`;
        }
        container.innerHTML = html;
    } catch(e) { showToast('Gagal memuat pesanan', 'error'); }
}

async function checkForCancelledBookings() {
    if (!currentUser || currentUser.role !== 'customer') return;
    try {
        const bookings = await fetchAPI('getMyBookings.php');
        const cancelled = bookings.filter(b => b.status === 'cancelled');
        if (cancelled.length > 0) {
            const names = cancelled.map(b => b.hotel_name).join(', ');
            showToast(`⚠️ ${cancelled.length} booking dibatalkan: ${names}. Cek halaman Pesanan Saya.`, 'error');
        }
    } catch(e) { console.error(e); }
}

// ══════════════════════════════════════════════
//  CANCEL REQUEST (Customer)
// ══════════════════════════════════════════════
function openCancelRequestModal(bookingId, hotelName) {
    document.getElementById('cancelBookingId').value = bookingId;
    document.getElementById('cancelHotelName').innerText = hotelName;
    document.getElementById('cancelReason').value = '';
    document.getElementById('cancelRequestModal').classList.add('active');
}

function closeCancelRequestModal() {
    document.getElementById('cancelRequestModal').classList.remove('active');
}

async function submitCancelRequest() {
    const bookingId = document.getElementById('cancelBookingId').value;
    const reason    = document.getElementById('cancelReason').value.trim();
    if (!reason) { showToast('Alasan pembatalan harus diisi', 'error'); return; }
    try {
        const res = await fetchAPI('cancelRequest.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ booking_id: parseInt(bookingId), reason })
        });
        showToast(res.message);
        closeCancelRequestModal();
        await renderBookings();
    } catch(e) { showToast(e.message, 'error'); }
}

// ══════════════════════════════════════════════
//  REVIEW
// ══════════════════════════════════════════════
function openReviewModal(bookingId, hotelId, hotelName) {
    document.getElementById('reviewBookingId').value = bookingId;
    document.getElementById('reviewHotelId').value   = hotelId;
    document.getElementById('reviewHotelName').innerText = hotelName;
    document.getElementById('reviewComment').value   = '';
    document.getElementById('reviewRating').value    = 0;
    document.querySelectorAll('#reviewModal .star').forEach(s => s.classList.remove('active'));
    document.getElementById('reviewModal').classList.add('active');
}

function setRating(rating) {
    document.getElementById('reviewRating').value = rating;
    document.querySelectorAll('#reviewModal .star').forEach((s, i) => {
        s.classList.toggle('active', i < rating);
    });
}

function closeReviewModal() { document.getElementById('reviewModal').classList.remove('active'); }

async function submitReview(event) {
    event.preventDefault();
    const bookingId = document.getElementById('reviewBookingId').value;
    const hotelId   = document.getElementById('reviewHotelId').value;
    const rating    = parseInt(document.getElementById('reviewRating').value);
    const comment   = document.getElementById('reviewComment').value;
    if (rating === 0) { showToast('Pilih rating terlebih dahulu', 'error'); return; }
    try {
        await fetchAPI('addReview.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ booking_id: bookingId, hotel_id: hotelId, rating, comment })
        });
        showToast('⭐ Review berhasil disimpan! Terima kasih.');
        closeReviewModal(); await renderBookings();
        if (currentHotel && currentHotel.id == hotelId) await openHotelModal(hotelId);
    } catch(e) { showToast(e.message, 'error'); }
}

// ══════════════════════════════════════════════
//  SEARCH HOTELS
// ══════════════════════════════════════════════
async function searchHotels(e) {
    e.preventDefault();
    if (currentUser && currentUser.role === 'admin') { showToast('Admin tidak bisa mencari hotel', 'error'); return; }
    const location  = document.getElementById('searchLocation').value;
    const priceMin  = parseInt(document.getElementById('searchPriceMin').value) || 0;
    const priceMax  = parseInt(document.getElementById('searchPriceMax').value) || 5000000;
    const checkin   = document.getElementById('searchCheckin').value;
    const checkout  = document.getElementById('searchCheckout').value;

    // Validasi tanggal saat search
    const today = new Date(); today.setHours(0,0,0,0);
    if (checkin && new Date(checkin) < today) {
        showToast('Tanggal check-in tidak boleh di masa lalu', 'error'); return;
    }
    if (checkin && checkout && new Date(checkout) <= new Date(checkin)) {
        showToast('Tanggal check-out harus setelah check-in', 'error'); return;
    }

    let filtered = window.allHotels || [];
    if (location) filtered = filtered.filter(h => h.location === location);
    filtered = filtered.filter(h => h.price >= priceMin && h.price <= priceMax);
    if (filtered.length === 0) showToast('Tidak ada hotel dalam filter tersebut', 'error');

    renderHotels('exploreGrid', filtered);
    showPage('explore');

    const locs = [...new Set((window.allHotels || []).map(h => h.location))];
    let chips = `<div class="chip active" onclick="filterByLocation('')">Semua</div>`;
    locs.forEach(loc => chips += `<div class="chip" onclick="filterByLocation('${loc}')">${loc}</div>`);
    document.getElementById('filterChips').innerHTML = chips;
}

async function filterByLocation(loc) {
    const filtered = loc ? (window.allHotels || []).filter(h => h.location === loc) : (window.allHotels || []);
    renderHotels('exploreGrid', filtered);
}

// ══════════════════════════════════════════════
//  ADMIN DASHBOARD
// ══════════════════════════════════════════════
async function renderAdminDashboard() {
    if (!currentUser || currentUser.role !== 'admin') return;
    try {
        const data = await fetchAPI('getAdminData.php');

        // Stats (lebih kecil)
        const cancelCount = data.cancelRequests || 0;
        document.getElementById('adminStats').innerHTML = `
            <div class="stat-card-sm"><div class="stat-number-sm">${data.totalBookings}</div><div class="stat-label-sm">Total Pesanan</div></div>
            <div class="stat-card-sm"><div class="stat-number-sm">${data.confirmedBookings}</div><div class="stat-label-sm">Dikonfirmasi</div></div>
            <div class="stat-card-sm"><div class="stat-number-sm">${data.totalHotels}</div><div class="stat-label-sm">Total Hotel</div></div>`;

        // Badge cancel req
        const badge = document.getElementById('cancelReqBadge');
        if (badge) {
            badge.textContent = cancelCount;
            badge.style.background = cancelCount > 0 ? '#dc2626' : '#10b981';
        }

        // Cancel requests
        renderAdminCancelRequests(data.cancelRequestList || []);

        // All bookings
        let ordersHtml = '';
        for (let b of data.bookings) {
            const statusClass = b.status === 'confirmed' ? 'status-confirmed'
                              : b.status === 'cancelled' ? 'status-cancelled' : 'status-pending';
            const statusText  = b.status === 'confirmed' ? '✓ Confirmed'
                              : b.status === 'cancelled' ? '✗ Cancelled' : '⏳ Req. Batal';
            ordersHtml += `
            <div class="admin-card">
                <div>
                    <strong>${escapeHtml(b.hotel_name)}</strong><br>
                    ${escapeHtml(b.room_name)} • ${b.nights} malam | ${b.checkin} → ${b.checkout}<br>
                    Pemesan: ${escapeHtml(b.user_name)} (${escapeHtml(b.phone)})<br>
                    <span style="font-size:11px;color:#64748b;">Kode: ${b.code}</span>
                </div>
                <div style="text-align:right;">
                    Rp ${parseInt(b.total_price).toLocaleString('id-ID')}<br>
                    <span class="status-badge ${statusClass}">${statusText}</span>
                </div>
            </div>`;
        }
        document.getElementById('adminOrdersList').innerHTML = ordersHtml || '<div class="empty-state">Belum ada pesanan</div>';
    } catch(e) { showToast('Gagal memuat admin data', 'error'); }
}

function renderAdminCancelRequests(list) {
    const container = document.getElementById('adminCancelRequestsList');
    if (!container) return;
    if (list.length === 0) {
        container.innerHTML = '<div class="empty-state" style="background:#fef9ec;color:#92400e;">Tidak ada permintaan pembatalan saat ini.</div>';
        return;
    }
    let html = '';
    for (let b of list) {
        html += `
        <div class="cancel-req-card">
            <div>
                <strong>${escapeHtml(b.hotel_name)}</strong><br>
                ${escapeHtml(b.room_name)} • ${b.nights} malam | ${b.checkin} → ${b.checkout}<br>
                Customer: <strong>${escapeHtml(b.user_name)}</strong> | ${escapeHtml(b.phone)}<br>
                <span style="font-size:11px;color:#64748b;">Kode: ${b.code}</span><br>
                <span class="cancel-reason-label">Alasan: ${escapeHtml(b.cancel_request_reason || '-')}</span>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end;">
                <span style="font-weight:700;color:#1e6f5c;">Rp ${parseInt(b.total_price).toLocaleString('id-ID')}</span>
                <button class="btn-success" onclick="manageCancelRequest(${b.id},'approve')">✓ Setujui</button>
                <button class="btn-danger"  onclick="manageCancelRequest(${b.id},'reject')">✗ Tolak</button>
            </div>
        </div>`;
    }
    container.innerHTML = html;
}

async function manageCancelRequest(bookingId, action) {
    const confirmMsg = action === 'approve'
        ? 'Setujui pembatalan booking ini? Booking akan dibatalkan permanen.'
        : 'Tolak permintaan pembatalan? Booking akan tetap aktif.';
    if (!confirm(confirmMsg)) return;
    try {
        const res = await fetchAPI('manageCancelRequest.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ booking_id: bookingId, action })
        });
        showToast(res.message);
        await renderAdminDashboard();
    } catch(e) { showToast(e.message, 'error'); }
}

// ══════════════════════════════════════════════
//  EXPORT EXCEL
// ══════════════════════════════════════════════
function initExportYears() {
    const currentYear = new Date().getFullYear();
    const years = [];
    for (let y = currentYear; y >= currentYear - 5; y--) years.push(y);

    ['exportFromYear','exportToYear'].forEach(id => {
        const sel = document.getElementById(id);
        if (!sel) return;
        sel.innerHTML = '';
        years.forEach(y => {
            const opt = document.createElement('option');
            opt.value = y; opt.textContent = y;
            sel.appendChild(opt);
        });
    });

    // Default: from = awal tahun ini, to = bulan ini
    const now = new Date();
    const fromMonthEl = document.getElementById('exportFromMonth');
    const toMonthEl   = document.getElementById('exportToMonth');
    if (fromMonthEl) fromMonthEl.value = '1';
    if (toMonthEl)   toMonthEl.value   = String(now.getMonth() + 1);
}

function exportBookings() {
    const fromMonth = document.getElementById('exportFromMonth').value;
    const fromYear  = document.getElementById('exportFromYear').value;
    const toMonth   = document.getElementById('exportToMonth').value;
    const toYear    = document.getElementById('exportToYear').value;

    if (!fromMonth || !fromYear || !toMonth || !toYear) {
        showToast('Pilih rentang bulan dan tahun', 'error'); return;
    }

    const url = `api/exportBookings.php?from_month=${fromMonth}&from_year=${fromYear}&to_month=${toMonth}&to_year=${toYear}`;
    window.open(url, '_blank');
    showToast('⬇️ Mengunduh file Excel...');
}

// ══════════════════════════════════════════════
//  ADMIN: HOTELS
// ══════════════════════════════════════════════
async function loadAdminHotels() {
    try {
        const data = await fetchAPI('getAdminData.php');
        let html = '';
        for (let h of data.hotels) {
            const imgPreview = h.image_path
                ? `<img src="${escapeHtml(h.image_path)}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:8px;margin-right:8px;vertical-align:middle;">`
                : `<span style="font-size:24px;margin-right:8px;">${h.icon}</span>`;
            html += `
            <div class="admin-card">
                <div>${imgPreview}<strong>${escapeHtml(h.name)}</strong><br>
                    📍 ${escapeHtml(h.location)} • Rp ${parseInt(h.price).toLocaleString('id-ID')}/malam<br>
                    ⭐ ${parseFloat(h.rating).toFixed(1)}
                </div>
                <div>
                    <button class="btn-warning" onclick="editHotel(${h.id})">✏️ Edit</button>
                    <button class="btn-danger"  onclick="deleteHotel(${h.id})">🗑️ Hapus</button>
                </div>
            </div>`;
        }
        html += `<button class="btn-search" onclick="addHotel()" style="margin-top:16px;">+ Tambah Hotel</button>`;
        document.getElementById('adminHotelList').innerHTML = html;
    } catch(e) { showToast('Gagal memuat hotel', 'error'); }
}

async function editHotel(id) {
    try {
        const hotel = await fetchAPI(`getHotelById.php?id=${id}`);
        if (!hotel) return;
        document.getElementById('editHotelId').value          = hotel.id;
        document.getElementById('editHotelName').value        = hotel.name;
        document.getElementById('editHotelLocation').value    = hotel.location;
        document.getElementById('editHotelPrice').value       = hotel.price;
        document.getElementById('editHotelRating').value      = hotel.rating;
        document.getElementById('editHotelIcon').value        = hotel.icon;
        document.getElementById('editHotelImage').value       = hotel.image_path || '';
        document.getElementById('editHotelDescription').value = hotel.description || '';
        let ams = [];
        try { ams = JSON.parse(hotel.amenities); } catch(e) { ams = []; }
        document.getElementById('editHotelAmenities').value   = ams.join(', ');
        document.getElementById('editHotelModal').classList.add('active');
    } catch(e) { showToast('Gagal memuat data hotel', 'error'); }
}

async function saveHotelEdit(event) {
    event.preventDefault();
    const id          = document.getElementById('editHotelId').value;
    const name        = document.getElementById('editHotelName').value;
    const location    = document.getElementById('editHotelLocation').value;
    const price       = parseInt(document.getElementById('editHotelPrice').value);
    const rating      = parseFloat(document.getElementById('editHotelRating').value);
    const icon        = document.getElementById('editHotelIcon').value;
    const image_path  = document.getElementById('editHotelImage').value.trim();
    const description = document.getElementById('editHotelDescription').value;
    const amenities   = document.getElementById('editHotelAmenities').value
                            .split(',').map(a => a.trim()).filter(a => a);
    try {
        await fetchAPI('editHotel.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, name, location, price, rating, icon, image_path, description, amenities })
        });
        showToast('Hotel berhasil diupdate');
        closeEditHotelModal();
        await renderAdminDashboard(); await loadHotels(); await loadAdminHotels();
    } catch(e) { showToast(e.message, 'error'); }
}

function closeEditHotelModal() { document.getElementById('editHotelModal').classList.remove('active'); }

async function deleteHotel(id) {
    if (!confirm('Hapus hotel ini? Semua booking terkait akan dibatalkan otomatis.')) return;
    try {
        const result = await fetchAPI('deleteHotel.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
        });
        showToast(result.message);
        await renderAdminDashboard(); await loadHotels(); await loadAdminHotels();
    } catch(e) { showToast(e.message, 'error'); }
}

async function addHotel() {
    const name     = prompt('Nama hotel:');
    const location = prompt('Lokasi (Manado/Likupang/Bitung/Tomohon):');
    const price    = prompt('Harga per malam (Rp):');
    if (name && location && price) {
        await fetchAPI('addHotel.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, location, price: parseInt(price) })
        });
        showToast('Hotel ditambahkan');
        await renderAdminDashboard(); await loadHotels(); await loadAdminHotels();
    }
}

// ══════════════════════════════════════════════
//  ADMIN: KELOLA STAFF & ADMIN
// ══════════════════════════════════════════════
async function loadAdminUsers() {
    try {
        const res   = await fetch('api/manageUsers.php?action=get', { credentials:'include' });
        const users = await res.json();
        let html = '';
        for (let u of users) {
            const badge = u.role === 'admin'
                ? '<span style="background:#1e6f5c;color:white;padding:4px 12px;border-radius:20px;font-size:11px;">👑 Admin</span>'
                : '<span style="background:#f59e0b;color:white;padding:4px 12px;border-radius:20px;font-size:11px;">👔 Staff</span>';
            html += `
            <div style="background:white;border-radius:16px;padding:16px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div><strong>${escapeHtml(u.name)}</strong><br>${escapeHtml(u.email)}<br>${badge}</div>
                <button class="btn-danger" onclick="deleteAdminUser(${u.id})">🗑️ Hapus</button>
            </div>`;
        }
        document.getElementById('adminUsersList').innerHTML = html || '<div style="background:white;border-radius:16px;padding:20px;text-align:center;">Belum ada staff atau admin.</div>';
    } catch(e) {
        document.getElementById('adminUsersList').innerHTML = '<div style="background:white;border-radius:16px;padding:20px;text-align:center;">Gagal memuat data.</div>';
    }
}

async function deleteAdminUser(id) {
    if (!confirm('Hapus akun ini? Pengguna tidak akan bisa login lagi.')) return;
    try {
        const res  = await fetch('api/manageUsers.php?action=delete', {
            method: 'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ id }), credentials: 'include'
        });
        const data = await res.json();
        showToast(data.message, res.ok ? 'success' : 'error');
        if (res.ok) loadAdminUsers();
    } catch(e) { showToast(e.message, 'error'); }
}

function openAddUserModal() {
    ['newUserName','newUserEmail','newUserPassword'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('newUserRole').value = 'staff';
    document.getElementById('addUserModal').classList.add('active');
}
function closeAddUserModal() { document.getElementById('addUserModal').classList.remove('active'); }

// ══════════════════════════════════════════════
//  ADMIN: TEAM MEMBERS
// ══════════════════════════════════════════════
async function renderAdminTeamList() {
    try {
        const members = await fetchAPI('getTeamMembers.php');
        let html = '';
        for (let m of members) {
            html += `
            <div class="admin-card">
                <div><strong>${escapeHtml(m.name)}</strong><br>${escapeHtml(m.role)}<br>NIM: ${escapeHtml(m.nim)} | ${escapeHtml(m.email)}<br>Icon: ${m.icon}</div>
                <div>
                    <button class="btn-warning" onclick="openEditTeamMemberModal(${m.id})">✏️ Edit</button>
                    <button class="btn-danger"  onclick="deleteTeamMember(${m.id})">🗑️ Hapus</button>
                </div>
            </div>`;
        }
        document.getElementById('adminTeamList').innerHTML = html;
    } catch(e) { showToast('Gagal memuat anggota', 'error'); }
}

async function renderTeam() {
    try {
        const members = await fetchAPI('getTeamMembers.php');
        let html = '';
        for (let m of members) {
            html += `
            <div class="team-card">
                <div class="team-avatar">${m.icon}</div>
                <h3 class="team-name">${escapeHtml(m.name)}</h3>
                <p class="team-role">${escapeHtml(m.role)}</p>
                <p class="team-nim">NIM: ${escapeHtml(m.nim)}</p>
                <p class="team-nim">${escapeHtml(m.email)}</p>
                ${currentUser && currentUser.role === 'admin' ? `
                <div class="team-actions">
                    <button class="btn-team-edit"   onclick="openEditTeamMemberModal(${m.id})">✏️ Edit</button>
                    <button class="btn-team-delete" onclick="deleteTeamMember(${m.id})">🗑️ Hapus</button>
                </div>` : ''}
            </div>`;
        }
        document.getElementById('teamGrid').innerHTML = html;
    } catch(e) { showToast('Gagal memuat anggota', 'error'); }
}

function openAddTeamMemberModal() {
    editingMemberId = null;
    document.getElementById('teamModalTitle').innerText = 'Tambah Anggota Kelompok';
    document.getElementById('teamMemberForm').innerHTML = `
    <form onsubmit="saveTeamMember(event)">
        <div class="form-group"><label>Nama Lengkap</label><input type="text" id="editName" required></div>
        <div class="form-group"><label>NIM</label><input type="text" id="editNim" required></div>
        <div class="form-group"><label>Role</label><input type="text" id="editRole" required></div>
        <div class="form-group"><label>Icon</label><input type="text" id="editIcon" placeholder="👨‍💻" required></div>
        <div class="form-group"><label>Email</label><input type="email" id="editEmail" required></div>
        <button type="submit" class="btn-submit">Simpan</button>
    </form>`;
    document.getElementById('teamMemberModal').classList.add('active');
}

async function openEditTeamMemberModal(id) {
    const members = await fetchAPI('getTeamMembers.php');
    const member  = members.find(m => m.id == id);
    if (!member) return;
    editingMemberId = id;
    document.getElementById('teamModalTitle').innerText = 'Edit Anggota Kelompok';
    document.getElementById('teamMemberForm').innerHTML = `
    <form onsubmit="saveTeamMember(event)">
        <div class="form-group"><label>Nama Lengkap</label><input type="text" id="editName" value="${escapeHtml(member.name)}" required></div>
        <div class="form-group"><label>NIM</label><input type="text" id="editNim" value="${escapeHtml(member.nim)}" required></div>
        <div class="form-group"><label>Role</label><input type="text" id="editRole" value="${escapeHtml(member.role)}" required></div>
        <div class="form-group"><label>Icon</label><input type="text" id="editIcon" value="${member.icon}" required></div>
        <div class="form-group"><label>Email</label><input type="email" id="editEmail" value="${escapeHtml(member.email)}" required></div>
        <button type="submit" class="btn-submit">Simpan Perubahan</button>
    </form>`;
    document.getElementById('teamMemberModal').classList.add('active');
}

async function saveTeamMember(event) {
    event.preventDefault();
    const data = {
        name:  document.getElementById('editName').value,
        nim:   document.getElementById('editNim').value,
        role:  document.getElementById('editRole').value,
        icon:  document.getElementById('editIcon').value,
        email: document.getElementById('editEmail').value
    };
    if (editingMemberId) {
        await fetchAPI('editTeamMember.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ id:editingMemberId, ...data }) });
        showToast('Anggota berhasil diupdate');
    } else {
        await fetchAPI('addTeamMember.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(data) });
        showToast('Anggota baru ditambahkan');
    }
    await renderTeam();
    if (currentUser && currentUser.role === 'admin') { await renderAdminDashboard(); renderAdminTeamList(); }
    closeTeamMemberModal();
}

async function deleteTeamMember(id) {
    if (!confirm('Yakin ingin menghapus anggota ini?')) return;
    await fetchAPI('deleteTeamMember.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ id }) });
    showToast('Anggota dihapus');
    await renderTeam();
    if (currentUser && currentUser.role === 'admin') renderAdminTeamList();
}

// ══════════════════════════════════════════════
//  ADMIN SECTION NAVIGATION
// ══════════════════════════════════════════════
function showAdminSection(section) {
    const sections = ['dashboard','hotels','team','users'];
    sections.forEach(s => {
        const el  = document.getElementById(`admin${s.charAt(0).toUpperCase()+s.slice(1)}Section`);
        const btn = document.getElementById(`nav${s.charAt(0).toUpperCase()+s.slice(1)}`);
        if (el)  el.style.display  = (s === section) ? 'block' : 'none';
        if (btn) btn.classList.toggle('active', s === section);
    });
    if (section === 'users')     loadAdminUsers();
    if (section === 'hotels')    loadAdminHotels();
    if (section === 'team')      renderAdminTeamList();
    if (section === 'dashboard') renderAdminDashboard();
}

// ══════════════════════════════════════════════
//  PAGE NAVIGATION
// ══════════════════════════════════════════════
function showPage(page) {
    document.getElementById('homePage').style.display      = page === 'home' ? 'block' : 'none';
    document.getElementById('explorePage').style.display   = (page === 'explore' && (!currentUser || currentUser.role !== 'admin')) ? 'block' : 'none';
    document.getElementById('bookingsPage').style.display  = (page === 'bookings' && currentUser && currentUser.role === 'customer') ? 'block' : 'none';
    document.getElementById('adminPage').style.display     = (page === 'admin' && currentUser && currentUser.role === 'admin') ? 'block' : 'none';
    document.getElementById('aboutPage').style.display     = page === 'about' ? 'block' : 'none';
    document.getElementById('heroSection').style.display   = (page === 'home' || page === 'explore') ? 'block' : 'none';

    if (page === 'about') {
        renderTeam();
        document.getElementById('aboutEditBtn').style.display = (currentUser && currentUser.role === 'admin') ? 'block' : 'none';
    }
    if (page === 'bookings') renderBookings();
    if (page === 'admin') {
        renderAdminDashboard(); loadAdminHotels(); renderAdminTeamList();
        showAdminSection('dashboard');
    }
}

// ══════════════════════════════════════════════
//  MODAL CLOSE HELPERS
// ══════════════════════════════════════════════
function closeModal()          { document.getElementById('hotelModal').classList.remove('active'); }
function closeBookingModal()   { document.getElementById('bookingModal').classList.remove('active'); }
function closeAuthModal()      { document.getElementById('authModal').classList.remove('active'); }
function closeTeamMemberModal(){ document.getElementById('teamMemberModal').classList.remove('active'); }

// ══════════════════════════════════════════════
//  EVENT LISTENERS
// ══════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
    // Form tambah user
    const addUserForm = document.getElementById('addUserFormModal');
    if (addUserForm) {
        addUserForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name     = document.getElementById('newUserName').value;
            const email    = document.getElementById('newUserEmail').value;
            const password = document.getElementById('newUserPassword').value;
            const role     = document.getElementById('newUserRole').value;
            if (password.length < 6) { showToast('Password minimal 6 karakter', 'error'); return; }
            try {
                const res  = await fetch('api/manageUsers.php?action=create', {
                    method: 'POST', headers:{'Content-Type':'application/json'},
                    body: JSON.stringify({name, email, password, role}), credentials:'include'
                });
                const data = await res.json();
                showToast(data.message, res.ok ? 'success' : 'error');
                if (res.ok) { closeAddUserModal(); loadAdminUsers(); }
            } catch(e) { showToast(e.message, 'error'); }
        });
    }
});

// ══════════════════════════════════════════════
//  INIT
// ══════════════════════════════════════════════
window.onload = async () => {
    updateClock();
    setDateConstraints();
    initExportYears();
    await checkAuth();
    await loadHotels();
    await renderTeam();
};