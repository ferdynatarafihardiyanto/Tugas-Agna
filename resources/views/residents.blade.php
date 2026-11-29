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
        .resident-management-card {
            padding: 0;
            overflow: hidden;
        }

        .resident-tab-panel {
            padding: 26px;
        }

        .resident-tab-panel .room-management-header {
            margin-bottom: 18px;
        }

        .resident-section-block + .resident-section-block {
            margin-top: 28px;
            padding-top: 26px;
            border-top: 1px solid #edf0f5;
        }

        .resident-table {
            min-width: 720px;
        }

        .resident-table td small {
            display: inline-block;
            margin-top: 3px;
            color: #778397;
            font-size: 12px;
        }

        .resident-select {
            min-width: 155px;
            max-width: 195px;
            height: 38px;
            padding: 0 10px;
            border: 1px solid #dfe4ec;
            border-radius: 8px;
            background: #ffffff;
            color: #344054;
            font-size: 12px;
            font-weight: 600;
            outline: none;
        }

        .resident-select:focus {
            border-color: #4a80a8;
            box-shadow: 0 0 0 3px rgba(74, 128, 168, 0.12);
        }

        .resident-subcard {
            padding: 22px;
            border: 1px solid #e8ecf2;
            border-radius: 14px;
            background: #ffffff;
        }

        .resident-subcard-header {
            margin-bottom: 18px;
        }

        .resident-subcard-header .section-title {
            margin: 0 0 5px;
            font-size: 16px;
        }

        .resident-subcard-header p {
            margin: 0;
            color: #778397;
            font-size: 12px;
        }

        .resident-feedback {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
        }

        .resident-feedback.show {
            display: flex;
        }

        .resident-feedback.is-success {
            background: #e8f7ef;
            border: 1px solid #b8e6cd;
            color: #166534;
        }

        .resident-feedback.is-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        .custom-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(10, 25, 49, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 10000;
            backdrop-filter: blur(4px);
        }

        .custom-modal-overlay.show {
            display: flex;
        }

        .custom-modal {
            background: #fff;
            width: 100%;
            max-width: 580px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
            display: flex;
            flex-direction: column;
            max-height: 90vh;
        }

        .custom-modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid #edf0f5;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .custom-modal-header h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: #1d2939;
        }

        .custom-modal-close {
            background: none;
            border: none;
            font-size: 18px;
            color: #667085;
            cursor: pointer;
        }

        .custom-modal-body {
            padding: 24px;
            overflow-y: auto;
        }

        .custom-modal-footer {
            padding: 16px 24px;
            border-top: 1px solid #edf0f5;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .resident-tab-panel {
                padding: 18px;
            }

            .resident-subcard {
                padding: 18px;
            }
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

        <div id="residentFeedback" class="resident-feedback" role="status"></div>

        <section class="content-card question-management-card resident-management-card">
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
                <div class="resident-section-block">
                    <div class="room-management-header">
                        <div class="room-management-heading">
                            <h2 class="section-title">Penempatan Kamar Penghuni</h2>
                            <p>Atur penghuni aktif beserta tipe/nomor kamar dan tanggal jatuh tempo.</p>
                        </div>
                        <button type="button" class="btn-add-room" onclick="openTenancyModal()">
                            <i class="bi bi-plus-lg"></i> <span>Tempatkan Penghuni</span>
                        </button>
                    </div>

                    <div class="room-table-wrapper">
                        <table class="room-table resident-table">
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
                            <tbody id="adminTenanciesBody">
                                <tr><td colspan="7" class="text-center py-4">Memuat data penempatan kamar...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="resident-section-block">
                    <div class="room-management-header">
                        <div class="room-management-heading">
                            <h2 class="section-title">Daftar Akun Penghuni</h2>
                            <p>Akun penghuni yang terdaftar beserta status penempatan kamar saat ini.</p>
                        </div>
                    </div>

                    <div class="room-table-wrapper">
                        <table class="room-table resident-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Telepon</th>
                                    <th>Peran</th>
                                    <th>Status Hunian</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="adminUsersBody">
                                <tr><td colspan="6" class="text-center py-4">Memuat akun penghuni...</td></tr>
                            </tbody>
                        </table>
                    </div>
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
                    <table class="room-table resident-table">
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
                        <tbody id="adminPaymentsBody">
                            <tr><td colspan="7" class="text-center py-4">Memuat data tagihan...</td></tr>
                        </tbody>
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
                    <table class="room-table resident-table">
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
                        <tbody id="adminComplaintsBody">
                            <tr><td colspan="6" class="text-center py-4">Memuat daftar keluhan...</td></tr>
                        </tbody>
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
                    <table class="room-table resident-table">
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
                        <tbody id="adminLaundryBody">
                            <tr><td colspan="6" class="text-center py-4">Memuat daftar order laundry...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 5: PENGUMUMAN & WIFI -->
            <div id="tab-announcements" class="resident-tab-panel" style="display:none;">
                <div class="row g-4 align-items-start">
                    <div class="col-lg-5 d-flex flex-column gap-4">
                        <div class="resident-subcard">
                            <div class="resident-subcard-header">
                                <h3 class="section-title">Info Wi-Fi Khusus Penghuni</h3>
                                <p>Tampil khusus pada dashboard penghuni setelah login.</p>
                            </div>
                            <form id="wifiForm">
                                <div class="room-form-group mb-3">
                                    <label for="wifiName">Nama Wi-Fi (SSID)</label>
                                    <input type="text" id="wifiName" class="room-form-control" placeholder="OmahAmah_WiFi">
                                </div>
                                <div class="room-form-group mb-3">
                                    <label for="wifiPassword">Password Wi-Fi</label>
                                    <input type="text" id="wifiPassword" class="room-form-control" placeholder="Kata sandi Wi-Fi">
                                </div>
                                <div class="d-flex justify-content-end pt-2">
                                    <button type="submit" class="room-btn-save">Simpan Info Wi-Fi</button>
                                </div>
                            </form>
                        </div>

                        <div class="resident-subcard">
                            <div class="resident-subcard-header">
                                <h3 class="section-title">Terbitkan Pengumuman</h3>
                                <p>Info baru akan langsung muncul di papan info penghuni.</p>
                            </div>
                            <form id="announcementForm">
                                <div class="room-form-group mb-3">
                                    <label for="annCategory">Kategori</label>
                                    <select id="annCategory" class="room-form-control" required>
                                        <option value="umum">Umum</option>
                                        <option value="aturan">Aturan Kost</option>
                                        <option value="perawatan">Perawatan / Perbaikan</option>
                                        <option value="tagihan">Info Tagihan</option>
                                    </select>
                                </div>
                                <div class="room-form-group mb-3">
                                    <label for="annTitle">Judul Pengumuman</label>
                                    <input type="text" id="annTitle" class="room-form-control" placeholder="Contoh: Jadwal Pembersihan" required>
                                </div>
                                <div class="room-form-group mb-3">
                                    <label for="annContent">Isi Pengumuman</label>
                                    <textarea id="annContent" class="room-form-control" rows="3" placeholder="Tulis detail pengumuman untuk penghuni..." required></textarea>
                                </div>
                                <div class="d-flex justify-content-end pt-2">
                                    <button type="submit" class="room-btn-save">Terbitkan Pengumuman</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="resident-subcard">
                            <div class="resident-subcard-header">
                                <h3 class="section-title">Daftar Pengumuman Aktif</h3>
                                <p>Kelola pengumuman yang sedang ditampilkan kepada penghuni.</p>
                            </div>
                            <div class="room-table-wrapper">
                                <table class="room-table" style="min-width: 480px;">
                                    <thead>
                                        <tr>
                                            <th>Judul &amp; Isi</th>
                                            <th>Kategori</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="adminAnnouncementsBody">
                                        <tr><td colspan="3" class="text-center py-4">Memuat pengumuman...</td></tr>
                                    </tbody>
                                </table>
                            </div>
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
                            <label class="form-label fw-semibold" style="font-size:13px;">Akun Penghuni</label>
                            <select id="tenUserId" class="room-form-control" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:13px;">Pilih Kamar</label>
                            <select id="tenRoomId" class="room-form-control" required></select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:13px;">Nomor Kamar</label>
                            <input type="text" id="tenRoomNumber" class="room-form-control" placeholder="B01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:13px;">Tanggal Masuk</label>
                            <input type="date" id="tenStartDate" class="room-form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:13px;">Jatuh Tempo</label>
                            <input type="date" id="tenDueDate" class="room-form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold" style="font-size:13px;">Tarif Bulanan (Rp)</label>
                            <input type="number" id="tenRent" class="room-form-control" min="0" required>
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
                            <label class="form-label fw-semibold" style="font-size:13px;">Penghuni</label>
                            <select id="payUserId" class="room-form-control" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:13px;">Periode Tagihan</label>
                            <input type="text" id="payMonth" class="room-form-control" placeholder="Desember 2026" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:13px;">Nominal (Rp)</label>
                            <input type="number" id="payAmount" class="room-form-control" min="0" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold" style="font-size:13px;">Jatuh Tempo</label>
                            <input type="date" id="payDueDate" class="room-form-control" required>
                        </div>
                    </div>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="room-btn-reset" onclick="closeModal('paymentModal')">Batal</button>
                    <button type="submit" class="room-btn-save">Terbitkan Tagihan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL TANGGAPI KELUHAN -->
    <div class="custom-modal-overlay" id="complaintModal">
        <div class="custom-modal">
            <div class="custom-modal-header">
                <h3>Tanggapi Keluhan Fasilitas</h3>
                <button type="button" class="custom-modal-close" onclick="closeModal('complaintModal')"><i class="bi bi-x-lg"></i></button>
            </div>
            <form id="complaintResponseForm">
                <input type="hidden" id="compModalId">
                <div class="custom-modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:13px;">Status Penanganan</label>
                        <select id="compModalStatus" class="room-form-control" required>
                            <option value="baru">Baru</option>
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold" style="font-size:13px;">Tanggapan untuk Penghuni</label>
                        <textarea id="compModalResponse" class="room-form-control" rows="3" placeholder="Tuliskan progres atau hasil penanganan..." required></textarea>
                    </div>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="room-btn-reset" onclick="closeModal('complaintModal')">Batal</button>
                    <button type="submit" class="room-btn-save">Simpan Tanggapan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL TOLAK PEMBAYARAN -->
    <div class="custom-modal-overlay" id="rejectPaymentModal">
        <div class="custom-modal">
            <div class="custom-modal-header">
                <h3>Tolak Bukti Pembayaran</h3>
                <button type="button" class="custom-modal-close" onclick="closeModal('rejectPaymentModal')"><i class="bi bi-x-lg"></i></button>
            </div>
            <form id="rejectPaymentForm">
                <input type="hidden" id="rejectPaymentId">
                <div class="custom-modal-body">
                    <label class="form-label fw-semibold" style="font-size:13px;">Catatan Penolakan</label>
                    <textarea id="rejectPaymentNote" class="room-form-control" rows="3" placeholder="Contoh: Bukti transfer belum terbaca atau nominal tidak sesuai."></textarea>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="room-btn-reset" onclick="closeModal('rejectPaymentModal')">Batal</button>
                    <button type="submit" class="room-btn-save">Konfirmasi Penolakan</button>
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

        function showFeedback(message, isError = false) {
            const box = document.getElementById('residentFeedback');
            box.textContent = message;
            box.className = `resident-feedback show ${isError ? 'is-error' : 'is-success'}`;
            setTimeout(() => box.classList.remove('show'), 4000);
        }

        function switchTab(tab, btn) {
            document.querySelectorAll('.question-tab').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.resident-tab-panel').forEach(el => el.style.display = 'none');
            document.getElementById('tab-' + tab).style.display = 'block';
        }

        function openModal(id) { document.getElementById(id).classList.add('show'); }
        function closeModal(id) { document.getElementById(id).classList.remove('show'); }

        function openTenancyModal(presetUserId = null) {
            if (presetUserId) {
                document.getElementById('tenUserId').value = String(presetUserId);
            }
            openModal('tenancyModal');
        }

        function paymentStatusBadge(status) {
            const map = {
                lunas: ['status-available', 'Lunas'],
                menunggu_verifikasi: ['status-occupied', 'Menunggu Verifikasi'],
                ditolak: ['status-repair', 'Ditolak'],
                belum_lunas: ['status-repair', 'Belum Lunas'],
            };
            const item = map[status] || ['status-repair', esc(status)];
            return `<span class="room-status ${item[0]}"><span></span>${item[1]}</span>`;
        }

        function complaintStatusBadge(status) {
            const map = {
                selesai: ['status-available', 'Selesai'],
                diproses: ['status-occupied', 'Diproses'],
                baru: ['status-repair', 'Baru'],
            };
            const item = map[status] || ['status-repair', esc(status)];
            return `<span class="room-status ${item[0]}"><span></span>${item[1]}</span>`;
        }

        function laundryStatusBadge(status) {
            const map = {
                menunggu_diambil: ['status-repair', 'Menunggu Diambil'],
                dicuci: ['status-occupied', 'Dicuci'],
                siap_diambil: ['status-available', 'Siap Diambil'],
                selesai: ['status-available', 'Selesai'],
            };
            const item = map[status] || ['status-repair', esc(status)];
            return `<span class="room-status ${item[0]}"><span></span>${item[1]}</span>`;
        }

        function complaintCategoryLabel(cat) {
            const map = {
                fasilitas: 'Fasilitas Kamar',
                listrik_air: 'Listrik & Air',
                kebersihan: 'Kebersihan',
                keamanan: 'Keamanan',
                lainnya: 'Lainnya',
            };
            return map[cat] || esc(cat);
        }

        async function apiJson(url, method, body) {
            const res = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: body ? JSON.stringify(body) : undefined
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showFeedback(data.message || 'Terjadi kesalahan.', true);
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

                    const activeTenancyByUser = {};
                    d.tenancies.forEach(t => {
                        if (t.status === 'aktif') {
                            activeTenancyByUser[t.user_id] = t;
                        }
                    });

                    // Select options
                    const userOpts = d.users.length
                        ? d.users.map(u => `<option value="${u.id}">${esc(u.name)} (${esc(u.email)})</option>`).join('')
                        : '<option value="">Belum ada akun penghuni</option>';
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
                                <td><span class="room-status ${t.status === 'aktif' ? 'status-available' : 'status-repair'}"><span></span>${t.status === 'aktif' ? 'Aktif' : 'Selesai'}</span></td>
                                <td>${t.status === 'aktif' ? `<button type="button" class="room-btn-reset" style="min-height:34px;padding:6px 12px;font-size:12px;" onclick="endTenancy(${t.id})">Akhiri</button>` : '-'}</td>
                            </tr>`).join('')
                        : '<tr><td colspan="7" class="text-center py-4">Belum ada data penempatan kamar.</td></tr>';

                    // Render Resident Accounts (no pengunjung role)
                    document.getElementById('adminUsersBody').innerHTML = d.users.length
                        ? d.users.map(u => {
                            const activeTenancy = activeTenancyByUser[u.id];
                            const hunianBadge = activeTenancy
                                ? `<span class="room-status status-available"><span></span>${esc(activeTenancy.room_name)} (${esc(activeTenancy.room_number || activeTenancy.room_code)})</span>`
                                : '<span class="room-status status-repair"><span></span>Belum Ditempatkan</span>';
                            const actionHtml = activeTenancy
                                ? '<span style="font-size:12px;color:#778397;">Sudah menempati kamar</span>'
                                : `<button type="button" class="room-btn-save" style="min-height:34px;padding:6px 12px;font-size:12px;" onclick="openTenancyModal(${u.id})">+ Tempatkan</button>`;
                            return `
                                <tr>
                                    <td><strong>${esc(u.name)}</strong></td>
                                    <td>${esc(u.email)}</td>
                                    <td>${esc(u.phone || '-')}</td>
                                    <td><span class="room-type">Penghuni Kost</span></td>
                                    <td>${hunianBadge}</td>
                                    <td>${actionHtml}</td>
                                </tr>`;
                        }).join('')
                        : '<tr><td colspan="6" class="text-center py-4">Belum ada akun penghuni terdaftar.</td></tr>';

                    // Render Payments
                    document.getElementById('adminPaymentsBody').innerHTML = d.payments.length
                        ? d.payments.map(p => `
                            <tr>
                                <td><strong>${esc(p.user_name)}</strong></td>
                                <td>${esc(p.billing_month)}</td>
                                <td class="room-price">${formatRp(p.amount)}</td>
                                <td>${esc(p.due_date)}</td>
                                <td>${p.proof_url ? `<a href="${esc(p.proof_url)}" target="_blank" rel="noopener">Lihat Bukti</a>` : '-'}</td>
                                <td>${paymentStatusBadge(p.status)}</td>
                                <td>
                                    <div class="room-actions">
                                        <button type="button" class="room-action-btn action-detail" title="Setujui Lunas" onclick="setPaymentStatus(${p.id}, 'lunas')"><i class="bi bi-check-lg"></i></button>
                                        <button type="button" class="room-action-btn action-delete" title="Tolak Pembayaran" onclick="openRejectPaymentModal(${p.id})"><i class="bi bi-x-lg"></i></button>
                                    </div>
                                </td>
                            </tr>`).join('')
                        : '<tr><td colspan="7" class="text-center py-4">Belum ada tagihan.</td></tr>';

                    // Render Complaints
                    document.getElementById('adminComplaintsBody').innerHTML = d.complaints.length
                        ? d.complaints.map(c => `
                            <tr>
                                <td><strong>${esc(c.user_name)}</strong><br><small>${esc(c.room_name || '-')}</small></td>
                                <td><strong>${esc(c.title)}</strong><br><small>${esc(c.description)}</small></td>
                                <td><span class="room-type">${complaintCategoryLabel(c.category)}</span></td>
                                <td>${complaintStatusBadge(c.status)}</td>
                                <td>${esc(c.admin_response || '-')}</td>
                                <td>
                                    <button type="button" class="room-btn-save" style="min-height:34px;padding:6px 12px;font-size:12px;" onclick='openComplaintModal(${c.id}, ${JSON.stringify(c.status)}, ${JSON.stringify(c.admin_response || "")})'>Tanggapi</button>
                                </td>
                            </tr>`).join('')
                        : '<tr><td colspan="6" class="text-center py-4">Belum ada laporan keluhan.</td></tr>';

                    // Render Laundry Orders
                    document.getElementById('adminLaundryBody').innerHTML = d.laundry_orders.length
                        ? d.laundry_orders.map(o => `
                            <tr>
                                <td><strong>${esc(o.user_name)}</strong></td>
                                <td><strong>${esc(o.weight_kg)} kg</strong> · ${formatRp(o.total_price)}</td>
                                <td>${esc(o.notes || '-')}</td>
                                <td>${esc(o.estimated_done_at || '-')}</td>
                                <td>${laundryStatusBadge(o.status)}</td>
                                <td>
                                    <select class="resident-select" onchange="setLaundryStatus(${o.id}, this.value)">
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
                                <td>
                                    <div class="room-actions">
                                        <button type="button" class="room-action-btn action-delete" title="Hapus" onclick="deleteAnn(${a.id})"><i class="bi bi-trash"></i></button>
                                    </div>
                                </td>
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

        async function endTenancy(id) {
            const ok = await apiJson(`/api/admin/tenancies/${id}/end`, 'PUT');
            if (ok) { showFeedback('Masa sewa penghuni ditandai selesai.'); loadOverview(); }
        }

        async function setPaymentStatus(id, status, admin_note = 'Pembayaran diverifikasi admin') {
            const ok = await apiJson(`/api/admin/payments/${id}`, 'PUT', { status, admin_note });
            if (ok) { showFeedback('Status pembayaran berhasil diperbarui.'); loadOverview(); }
        }

        function openRejectPaymentModal(id) {
            document.getElementById('rejectPaymentId').value = id;
            document.getElementById('rejectPaymentNote').value = '';
            openModal('rejectPaymentModal');
        }

        function openComplaintModal(id, status, response) {
            document.getElementById('compModalId').value = id;
            document.getElementById('compModalStatus').value = status || 'diproses';
            document.getElementById('compModalResponse').value = response || 'Sedang ditindaklanjuti oleh tim Omah Amah.';
            openModal('complaintModal');
        }

        async function setLaundryStatus(id, status) {
            const ok = await apiJson(`/api/admin/laundry-orders/${id}`, 'PUT', { status });
            if (ok) { showFeedback('Status laundry berhasil diperbarui.'); loadOverview(); }
        }

        async function deleteAnn(id) {
            const ok = await apiJson(`/api/admin/announcements/${id}`, 'DELETE');
            if (ok) { showFeedback('Pengumuman berhasil dihapus.'); loadOverview(); }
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
            if (ok) { closeModal('tenancyModal'); showFeedback('Penempatan kamar penghuni berhasil disimpan.'); loadOverview(); }
        });

        document.getElementById('paymentForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await apiJson('/api/admin/payments', 'POST', {
                user_id: document.getElementById('payUserId').value,
                billing_month: document.getElementById('payMonth').value,
                amount: document.getElementById('payAmount').value,
                due_date: document.getElementById('payDueDate').value,
            });
            if (ok) { closeModal('paymentModal'); showFeedback('Tagihan penghuni berhasil diterbitkan.'); loadOverview(); }
        });

        document.getElementById('complaintResponseForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const id = document.getElementById('compModalId').value;
            const ok = await apiJson(`/api/admin/complaints/${id}`, 'PUT', {
                status: document.getElementById('compModalStatus').value,
                admin_response: document.getElementById('compModalResponse').value,
            });
            if (ok) { closeModal('complaintModal'); showFeedback('Tanggapan keluhan berhasil disimpan.'); loadOverview(); }
        });

        document.getElementById('rejectPaymentForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const id = document.getElementById('rejectPaymentId').value;
            const note = document.getElementById('rejectPaymentNote').value.trim();
            closeModal('rejectPaymentModal');
            await setPaymentStatus(id, 'ditolak', note || 'Bukti pembayaran perlu dikirim ulang.');
        });

        document.getElementById('wifiForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await apiJson('/api/admin/wifi', 'PUT', {
                wifi_name: document.getElementById('wifiName').value,
                wifi_password: document.getElementById('wifiPassword').value,
            });
            if (ok) showFeedback('Informasi Wi-Fi penghuni berhasil diperbarui.');
        });

        document.getElementById('announcementForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await apiJson('/api/admin/announcements', 'POST', {
                category: document.getElementById('annCategory').value,
                title: document.getElementById('annTitle').value,
                content: document.getElementById('annContent').value,
            });
            if (ok) {
                document.getElementById('announcementForm').reset();
                showFeedback('Pengumuman baru berhasil diterbitkan.');
                loadOverview();
            }
        });

        document.addEventListener('DOMContentLoaded', loadOverview);
    </script>
</body>
</html>
