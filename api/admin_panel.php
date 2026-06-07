<?php
require_once 'config.php';
if (!isAdmin()) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Staff & Admin</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .staff-card { background: white; border-radius: 16px; padding: 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .badge-admin { background: #1e6f5c; color: white; padding: 4px 12px; border-radius: 20px; font-size: 11px; }
        .badge-staff { background: #f59e0b; color: white; padding: 4px 12px; border-radius: 20px; font-size: 11px; }
        .form-add { background: white; border-radius: 16px; padding: 20px; margin-bottom: 24px; }
        .form-group { margin-bottom: 12px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border-radius: 12px; border: 1px solid #e2e8f0; }
        .btn-search { margin-top: 0; }
    </style>
</head>
<body>
    <div class="container" style="padding: 40px 0;">
        <h2>👥 Kelola Staff & Admin</h2>
        
        <div class="form-add">
            <h3>Tambah Akun Baru</h3>
            <form id="addUserForm">
                <div class="form-group">
                    <input type="text" id="userName" placeholder="Nama Lengkap" required>
                </div>
                <div class="form-group">
                    <input type="email" id="userEmail" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <input type="password" id="userPassword" placeholder="Password (min. 6 karakter)" required>
                </div>
                <div class="form-group">
                    <select id="userRole">
                        <option value="staff">Staff (Kelola Hotel & Booking)</option>
                        <option value="admin">Admin (Semua Akses)</option>
                    </select>
                </div>
                <button type="submit" class="btn-search">+ Tambah</button>
            </form>
        </div>
        
        <h3>Daftar Staff & Admin</h3>
        <div id="usersList"></div>
        
        <a href="index.php" class="btn-search" style="display:inline-block; margin-top:20px;">← Kembali ke Dashboard</a>
    </div>
    
    <script>
        async function loadUsers() {
            const res = await fetch('api/manageUsers.php?action=get', { credentials: 'include' });
            const users = await res.json();
            let html = '';
            for (let u of users) {
                const badge = u.role === 'admin' ? '<span class="badge-admin">Admin</span>' : '<span class="badge-staff">Staff</span>';
                html += `<div class="staff-card">
                            <div><strong>${escapeHtml(u.name)}</strong><br>${escapeHtml(u.email)}<br>${badge}</div>
                            <button class="btn-danger" onclick="deleteUser(${u.id})">🗑️ Hapus</button>
                         </div>`;
            }
            document.getElementById('usersList').innerHTML = html || '<p>Belum ada staff atau admin.</p>';
        }
        
        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
        
        async function deleteUser(id) {
            if (confirm('Hapus akun ini?')) {
                const res = await fetch('api/manageUsers.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id }),
                    credentials: 'include'
                });
                const data = await res.json();
                alert(data.message);
                if (res.ok) loadUsers();
            }
        }
        
        document.getElementById('addUserForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('userName').value;
            const email = document.getElementById('userEmail').value;
            const password = document.getElementById('userPassword').value;
            const role = document.getElementById('userRole').value;
            
            const res = await fetch('api/manageUsers.php?action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name, email, password, role }),
                credentials: 'include'
            });
            const data = await res.json();
            alert(data.message);
            if (res.ok) {
                document.getElementById('addUserForm').reset();
                loadUsers();
            }
        });
        
        loadUsers();
    </script>
</body>
</html>