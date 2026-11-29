<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Tagihan &amp; Laundry | Omah Amah</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/user/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/room.css') }}">
    <style>
        .custom-modal-overlay {
            position: fixed; inset: 0; background: rgba(10, 25, 49, 0.55);
            display: none; align-items: center; justify-content: center;
            padding: 20px; z-index: 10000; backdrop-filter: blur(4px);
        }
        .custom-modal-overlay.show { display: flex; }
        .custom-modal {
            background: #fff; width: 100%; max-width: 540px; border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
            display: flex; flex-direction: column; max-height: 90vh;
        }
        .custom-modal-header {
            padding: 20px 24px; border-bottom: 1px solid #edf0f5;
            display: flex; justify-content: space-between; align-items: center;
        }
        .custom-modal-header h3 { margin: 0; font-size: 17px; font-weight: 700; color: #1d2939; }
        .custom-modal-close { background: none; border: none; font-size: 18px; color: #667085; cursor: pointer; }
        .custom-modal-body { padding: 24px; overflow-y: auto; }
        .custom-modal-footer {
            padding: 16px 24px; border-top: 1px solid #edf0f5;
            display: flex; justify-content: flex-end; gap: 10px;
        }
    </style>
</head>
<body>

    @include('user_partials.sidebar')

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka atau ciutkan sidebar" aria-controls="sidebar" aria-expanded="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <div>
                    <h1>Tagihan &amp; Laundry</h1>
                    <p>Kelola pembayaran sewa kamar dan pantau layanan laundry penghuni.</p>
                </div>
            </div>

            <a href="{{ route('user.profile') }}" class="profile" style="text-decoration:none; color:inherit;">
                @if(auth()->user()?->profile_photo_url)
                    <img src="{{ auth()->user()->profile_photo_url }}" class="avatar" alt="Foto Profil" style="width:45px;height:45px;border-radius:50%;object-fit:cover;">
                @else
                    <div class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}</div>
                @endif
                <div class="profile-details">
                    <div class="profile-name">{{ auth()->user()->name ?? 'Penghuni' }}</div>
                    <div class="profile-role">Penghuni Omah Amah</div>
                </div>
            </a>
        </header>

        <div id="billingFeedback" class="resident-feedback" role="status"></div>

        <!-- TAGIHAN SEWA BULANAN -->
        <section class="resident-panel-card mb-4" style="height: auto;">
            <div class="resident-panel-header">
                <h2 class="section-title">Tagihan Sewa Kost</h2>
                <p>Riwayat tagihan bulanan dan status konfirmasi pembayaran.</p>
            </div>

            <div class="room-table-wrapper">
                <table class="room-table resident-table-compact">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Nominal</th>
                            <th>Jatuh Tempo</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Bukti / Catatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="residentPaymentsBody">
                        <tr><td colspan="7" class="text-center py-4">Memuat data tagihan...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- LAYANAN LAUNDRY PENGHUNI -->
        <div class="row g-4 align-items-stretch mb-4">
            <div class="col-lg-5">
                <section class="resident-panel-card">
                    <div class="resident-panel-header">
                        <h2 class="section-title">Ajukan Laundry Kiloan</h2>
                        <p id="laundryRateText">Tarif layanan laundry penghuni Omah Amah.</p>
                    </div>

                    <form id="laundryOrderForm" class="resident-panel-form">
                        <div class="room-form-group mb-3">
                            <label for="orderWeightKg">Perkiraan Berat (Kg)</label>
                            <input type="number" step="0.5" min="1" max="50" id="orderWeightKg" class="room-form-control" value="3" required>
                        </div>

                        <div class="room-form-group mb-3">
                            <label for="orderNotes">Catatan Cucian (Opsional)</label>
                            <textarea id="orderNotes" class="room-form-control" rows="3" placeholder="Contoh: pisahkan pakaian putih, ambil di depan kamar B01"></textarea>
                        </div>

                        <div class="resident-form-footer">
                            <div class="resident-estimate-pill" id="laundryEstimateSummary">
                                <i class="bi bi-calculator"></i>
                                <span>Estimasi: -</span>
                            </div>
                            <button type="submit" class="room-btn-save" id="btnSubmitLaundry">
                                <i class="bi bi-basket2-fill"></i> Kirim Permintaan Laundry
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="resident-panel-card">
                    <div class="resident-panel-header">
                        <h2 class="section-title">Tracking Laundry Saya</h2>
                        <p>Pantau progres cucian yang sedang berlangsung.</p>
                    </div>

                    <div class="room-table-wrapper">
                        <table class="room-table resident-table-compact" style="min-width: 500px;">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Berat</th>
                                    <th>Estimasi Biaya</th>
                                    <th>Estimasi Selesai</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="residentLaundryBody">
                                <tr><td colspan="5" class="text-center py-4">Memuat riwayat laundry...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <footer class="user-footer user-footer-compact">
            <div class="user-footer-bottom">
                <p>&copy; {{ date('Y') }} Omah Amah. Seluruh hak cipta dilindungi.</p>
                <span>Dibuat dengan <i class="bi bi-heart-fill"></i> untuk kenyamananmu</span>
            </div>
        </footer>
    </main>

    <!-- MODAL KONFIRMASI PEMBAYARAN -->
    <div class="custom-modal-overlay" id="paymentProofModal">
        <div class="custom-modal">
            <div class="custom-modal-header">
                <h3>Konfirmasi Pembayaran</h3>
                <button type="button" class="custom-modal-close" onclick="closeProofModal()"><i class="bi bi-x-lg"></i></button>
            </div>
            <form id="paymentProofForm">
                <input type="hidden" id="proofPaymentId">
                <div class="custom-modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:13px;font-weight:600;">Metode Pembayaran</label>
                        <select id="proofMethod" class="room-form-control" required>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Tunai ke Pengelola">Tunai ke Pengelola</option>
                        </select>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" style="font-size:13px;font-weight:600;">Upload Bukti Transfer (JPG/PNG, maks 5 MB)</label>
                        <input type="file" id="proofFile" class="room-form-control" accept="image/jpeg,image/png,image/jpg">
                    </div>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="room-btn-reset" onclick="closeProofModal()">Batal</button>
                    <button type="submit" class="room-btn-save" id="btnSendProof">Kirim Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/user/dashboard.js') }}" defer></script>
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let laundryPricePerKg = 7000;

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
        }

        function formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }

        function showFeedback(message, isError = false) {
            const box = document.getElementById('billingFeedback');
            box.textContent = message;
            box.className = `resident-feedback show ${isError ? 'is-error' : 'is-success'}`;
            setTimeout(() => box.classList.remove('show'), 4500);
        }

        function paymentBadge(status) {
            if (status === 'lunas') return '<span class="room-status status-available"><span></span>Lunas</span>';
            if (status === 'menunggu_verifikasi') return '<span class="room-status status-occupied"><span></span>Menunggu Verifikasi</span>';
            if (status === 'ditolak') return '<span class="room-status status-repair"><span></span>Ditolak</span>';
            return '<span class="room-status status-repair"><span></span>Belum Lunas</span>';
        }

        function laundryBadge(status) {
            const labels = {
                menunggu_diambil: ['status-repair', 'Menunggu Diambil'],
                dicuci: ['status-occupied', 'Dicuci'],
                siap_diambil: ['status-available', 'Siap Diambil'],
                selesai: ['status-available', 'Selesai'],
            };
            const item = labels[status] || ['status-repair', esc(status)];
            return `<span class="room-status ${item[0]}"><span></span>${item[1]}</span>`;
        }

        function updateLaundryEstimate() {
            const w = Number(document.getElementById('orderWeightKg').value || 0);
            const target = document.querySelector('#laundryEstimateSummary span');
            if (target) {
                target.textContent = w > 0 ? `Estimasi biaya: ${formatRupiah(w * laundryPricePerKg)}` : 'Estimasi biaya: -';
            }
        }

        function loadPayments() {
            fetch('/api/resident/payments', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    const tbody = document.getElementById('residentPaymentsBody');
                    const rows = res.data || [];
                    if (rows.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Belum ada tagihan yang diterbitkan.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = rows.map(p => {
                        const proofLink = p.proof_url
                            ? `<a href="${esc(p.proof_url)}" target="_blank" rel="noopener">Lihat Bukti</a>`
                            : (p.admin_note ? esc(p.admin_note) : '-');
                        const canPay = p.status === 'belum_lunas' || p.status === 'ditolak';
                        const actionBtn = canPay
                            ? `<button type="button" class="room-btn-save" style="min-height:36px;padding:7px 14px;font-size:12px;white-space:nowrap;" onclick="openProofModal(${p.id})">Konfirmasi Bayar</button>`
                            : '<span style="font-size:12px;color:#64748b;">Tercatat</span>';
                        return `
                            <tr>
                                <td><strong>${esc(p.billing_month)}</strong></td>
                                <td class="room-price">${formatRupiah(p.amount)}</td>
                                <td>${esc(p.due_date)}</td>
                                <td>${esc(p.payment_method || '-')}</td>
                                <td>${paymentBadge(p.status)}</td>
                                <td>${proofLink}${p.admin_note && p.proof_url ? '<br><small style="color:#64748b;">' + esc(p.admin_note) + '</small>' : ''}</td>
                                <td>${actionBtn}</td>
                            </tr>`;
                    }).join('');
                });
        }

        function loadLaundry() {
            fetch('/api/resident/laundry-orders', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    const svc = res.data?.service;
                    if (svc) {
                        laundryPricePerKg = Number(svc.price_per_kg || 7000);
                        document.getElementById('laundryRateText').textContent =
                            `${svc.service_name || 'Laundry Kiloan'} · ${formatRupiah(laundryPricePerKg)}/kg · Estimasi ${svc.estimated_days || 2} hari (Min. ${svc.minimum_weight || 1} kg)`;
                        updateLaundryEstimate();
                    }
                    const tbody = document.getElementById('residentLaundryBody');
                    const orders = res.data?.orders || [];
                    if (orders.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Belum ada riwayat pesanan laundry.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = orders.map(o => `
                        <tr>
                            <td>${esc((o.created_at || '').slice(0, 10))}</td>
                            <td>${esc(o.weight_kg)} kg</td>
                            <td class="room-price">${formatRupiah(o.total_price)}</td>
                            <td>${esc(o.estimated_done_at || '-')}</td>
                            <td>${laundryBadge(o.status)}</td>
                        </tr>`).join('');
                });
        }

        function openProofModal(id) {
            document.getElementById('proofPaymentId').value = id;
            document.getElementById('proofFile').value = '';
            document.getElementById('paymentProofModal').classList.add('show');
        }

        function closeProofModal() {
            document.getElementById('paymentProofModal').classList.remove('show');
        }

        document.getElementById('paymentProofForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const id = document.getElementById('proofPaymentId').value;
            const formData = new FormData();
            formData.append('payment_method', document.getElementById('proofMethod').value);
            const file = document.getElementById('proofFile').files[0];
            if (file) formData.append('proof_file', file);

            const res = await fetch(`/api/resident/payments/${id}/proof`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeProofModal();
                showFeedback('Konfirmasi pembayaran berhasil dikirim. Menunggu verifikasi admin.');
                loadPayments();
            } else {
                showFeedback(data.message || 'Gagal mengirim konfirmasi.', true);
            }
        });

        document.getElementById('orderWeightKg').addEventListener('input', updateLaundryEstimate);

        document.getElementById('laundryOrderForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const res = await fetch('/api/resident/laundry-orders', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    weight_kg: document.getElementById('orderWeightKg').value,
                    notes: document.getElementById('orderNotes').value
                })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                document.getElementById('orderNotes').value = '';
                showFeedback('Permintaan laundry berhasil dikirim.');
                loadLaundry();
            } else {
                showFeedback(data.message || 'Gagal mengirim permintaan laundry.', true);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            loadPayments();
            loadLaundry();
        });
    </script>
</body>
</html>
