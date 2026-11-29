<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Penghuni &amp; Layanan | Omah Amah</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/room.css') }}">
    <link rel="stylesheet" href="{{ asset('css/question.css') }}">
    <style>
        .custom-modal-overlay {
            position: fixed; inset: 0; background: rgba(10, 25, 49, 0.55);
            display: none; align-items: center; justify-content: center;
            padding: 20px; z-index: 10000; backdrop-filter: blur(4px);
        }
        .custom-modal-overlay.show { display: flex; }
        .custom-modal {
            background: #fff; width: 100%; max-width: 600px; border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
            display: flex; flex-direction: column; max-height: 90vh;
        }
        .custom-modal-header {
            padding: 20px 25px; border-bottom: 1px solid #edf0f5;
            display: flex; justify-content: space-between; align-items: center;
        }
        .custom-modal-header h3 { margin: 0; font-size: 18px; font-weight: 700; color: #1d2939; }
        .custom-modal-close { background: none; border: none; font-size: 20px; color: #667085; cursor: pointer; }
        .custom-modal-body { padding: 25px; overflow-y: auto; }
        .custom-modal-footer {
            padding: 15px 25px; border-top: 1px solid #edf0f5;
            display: flex; justify-content: flex-end; gap: 12px;
        }
    </style>
</head>
<body>
    @include('partials.sidebar')

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka atau ciutkan sidebar" aria-controls="sidebar" aria-expanded="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <div>
                    <h1>Penghuni &amp; Layanan</h1>
                    <p>Kelola penghuni kamar, tagihan sewa, keluhan, order laundry, dan pengumuman.</p>
                </div>
            </div>

            <div class="profile">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</div>
                <div class="profile-details">
                    <div class="profile-name">{{ auth()->user()->name ?? 'Administrator' }}</div>
                    <div class="profile-role">{{ auth()->user()?->role === 'super_admin' ? 'Super Admin' : 'Administrator' }}</div>
                </div>
            </div>
        </header>

        <section class="content-card question-management-card">
            <div class="question-tabs">
                <button type="button" class="question-tab active" data-tab="tenancies" onclick="switchTab('tenancies', this)">
                    Penghuni &amp; Kamar <span class="question-tab-count" id="cntTenancies">0</span>
                </button>
                <button type="button" class="question-tab" data-tab="payments" onclick="switchTab('payments', this)">
                    Tagihan &amp; Bayar <span class="question-tab-count" id="cntPayments">0</span>
                </button>
                <button type="button" class="question-tab" data-tab="complaints" onclick="switchTab('complaints', this)">
                    Keluhan Fasilitas <span class="question-tab-count" id="cntComplaints">0</span>
                </button>
                <button type="button" class="question-tab" data-tab="laundry" onclick="switchTab('laundry', this)">
                    Order Laundry <span class="question-tab-count" id="cntLaundry">0</span>
                </button>
                <button type="button" class="question-tab" data-tab="announcements" onclick="switchTab('announcements', this)">
                    Pengumuman &amp; Wi-Fi
                </button>
            </div>

            <div class="question-divider"></div>

            <!-- TAB 1: PENGHUNI & KAMAR -->
            <div id="tab-tenancies" class="resident-tab-panel">
                <div class="room-management-header">
                    <div class="room-management-heading">
                        <h2 class="section-title">Penempatan Kamar Penghuni</h2>
                        <p>Atur penghuni aktif beserta tipe/nomor kamar dan tanggal jatuh tempo.</p>
                    </div>
                    <button type="button" class="btn-add-room" onclick="openModal('tenancyModal')">
                        <i class="bi bi-plus-lg"></i> <span>Tempatkan Penghuni</span>
                    </button>
                </div>

                <div class="room-table-wrapper mb-4">
                    <table class="room-table">
                        <thead>
                            <tr>
                                <th>Penghuni</th>
                                <th>Kamar</th>
                                <th>Mulai</th>
                                <th>Jatuh Tempo</th>
                                <th>Sewa / Bulan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="adminTenanciesBody"></tbody>
                    </table>
                </div>

                <div class="room-management-header">
                    <div class="room-management-heading">
                        <h2 class="section-title">Akun Penghuni &amp; Pengunjung</h2>
                        <p>Ubah peran antara Pengunjung dan Penghuni sesuai status sewa.</p>
                    </div>
                </div>

                <div class="room-table-wrapper">
                    <table class="room-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Telepon</th>
                                <th>Peran Saat Ini</th>
                                <th>Ubah Peran</th>
                            </tr>
                        </thead>
                        <tbody id="adminUsersBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: TAGIHAN & BAYAR -->
            <div id="tab-payments" class="resident-tab-panel" style="display:none;">
                <div class="room-management-header">
                    <div class="room-management-heading">
                        <h2 class="section-title">Tagihan &amp; Verifikasi Pembayaran</h2>
                        <p>Terbitkan tagihan bulanan dan verifikasi bukti transfer penghuni.</p>
                    </div>
                    <button type="button" class="btn-add-room" onclick="openModal('paymentModal')">
                        <i class="bi bi-plus-lg"></i> <span>Buat Tagihan</span>
                    </button>
                </div>

                <div class="room-table-wrapper">
                    <table class="room-table">
                        <thead>
                            <tr>
                                <th>Penghuni</th>
                                <th>Periode</th>
                                <th>Nominal</th>
                                <th>Jatuh Tempo</th>
                                <th>Bukti</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="adminPaymentsBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: KELUHAN -->
            <div id="tab-complaints" class="resident-tab-panel" style="display:none;">
                <div class="room-management-header">
                    <div class="room-management-heading">
                        <h2 class="section-title">Keluhan Fasilitas Penghuni</h2>
                        <p>Tindak lanjuti laporan perbaikan kamar dan fasilitas bersama.</p>
                    </div>
                </div>

                <div class="room-table-wrapper">
                    <table class="room-table">
                        <thead>
                            <tr>
                                <th>Penghuni</th>
                                <th>Keluhan</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Tanggapan Admin</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="adminComplaintsBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: ORDER LAUNDRY -->
            <div id="tab-laundry" class="resident-tab-panel" style="display:none;">
                <div class="room-management-header">
                    <div class="room-management-heading">
                        <h2 class="section-title">Daftar Order Laundry Penghuni</h2>
                        <p>Perbarui status cucian penghuni secara berkala.</p>
                    </div>
                </div>

                <div class="room-table-wrapper">
                    <table class="room-table">
                        <thead>
                            <tr>
                                <th>Penghuni</th>
                                <th>Berat &amp; Biaya</th>
                                <th>Catatan</th>
                                <th>Estimasi Selesai</th>
                                <th>Status</th>
                                <th>Perbarui Status</th>
                            </tr>
                        </thead>
                        <tbody id="adminLaundryBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 5: PENGUMUMAN & WIFI -->
            <div id="tab-announcements" class="resident-tab-panel" style="display:none;">
                <div class="row g-3">
                    <div class="col-lg-5">
                        <h3 class="section-title mb-3">Info Wi-Fi Khusus Penghuni</h3>
                        <form id="wifiForm" class="mb-4">
                            <div class="mb-2">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Nama Wi-Fi (SSID)</label>
                                <input type="text" id="wifiName" class="form-control" placeholder="OmahAmah_WiFi">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Password Wi-Fi</label>
                                <input type="text" id="wifiPassword" class="form-control" placeholder="Kata sandi Wi-Fi">
                            </div>
                            <button type="submit" class="room-btn-save">Simpan Info Wi-Fi</button>
                        </form>

                        <h3 class="section-title mb-3">Terbitkan Pengumuman</h3>
                        <form id="announcementForm">
                            <div class="mb-2">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Kategori</label>
                                <select id="annCategory" class="form-control" required>
                                    <option value="umum">Umum</option>
                                    <option value="aturan">Aturan Kost</option>
                                    <option value="perawatan">Perawatan / Perbaikan</option>
                                    <option value="tagihan">Info Tagihan</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Judul Pengumuman</label>
                                <input type="text" id="annTitle" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Isi Pengumuman</label>
                                <textarea id="annContent" class="form-control" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="room-btn-save">Terbitkan Pengumuman</button>
                        </form>
                    </div>

                    <div class="col-lg-7">
                        <h3 class="section-title mb-3">Daftar Pengumuman Aktif</h3>
                        <div class="room-table-wrapper">
                            <table class="room-table" style="min-width:480px;">
                                <thead>
                                    <tr>
                                        <th>Judul &amp; Isi</th>
                                        <th>Kategori</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="adminAnnouncementsBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer class="dashboard-footer">
            &copy; 2026 Omah Amah · Smart Boarding House
        </footer>
    </main>

    <!-- MODAL PENEMPATAN PENGHUNI -->
    <div class="custom-modal-overlay" id="tenancyModal">
        <div class="custom-modal">
            <div class="custom-modal-header">
                <h3>Tempatkan Penghuni ke Kamar</h3>
                <button type="button" class="custom-modal-close" onclick="closeModal('tenancyModal')"><i class="bi bi-x-lg"></i></button>
            </div>
            <form id="tenancyForm">
                <div class="custom-modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Akun Pengguna</label>
                            <select id="tenUserId" class="form-control" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Pilih Kamar</label>
                            <select id="tenRoomId" class="form-control" required></select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nomor Kamar</label>
                            <input type="text" id="tenRoomNumber" class="form-control" placeholder="B01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Masuk</label>
                            <input type="date" id="tenStartDate" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jatuh Tempo</label>
                            <input type="date" id="tenDueDate" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Tarif Bulanan (Rp)</label>
                            <input type="number" id="tenRent" class="form-control" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="room-btn-reset" onclick="closeModal('tenancyModal')">Batal</button>
                    <button type="submit" class="room-btn-save">Simpan Penempatan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL BUAT TAGIHAN -->
    <div class="custom-modal-overlay" id="paymentModal">
        <div class="custom-modal">
            <div class="custom-modal-header">
                <h3>Buat Tagihan Penghuni</h3>
                <button type="button" class="custom-modal-close" onclick="closeModal('paymentModal')"><i class="bi bi-x-lg"></i></button>
            </div>
            <form id="paymentForm">
                <div class="custom-modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Penghuni</label>
                            <select id="payUserId" class="form-control" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Periode Tagihan</label>
                            <input type="text" id="payMonth" class="form-control" placeholder="Desember 2026" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nominal (Rp)</label>
                            <input type="number" id="payAmount" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Jatuh Tempo</label>
                            <input type="date" id="payDueDate" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="room-btn-reset" onclick="closeModal('paymentModal')"><i class="bi bi-x"></i> Batal</button>
                    <button type="submit" class="room-btn-save">Terbitkan Tagihan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/dashboard.js') }}"></script>
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let cachedOverview = null;

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
        }

        function formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }

        function switchTab(tab, btn) {
            document.querySelectorAll('.question-tab').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.resident-tab-panel').forEach(el => el.style.display = 'none');
            document.getElementById('tab-' + tab).style.display = 'block';
        }

        function openModal(id) { document.getElementById(id).classList.add('show'); }
        function closeModal(id) { document.getElementById(id).classList.remove('show'); }

        async function apiJson(url, method, body) {
            const res = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: body ? JSON.stringify(body) : undefined
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.message || 'Terjadi kesalahan.');
                return null;
            }
            return data;
        }

        function loadOverview() {
            fetch('/api/admin/residents/overview', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    if (!res.success) return;
                    const d = res.data;
                    cachedOverview = d;

                    document.getElementById('cntTenancies').textContent = d.tenancies.length;
                    document.getElementById('cntPayments').textContent = d.payments.length;
                    document.getElementById('cntComplaints').textContent = d.complaints.length;
                    document.getElementById('cntLaundry').textContent = d.laundry_orders.length;

                    // Select options
                    const userOpts = d.users.map(u => `<option value="${u.id}">${esc(u.name)} (${esc(u.role)})</option>`).join('');
                    document.getElementById('tenUserId').innerHTML = userOpts;
                    document.getElementById('payUserId').innerHTML = userOpts;
                    document.getElementById('tenRoomId').innerHTML = d.rooms.map(r => `<option value="${r.id}" data-price="${r.monthly_price || 0}" data-code="${esc(r.room_code)}">${esc(r.room_code)} - ${esc(r.name)}</option>`).join('');

                    const selectedRoom = d.rooms[0];
                    if (selectedRoom) {
                        document.getElementById('tenRoomNumber').value = selectedRoom.room_code || '';
                        document.getElementById('tenRent').value = selectedRoom.monthly_price || 0;
                    }

                    document.getElementById('wifiName').value = d.wifi?.wifi_name || '';
                    document.getElementById('wifiPassword').value = d.wifi?.wifi_password || '';

                    // Render Tenancies
                    document.getElementById('adminTenanciesBody').innerHTML = d.tenancies.length
                        ? d.tenancies.map(t => `
                            <tr>
                                <td><strong>${esc(t.user_name)}</strong><br><small>${esc(t.user_email)}</small></td>
                                <td>${esc(t.room_name)} (${esc(t.room_number || t.room_code)})</td>
                                <td>${esc(t.start_date)}</td>
                                <td>${esc(t.due_date)}</td>
                                <td class="room-price">${formatRp(t.monthly_rent)}</td>
                                <td><span class="room-status ${t.status === 'aktif' ? 'status-available' : 'status-repair'}"><span></span>${esc(t.status)}</span></td>
                                <td>${t.status === 'aktif' ? `<button type="button" class="room-btn-reset" style="padding:6px 10px;font-size:12px;" onclick="endTenancy(${t.id})">Akhiri</button>` : '-'}</td>
                            </tr>`).join('')
                        : '<tr><td colspan="7" class="text-center py-4">Belum ada data penempatan kamar.</td></tr>';

                    // Render Users
                    document.getElementById('adminUsersBody').innerHTML = d.users.length
                        ? d.users.map(u => `
                            <tr>
                                <td><strong>${esc(u.name)}</strong></td>
                                <td>${esc(u.email)}</td>
                                <td>${esc(u.phone || '-')}</td>
                                <td><span class="room-type">${esc(u.role)}</span></td>
                                <td>
                                    <select class="question-select" onchange="changeUserRole(${u.id}, this.value)">
                                        <option value="penghuni" ${u.role === 'penghuni' || u.role === 'user' ? 'selected' : ''}>penghuni</option>
                                        <option value="pengunjung" ${u.role === 'pengunjung' ? 'selected' : ''}>pengunjung</option>
                                    </select>
                                </td>
                            </tr>`).join('')
                        : '<tr><td colspan="5" class="text-center py-4">Belum ada akun pengguna.</td></tr>';

                    // Render Payments
                    document.getElementById('adminPaymentsBody').innerHTML = d.payments.length
                        ? d.payments.map(p => `
                            <tr>
                                <td><strong>${esc(p.user_name)}</strong></td>
                                <td>${esc(p.billing_month)}</td>
                                <td class="room-price">${formatRp(p.amount)}</td>
                                <td>${esc(p.due_date)}</td>
                                <td>${p.proof_url ? `<a href="${esc(p.proof_url)}" target="_blank" rel="noopener">Lihat Bukti</a>` : '-'}</td>
                                <td><span class="room-type">${esc(p.status)}</span></td>
                                <td class="d-flex gap-1">
                                    <button type="button" class="room-action-btn action-detail" title="Setujui Lunas" onclick="setPaymentStatus(${p.id}, 'lunas')"><i class="bi bi-check-lg"></i></button>
                                    <button type="button" class="room-action-btn action-delete" title="Tolak" onclick="setPaymentStatus(${p.id}, 'ditolak')"><i class="bi bi-x-lg"></i></button>
                                </td>
                            </tr>`).join('')
                        : '<tr><td colspan="7" class="text-center py-4">Belum ada tagihan.</td></tr>';

                    // Render Complaints
                    document.getElementById('adminComplaintsBody').innerHTML = d.complaints.length
                        ? d.complaints.map(c => `
                            <tr>
                                <td><strong>${esc(c.user_name)}</strong><br><small>${esc(c.room_name || '-')}</small></td>
                                <td><strong>${esc(c.title)}</strong><br><small>${esc(c.description)}</small></td>
                                <td><span class="room-type">${esc(c.category)}</span></td>
                                <td><span class="room-type">${esc(c.status)}</span></td>
                                <td>${esc(c.admin_response || '-')}</td>
                                <td>
                                    <button type="button" class="room-btn-save" style="padding:6px 10px;font-size:12px;" onclick="respondComplaint(${c.id})">Tanggapi</button>
                                </td>
                            </tr>`).join('')
                        : '<tr><td colspan="6" class="text-center py-4">Belum ada laporan keluhan.</td></tr>';

                    // Render Laundry Orders
                    document.getElementById('adminLaundryBody').innerHTML = d.laundry_orders.length
                        ? d.laundry_orders.map(o => `
                            <tr>
                                <td><strong>${esc(o.user_name)}</strong></td>
                                <td>${esc(o.weight_kg)} kg · ${formatRp(o.total_price)}</td>
                                <td>${esc(o.notes || '-')}</td>
                                <td>${esc(o.estimated_done_at || '-')}</td>
                                <td><span class="room-type">${esc(o.status)}</span></td>
                                <td>
                                    <select class="question-select" onchange="setLaundryStatus(${o.id}, this.value)">
                                        <option value="menunggu_diambil" ${o.status === 'menunggu_diambil' ? 'selected' : ''}>Menunggu Diambil</option>
                                        <option value="dicuci" ${o.status === 'dicuci' ? 'selected' : ''}>Dicuci</option>
                                        <option value="siap_diambil" ${o.status === 'siap_diambil' ? 'selected' : ''}>Siap Diambil</option>
                                        <option value="selesai" ${o.status === 'selesai' ? 'selected' : ''}>Selesai</option>
                                    </select>
                                </td>
                            </tr>`).join('')
                        : '<tr><td colspan="6" class="text-center py-4">Belum ada order laundry.</td></tr>';

                    // Render Announcements
                    document.getElementById('adminAnnouncementsBody').innerHTML = d.announcements.length
                        ? d.announcements.map(a => `
                            <tr>
                                <td><strong>${esc(a.title)}</strong><br><small>${esc(a.content)}</small></td>
                                <td><span class="room-type">${esc(a.category)}</span></td>
                                <td><button type="button" class="room-action-btn action-delete" onclick="deleteAnn(${a.id})"><i class="bi bi-trash"></i></button></td>
                            </tr>`).join('')
                        : '<tr><td colspan="3" class="text-center py-4">Belum ada pengumuman.</td></tr>';
                });
        }

        document.getElementById('tenRoomId').addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt) {
                document.getElementById('tenRoomNumber').value = opt.dataset.code || '';
                document.getElementById('tenRent').value = opt.dataset.price || 0;
            }
        });

        async function changeUserRole(id, role) {
            if (await apiJson(`/api/admin/users/${id}/role`, 'PUT', { role })) loadOverview();
        }
        async function endTenancy(id) {
            if (await apiJson(`/api/admin/tenancies/${id}/end`, 'PUT')) loadOverview();
        }
        async function setPaymentStatus(id, status) {
            const admin_note = status === 'ditolak' ? (prompt('Catatan penolakan (opsional):') || '') : 'Pembayaran diverifikasi admin';
            if (await apiJson(`/api/admin/payments/${id}`, 'PUT', { status, admin_note })) loadOverview();
        }
        async function respondComplaint(id) {
            const status = prompt('Status baru (baru / diproses / selesai):', 'diproses');
            if (!status) return;
            const admin_response = prompt('Tanggapan untuk penghuni:', 'Sedang ditindaklanjuti oleh tim omah amah.');
            if (await apiJson(`/api/admin/complaints/${id}`, 'PUT', { status, admin_response })) loadOverview();
        }
        async function setLaundryStatus(id, status) {
            if (await apiJson(`/api/admin/laundry-orders/${id}`, 'PUT', { status })) loadOverview();
        }
        async function deleteAnn(id) {
            if (await apiJson(`/api/admin/announcements/${id}`, 'DELETE')) loadOverview();
        }

        document.getElementById('tenancyForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await apiJson('/api/admin/tenancies', 'POST', {
                user_id: document.getElementById('tenUserId').value,
                room_id: document.getElementById('tenRoomId').value,
                room_number: document.getElementById('tenRoomNumber').value,
                start_date: document.getElementById('tenStartDate').value,
                due_date: document.getElementById('tenDueDate').value,
                monthly_rent: document.getElementById('tenRent').value,
            });
            if (ok) { closeModal('tenancyModal'); loadOverview(); }
        });

        document.getElementById('paymentForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await apiJson('/api/admin/payments', 'POST', {
                user_id: document.getElementById('payUserId').value,
                billing_month: document.getElementById('payMonth').value,
                amount: document.getElementById('payAmount').value,
                due_date: document.getElementById('payDueDate').value,
            });
            if (ok) { closeModal('paymentModal'); loadOverview(); }
        });

        document.getElementById('wifiForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await apiJson('/api/admin/wifi', 'PUT', {
                wifi_name: document.getElementById('wifiName').value,
                wifi_password: document.getElementById('wifiPassword').value,
            });
            if (ok) alert('Informasi Wi-Fi penghuni diperbarui.');
        });

        document.getElementById('announcementForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await apiJson('/api/admin/announcements', 'POST', {
                category: document.getElementById('annCategory').value,
                title: document.getElementById('annTitle').value,
                content: document.getElementById('annContent').value,
            });
            if (ok) { document.getElementById('announcementForm').reset(); loadOverview(); }
        });

        document.addEventListener('DOMContentLoaded', loadOverview);
    </script>
</body>
</html>
