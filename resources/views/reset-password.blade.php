<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Kata Sandi | Omah Amah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f6fafd;
            font-family: 'DM Sans', sans-serif;
            color: #1e293b;
        }
        .reset-card {
            width: 100%;
            max-width: 440px;
            padding: 36px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .reset-card h3 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 8px;
        }
        .form-label {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .form-control {
            height: 46px;
            border-radius: 10px;
            font-size: 13px;
            border-color: #dce5ef;
        }
        .form-control:focus {
            border-color: #1B3D63;
            box-shadow: 0 0 0 4px rgba(27, 61, 99, 0.10);
        }
        .input-group .btn-toggle-pass {
            border: 1px solid #dce5ef;
            border-left: 0;
            background: #ffffff;
            color: #1B3D63;
            font-size: 12px;
            font-weight: 700;
            border-radius: 0 10px 10px 0;
            padding: 0 14px;
        }
        .input-group .form-control {
            border-right: 0;
        }
        .btn-primary {
            height: 48px;
            border-radius: 10px;
            background-color: #1B3D63;
            border-color: #1B3D63;
            font-size: 14px;
            font-weight: 700;
        }
        .btn-primary:hover {
            background-color: #2e6295;
            border-color: #2e6295;
        }
    </style>
</head>
<body>
    @php
        $prefilledEmail = request()->query('email', '');
    @endphp

    <div class="reset-card">
        <h3>Reset Kata Sandi</h3>
        <p class="text-muted mb-4" style="font-size:13px;">Silakan masukkan kata sandi baru untuk akun Omah Amah Anda.</p>

        <form id="resetForm" novalidate>
            <input type="hidden" id="token" value="{{ $token ?? '' }}">

            <div class="mb-3">
                <label for="email" class="form-label">Email Akun</label>
                <input
                    type="email"
                    id="email"
                    class="form-control"
                    value="{{ $prefilledEmail }}"
                    placeholder="email@omahamah.com"
                    {{ $prefilledEmail !== '' ? 'readonly' : '' }}
                    required
                >
            </div>

            <div class="mb-3">
                <label for="newPassword" class="form-label">Kata Sandi Baru</label>
                <div class="input-group">
                    <input type="password" id="newPassword" class="form-control" placeholder="Minimal 8 karakter" required>
                    <button type="button" class="btn-toggle-pass" onclick="toggleResetPass('newPassword', this)">Lihat</button>
                </div>
            </div>

            <div class="mb-3">
                <label for="confirmPassword" class="form-label">Konfirmasi Kata Sandi</label>
                <div class="input-group">
                    <input type="password" id="confirmPassword" class="form-control" placeholder="Ulangi kata sandi" required>
                    <button type="button" class="btn-toggle-pass" onclick="toggleResetPass('confirmPassword', this)">Lihat</button>
                </div>
            </div>

            <div id="resetMessage" class="small rounded-3 p-3 mb-3" hidden></div>

            <button type="submit" class="btn btn-primary w-100">Simpan Kata Sandi Baru</button>

            <div class="text-center mt-3">
                <a href="{{ route('login') }}" style="font-size:12px;font-weight:600;color:#64748b;text-decoration:none;">
                    <i class="bi bi-arrow-left"></i> Kembali ke Halaman Login
                </a>
            </div>
        </form>
    </div>

    <script>
        function toggleResetPass(id, btn) {
            const input = document.getElementById(id);
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            btn.textContent = isPass ? 'Sembunyi' : 'Lihat';
        }

        document.getElementById('resetForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const msg = document.getElementById('resetMessage');
            const originalBtnText = btn.textContent;

            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('newPassword').value;
            const confirm = document.getElementById('confirmPassword').value;

            msg.hidden = true;

            if (!email) {
                msg.className = 'small rounded-3 p-3 mb-3 bg-danger-subtle text-danger';
                msg.textContent = 'Email akun wajib diisi.';
                msg.hidden = false;
                return;
            }
            if (password !== confirm) {
                msg.className = 'small rounded-3 p-3 mb-3 bg-danger-subtle text-danger';
                msg.textContent = 'Konfirmasi kata sandi tidak cocok.';
                msg.hidden = false;
                return;
            }
            if (password.length < 8) {
                msg.className = 'small rounded-3 p-3 mb-3 bg-danger-subtle text-danger';
                msg.textContent = 'Kata sandi minimal 8 karakter.';
                msg.hidden = false;
                return;
            }

            btn.textContent = 'Menyimpan...';
            btn.disabled = true;

            try {
                const response = await fetch('/api/reset-password', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        token: document.getElementById('token').value,
                        email: email,
                        password: password,
                        password_confirmation: confirm
                    })
                });

                const res = await response.json().catch(() => null);

                if (response.ok && res && res.success) {
                    msg.className = 'small rounded-3 p-3 mb-3 bg-success-subtle text-success';
                    msg.textContent = 'Kata sandi berhasil diperbarui! Mengarahkan ke halaman login...';
                    msg.hidden = false;
                    setTimeout(() => {
                        window.location.href = '{{ route('login') }}';
                    }, 1200);
                } else {
                    const firstErr = res?.errors ? Object.values(res.errors)[0]?.[0] : null;
                    msg.className = 'small rounded-3 p-3 mb-3 bg-danger-subtle text-danger';
                    msg.textContent = firstErr || res?.message || 'Gagal mereset kata sandi.';
                    msg.hidden = false;
                    btn.textContent = originalBtnText;
                    btn.disabled = false;
                }
            } catch (err) {
                console.error(err);
                msg.className = 'small rounded-3 p-3 mb-3 bg-danger-subtle text-danger';
                msg.textContent = 'Terjadi kesalahan sistem.';
                msg.hidden = false;
                btn.textContent = originalBtnText;
                btn.disabled = false;
            }
        });
    </script>
</body>
</html>
