<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Keluhan Fasilitas | Omah Amah</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/user/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/room.css') }}">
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
                    <h1>Keluhan Fasilitas</h1>
                    <p>Laporkan kendala kamar atau fasilitas bersama agar segera ditangani pengelola.</p>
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

        <div id="complaintFeedback" class="resident-feedback" role="status"></div>

        <div class="row g-4 align-items-stretch mb-4">
            <div class="col-lg-5">
                <section class="resident-panel-card">
                    <div class="resident-panel-header">
                        <h2 class="section-title">Buat Laporan Baru</h2>
                        <p>Sertakan detail kendala dan foto bila perlu.</p>
                    </div>

                    <form id="complaintForm" class="resident-panel-form">
                        <div class="room-form-group mb-3">
                            <label for="compCategory">Kategori Kendala</label>
                            <select id="compCategory" class="room-form-control" required>
                                <option value="fasilitas">Fasilitas Kamar (AC, Kasur, Pintu)</option>
                                <option value="listrik_air">Listrik &amp; Air / Kamar Mandi</option>
                                <option value="kebersihan">Kebersihan Area</option>
                                <option value="keamanan">Keamanan</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div class="room-form-group mb-3">
                            <label for="compTitle">Judul Singkat</label>
                            <input type="text" id="compTitle" class="room-form-control" placeholder="Contoh: Lampu kamar mandi berkedip" required>
                        </div>

                        <div class="room-form-group mb-3">
                            <label for="compDescription">Deskripsi Kendala</label>
                            <textarea id="compDescription" class="room-form-control" rows="4" placeholder="Jelaskan lokasi dan detail masalah..." required></textarea>
                        </div>

                        <div class="room-form-group mb-3">
                            <label for="compPhoto">Foto Pendukung (Opsional, JPG/PNG)</label>
                            <input type="file" id="compPhoto" class="room-form-control" accept="image/jpeg,image/png,image/jpg">
                        </div>

                        <div class="resident-form-footer justify-content-end">
                            <button type="submit" class="room-btn-save" id="btnSendComplaint">
                                <i class="bi bi-send"></i> Kirim Laporan
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="resident-panel-card">
                    <div class="resident-panel-header">
                        <h2 class="section-title">Riwayat Keluhan Saya</h2>
                        <p>Pantau tindak lanjut dari pengelola Omah Amah.</p>
                    </div>

                    <div class="room-table-wrapper">
                        <table class="room-table resident-table-compact" style="min-width: 540px;">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Keluhan</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Tanggapan Admin</th>
                                </tr>
                            </thead>
                            <tbody id="residentComplaintsBody">
                                <tr><td colspan="5" class="text-center py-4">Memuat riwayat keluhan...</td></tr>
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

    <script src="{{ asset('js/user/dashboard.js') }}" defer></script>
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
        }

        function showFeedback(message, isError = false) {
            const box = document.getElementById('complaintFeedback');
            box.textContent = message;
            box.className = `resident-feedback show ${isError ? 'is-error' : 'is-success'}`;
            setTimeout(() => box.classList.remove('show'), 4500);
        }

        function complaintBadge(status) {
            if (status === 'selesai') return '<span class="room-status status-available"><span></span>Selesai</span>';
            if (status === 'diproses') return '<span class="room-status status-occupied"><span></span>Diproses</span>';
            return '<span class="room-status status-repair"><span></span>Baru</span>';
        }

        function categoryLabel(cat) {
            const map = {
                fasilitas: 'Fasilitas Kamar',
                listrik_air: 'Listrik & Air',
                kebersihan: 'Kebersihan',
                keamanan: 'Keamanan',
                lainnya: 'Lainnya',
            };
            return map[cat] || esc(cat);
        }

        function loadComplaints() {
            fetch('/api/resident/complaints', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    const tbody = document.getElementById('residentComplaintsBody');
                    const rows = res.data || [];
                    if (rows.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Belum ada laporan keluhan.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = rows.map(c => `
                        <tr>
                            <td>${esc((c.created_at || '').slice(0, 10))}</td>
                            <td>
                                <strong>${esc(c.title)}</strong>
                                <div style="font-size:12px;color:#64748b;margin-top:4px;">${esc(c.description)}</div>
                                ${c.photo_url ? `<a href="${esc(c.photo_url)}" target="_blank" rel="noopener" style="font-size:12px;">Lihat Foto</a>` : ''}
                            </td>
                            <td><span class="room-type">${categoryLabel(c.category)}</span></td>
                            <td>${complaintBadge(c.status)}</td>
                            <td>${esc(c.admin_response || 'Menunggu tanggapan pengelola')}</td>
                        </tr>
                    `).join('');
                });
        }

        document.getElementById('complaintForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('category', document.getElementById('compCategory').value);
            formData.append('title', document.getElementById('compTitle').value);
            formData.append('description', document.getElementById('compDescription').value);
            const file = document.getElementById('compPhoto').files[0];
            if (file) formData.append('photo_file', file);

            const res = await fetch('/api/resident/complaints', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });
            const data = await res.json();
            if (res.ok && data.success) {
                document.getElementById('complaintForm').reset();
                showFeedback('Laporan keluhan berhasil dikirim.');
                loadComplaints();
            } else {
                showFeedback(data.message || 'Gagal mengirim keluhan.', true);
            }
        });

        document.addEventListener('DOMContentLoaded', loadComplaints);
    </script>
</body>
</html>
