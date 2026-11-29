
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Omah Amah | Hunian Nyaman untuk Anda</title>

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://images.unsplash.com" crossorigin>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #1b3d63;
            --primary-dark: #2e6295;
            --accent: #3974ad;
            --primary-light: #eaf2fb;
            --dark: #1e293b;
            --muted: #64748b;
            --cream: #f8fafc;
        }

        * {
            box-sizing: border-box;
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            font-family: 'DM Sans', sans-serif;
            color: var(--dark);
            background: #fff;
        }

        h1, h2, h3, h4, h5, .navbar-brand {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        a {
            text-decoration: none;
        }

        /* NAVBAR */
        .navbar {
            padding: 17px 0;
            background: rgba(255,255,255,.96);
            box-shadow: 0 2px 20px rgba(0,0,0,.04);
        }

        .navbar-brand {
            color: var(--primary) !important;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            margin-right: 8px;
            border-radius: 12px;
            color: white;
            background: var(--primary);
        }

        .navbar-nav .nav-link {
            margin: 0 9px;
            color: #536174;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .navbar-nav .nav-link:hover {
            color: var(--primary);
        }

        .btn-main {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 23px;
            border: 0;
            border-radius: 10px;
            color: #fff;
            background: var(--primary);
            font-size: 13px;
            font-weight: 700;
            transition: .25s;
        }

        .btn-main:hover {
            color: #fff;
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-outline-main {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 22px;
            border: 1px solid var(--primary);
            border-radius: 10px;
            color: var(--primary);
            background: transparent;
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
        }

        .btn-outline-main:hover {
            color: white;
            background: var(--primary);
        }

        /* HERO */
        .hero {
            position: relative;
            overflow: hidden;
            padding: 105px 0 95px;
            background: var(--cream);
        }

        .hero::before {
            position: absolute;
            top: -150px;
            right: -100px;
            width: 450px;
            height: 450px;
            border-radius: 50%;
            background: #eaf2fb;
            content: "";
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 13px;
            border-radius: 30px;
            color: var(--accent);
            background: var(--primary-light);
            font-size: 12px;
            font-weight: 700;
        }

        .hero h1 {
            max-width: 590px;
            margin: 22px 0 18px;
            color: #1e293b;
            font-size: clamp(36px, 5vw, 58px);
            font-weight: 800;
            line-height: 1.18;
            letter-spacing: -2px;
        }

        .hero h1 span {
            color: var(--accent);
        }

        .hero-description {
            max-width: 510px;
            margin-bottom: 28px;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.9;
        }

        .hero-image-wrap {
            position: relative;
            z-index: 2;
            padding: 15px;
        }

        .hero-image {
            width: 100%;
            height: 410px;
            object-fit: cover;
            border-radius: 25px;
            box-shadow: 0 25px 60px rgba(27,61,99,.15);
        }

        .hero-floating {
            position: absolute;
            right: -5px;
            bottom: 35px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            border-radius: 15px;
            background: white;
            box-shadow: 0 12px 35px rgba(0,0,0,.1);
        }

        .floating-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            border-radius: 12px;
            color: var(--accent);
            background: var(--primary-light);
            font-size: 20px;
        }

        .hero-floating strong {
            display: block;
            font-size: 15px;
        }

        .hero-floating small {
            color: var(--muted);
            font-size: 11px;
        }

        /* GENERAL SECTION */
        .section {
            padding: 85px 0;
        }

        .section-label {
            margin-bottom: 12px;
            color: var(--accent);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .section-title {
            margin-bottom: 15px;
            color: #1e293b;
            font-size: clamp(27px, 3vw, 37px);
            font-weight: 800;
            letter-spacing: -1.2px;
        }

        .section-description {
            max-width: 590px;
            margin: 0 auto;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.9;
        }

        /* ABOUT */
        .about-image {
            width: 100%;
            height: 390px;
            object-fit: cover;
            border-radius: 20px;
        }

        .about-content {
            padding-left: 35px;
        }

        .about-content p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.9;
        }

        .about-point {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 18px;
            font-size: 13px;
            font-weight: 700;
        }

        .about-point i {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 9px;
            color: var(--accent);
            background: var(--primary-light);
        }

        /* STATISTIC */
        .stat-section {
            padding: 35px 0;
            background: var(--primary);
        }

        .stat-item {
            padding: 10px;
            text-align: center;
            color: white;
        }

        .stat-item h3 {
            margin-bottom: 5px;
            font-size: 30px;
            font-weight: 800;
        }

        .stat-item p {
            margin: 0;
            color: rgba(255,255,255,.78);
            font-size: 12px;
        }

        /* FEATURES */
        .feature-card {
            height: 100%;
            padding: 28px 24px;
            border: 1px solid #e8edf3;
            border-radius: 17px;
            background: #fff;
            transition: .25s;
        }

        .feature-card:hover {
            border-color: #d8e6f7;
            box-shadow: 0 15px 35px rgba(27,61,99,.08);
            transform: translateY(-5px);
        }

        .feature-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            margin-bottom: 20px;
            border-radius: 14px;
            color: var(--accent);
            background: var(--primary-light);
            font-size: 23px;
        }

        .feature-card h5 {
            margin-bottom: 10px;
            font-size: 16px;
            font-weight: 800;
        }

        .feature-card p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        /* ROOMS */
        .rooms-section {
            background: var(--cream);
        }

        .room-card {
            overflow: hidden;
            height: 100%;
            border: 1px solid #e8edf3;
            border-radius: 17px;
            background: white;
            transition: .25s;
        }

        .room-card:hover {
            box-shadow: 0 15px 35px rgba(27,61,99,.08);
            transform: translateY(-5px);
        }

        .room-image {
            width: 100%;
            height: 210px;
            object-fit: cover;
        }

        .room-body {
            padding: 22px;
        }

        .room-tag {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            color: var(--accent);
            background: var(--primary-light);
            font-size: 10px;
            font-weight: 800;
        }

        .room-body h5 {
            margin: 13px 0 8px;
            font-size: 17px;
            font-weight: 800;
        }

        .room-body p {
            min-height: 43px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .room-price {
            padding-top: 14px;
            border-top: 1px solid #e8edf3;
            color: var(--accent);
            font-size: 18px;
            font-weight: 800;
        }

        .room-price small {
            color: var(--muted);
            font-size: 11px;
            font-weight: 500;
        }

        /* LAUNDRY */
        .laundry-box {
            overflow: hidden;
            border-radius: 22px;
            color: white;
            background: var(--primary);
        }

        .laundry-content {
            padding: 45px;
        }

        .laundry-content h2 {
            margin-bottom: 15px;
            font-size: 30px;
            font-weight: 800;
        }

        .laundry-content p {
            color: rgba(255,255,255,.8);
            font-size: 14px;
            line-height: 1.9;
        }

        .laundry-price {
            margin: 20px 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 35px;
            font-weight: 800;
        }

        .laundry-price span {
            font-size: 13px;
            font-weight: 500;
        }

        .laundry-image {
            width: 100%;
            height: 100%;
            min-height: 330px;
            object-fit: cover;
        }

        /* LOCATION */
        .location-card {
            padding: 30px;
            border: 1px solid #e8edf3;
            border-radius: 17px;
            background: white;
        }

        .location-row {
            display: flex;
            gap: 15px;
            margin-bottom: 23px;
        }

        .location-row:last-child {
            margin-bottom: 0;
        }

        .location-row i {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            color: var(--accent);
            background: var(--primary-light);
            font-size: 18px;
        }

        .location-row strong {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .location-row p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .map-frame {
            overflow: hidden;
            width: 100%;
            height: 350px;
            border: 0;
            border-radius: 17px;
        }

        /* CTA */
        .cta-section {
            padding: 65px 0;
            background: var(--cream);
        }

        .cta-box {
            padding: 50px 25px;
            border: 1px solid #d8e6f7;
            border-radius: 22px;
            background: linear-gradient(120deg, #eaf2fb 0%, #dceafb 100%);
            text-align: center;
        }

        .cta-box h2 {
            margin-bottom: 13px;
            color: #1e293b;
            font-size: 30px;
            font-weight: 800;
        }

        .cta-box p {
            margin-bottom: 24px;
            color: var(--muted);
            font-size: 14px;
        }

        /* FOOTER */
        footer {
            padding: 55px 0 22px;
            color: rgba(255,255,255,.8);
            background: #172f4d;
        }

        footer .footer-brand {
            margin-bottom: 13px;
            color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 22px;
            font-weight: 800;
        }

        footer p, footer a {
            color: rgba(255,255,255,.68);
            font-size: 12px;
            line-height: 1.9;
        }

        footer h6 {
            margin-bottom: 17px;
            color: white;
            font-size: 13px;
            font-weight: 800;
        }

        footer a:hover {
            color: white;
        }

        .footer-bottom {
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,.12);
            text-align: center;
        }

        /* RESPONSIVE */
        @media (max-width: 991px) {
            .navbar-nav {
                padding: 15px 0;
            }

            .hero {
                padding: 70px 0;
            }

            .hero-image {
                height: 350px;
            }

            .about-content {
                padding: 30px 0 0;
            }
        }

        @media (max-width: 576px) {
            .hero {
                padding: 55px 0;
            }

            .hero h1 {
                font-size: 38px;
            }

            .hero-image {
                height: 270px;
            }

            .hero-floating {
                right: 0;
                bottom: 20px;
                padding: 12px;
            }

            .section {
                padding: 65px 0;
            }

            .laundry-content {
                padding: 30px 24px;
            }

            .stat-item h3 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#beranda">
            <span class="brand-icon"><i class="bi bi-house-heart-fill"></i></span>
            Omah Amah
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="#beranda">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="#tentang">Tentang Kami</a></li>
                <li class="nav-item"><a class="nav-link" href="#fasilitas">Fasilitas</a></li>
                <li class="nav-item"><a class="nav-link" href="#kamar">Pilihan Kamar</a></li>
                <li class="nav-item"><a class="nav-link" href="#lokasi">Lokasi</a></li>
                <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                    <a href="{{ route('login') }}" class="btn-main">
                        Masuk Akun <i class="bi bi-arrow-right"></i>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero" id="beranda">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-content">
                    <div class="hero-label">
                        <i class="bi bi-house-heart-fill"></i>
                        Selamat Datang di Omah Amah
                    </div>

                    <h1>
                        Temukan Hunian
                        <span>Nyaman</span>
                        untuk Cerita Baru Anda
                    </h1>

                    <p class="hero-description">
                        Omah Amah hadir sebagai pilihan hunian kos dengan
                        informasi kamar, fasilitas, dan layanan yang mudah
                        diakses untuk membantu kebutuhan tempat tinggal Anda.
                    </p>

                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('visitor.dashboard') }}" class="btn-main">
                            Lihat Pilihan Kamar
                            <i class="bi bi-arrow-right"></i>
                        </a>

                        <a href="{{ route('login') }}" class="btn-outline-main">
                            Masuk Akun
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hero-image-wrap">
                    <img
                        src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1200&q=85"
                        class="hero-image"
                        alt="Interior hunian nyaman"
                        decoding="async"
                        fetchpriority="high"
                    >

                    <div class="hero-floating">
                        <div class="floating-icon">
                            <i class="bi bi-house-check-fill"></i>
                        </div>
                        <div>
                            <strong>{{ $totalRooms ?? 21 }} Kamar</strong>
                            <small>Informasi kamar {{ $kostProfile->name ?? 'Omah Amah' }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- STATISTIK -->
<section class="stat-section">
    <div class="container">
        <div class="row g-3">
            <div class="col-4">
                <div class="stat-item">
                    <h3>{{ $totalRooms ?? 21 }}</h3>
                    <p>Total Kamar</p>
                </div>
            </div>

            <div class="col-4">
                <div class="stat-item">
                    <h3>{{ $totalRoomTypes ?? 3 }}</h3>
                    <p>Pilihan Tipe Kamar</p>
                </div>
            </div>

            <div class="col-4">
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>Akses Informasi Website</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TENTANG -->
<section class="section" id="tentang">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <img
                    src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1000&q=85"
                    class="about-image"
                    alt="Interior ruangan"
                    loading="lazy"
                    decoding="async"
                >
            </div>

            <div class="col-lg-6">
                <div class="about-content">
                    <div class="section-label">Tentang Kami</div>

                    <h2 class="section-title">
                        Lebih Mudah Mengenal Omah Amah
                    </h2>

                    <p>
                        Omah Amah merupakan hunian kos yang menyediakan
                        informasi kamar, fasilitas, dan layanan untuk
                        membantu calon penghuni maupun penghuni mendapatkan
                        informasi secara lebih praktis.
                    </p>

                    <p>
                        Melalui website Omah Amah, informasi mengenai pilihan
                        kamar, fasilitas, aturan kos, hingga layanan laundry
                        dapat diakses dalam satu tempat.
                    </p>

                    <div class="about-point">
                        <i class="bi bi-check-lg"></i>
                        Informasi kamar lebih mudah diakses
                    </div>

                    <div class="about-point">
                        <i class="bi bi-check-lg"></i>
                        Informasi fasilitas dan layanan tersedia
                    </div>

                    <div class="about-point">
                        <i class="bi bi-check-lg"></i>
                        Tersedia chatbot untuk membantu menjawab pertanyaan
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FASILITAS -->
<section class="section" id="fasilitas" style="background: var(--cream);">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">Fasilitas dan Layanan</div>
            <h2 class="section-title">Apa yang Tersedia di Omah Amah?</h2>
            <p class="section-description">
                Berbagai informasi dan layanan yang dapat membantu penghuni
                dalam memenuhi kebutuhan selama tinggal di Omah Amah.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-door-open"></i>
                    </div>
                    <h5>Pilihan Kamar</h5>
                    <p>
                        Informasi tipe kamar, harga sewa, ukuran, dan
                        ketersediaan kamar.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-stars"></i>
                    </div>
                    <h5>Fasilitas Kos</h5>
                    <p>
                        Informasi fasilitas kamar dan fasilitas bersama
                        yang tersedia di lingkungan kos.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-basket2"></i>
                    </div>
                    <h5>Layanan Laundry</h5>
                    <p>
                        Informasi layanan laundry kiloan beserta harga
                        dan estimasi pengerjaan.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-chat-dots"></i>
                    </div>
                    <h5>Chatbot Informasi</h5>
                    <p>
                        Membantu pengguna memperoleh informasi kos
                        melalui fitur chatbot.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PILIHAN KAMAR -->
<section class="section rooms-section" id="kamar">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">Pilihan Kamar</div>
            <h2 class="section-title">Temukan Kamar yang Sesuai</h2>
            <p class="section-description">
                Tersedia beberapa pilihan kamar dengan fasilitas dan
                kisaran harga yang dapat disesuaikan dengan kebutuhan.
            </p>
        </div>

        <div class="row g-4">
            <!-- KAMAR MELATI -->
            <div class="col-md-6 col-lg-4">
                <div class="room-card">
                    <img
                        src="https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=900&q=85"
                        class="room-image"
                        alt="Kamar Melati"
                        loading="lazy"
                        decoding="async"
                    >

                    <div class="room-body">
                        <span class="room-tag">STANDARD</span>
                        <h5>Kamar Melati</h5>
                        <p>
                            Pilihan kamar non-AC dengan fasilitas kamar
                            mandi bersama.
                        </p>

                        <div class="room-price">
                            Rp900.000 – Rp1.200.000
                            <small>/ bulan</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KAMAR ANGGREK -->
            <div class="col-md-6 col-lg-4">
                <div class="room-card">
                    <img
                        src="https://images.unsplash.com/photo-1615874694520-474822394e73?auto=format&fit=crop&w=900&q=85"
                        class="room-image"
                        alt="Kamar Anggrek"
                        loading="lazy"
                        decoding="async"
                    >

                    <div class="room-body">
                        <span class="room-tag">DELUXE</span>
                        <h5>Kamar Anggrek</h5>
                        <p>
                            Pilihan kamar non-AC dengan kamar mandi
                            dalam untuk privasi lebih.
                        </p>

                        <div class="room-price">
                            Rp1.300.000 – Rp1.600.000
                            <small>/ bulan</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KAMAR MAWAR -->
            <div class="col-md-6 col-lg-4">
                <div class="room-card">
                    <img
                        src="https://images.unsplash.com/photo-1616486029423-aaa4789e8c9a?auto=format&fit=crop&w=900&q=85"
                        class="room-image"
                        alt="Kamar Mawar"
                        loading="lazy"
                        decoding="async"
                    >

                    <div class="room-body">
                        <span class="room-tag">PREMIUM</span>
                        <h5>Kamar Mawar</h5>
                        <p>
                            Pilihan kamar ber-AC dengan kamar mandi
                            dalam untuk kenyamanan tambahan.
                        </p>

                        <div class="room-price">
                            Rp1.600.000 – Rp2.000.000
                            <small>/ bulan</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('visitor.dashboard') }}" class="btn-main">
                Lihat Informasi &amp; Harga Kamar
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- LAUNDRY -->
<section class="section">
    <div class="container">
        <div class="laundry-box">
            <div class="row g-0 align-items-center">
                <div class="col-lg-6">
                    <div class="laundry-content">
                        <div class="section-label" style="color:#d8e8f8;">
                            Layanan Penghuni
                        </div>

                        <h2>Layanan Laundry Kiloan</h2>

                        <p>
                            Omah Amah menyediakan informasi layanan laundry
                            kiloan untuk membantu kebutuhan perawatan pakaian
                            penghuni.
                        </p>

                        <div class="laundry-price">
                            Rp{{ number_format($laundry->price_per_kg ?? 7000, 0, ',', '.') }} <span>/ kg</span>
                        </div>

                        <p>
                            Minimal {{ rtrim(rtrim(number_format((float) ($laundry->minimum_weight ?? 3), 1, '.', ''), '0'), '.') }} kg · Estimasi pengerjaan {{ $laundry->estimated_days ?? 3 }} hari
                        </p>

                        <a href="{{ route('visitor.dashboard') }}" class="btn btn-light rounded-3 px-4 py-3 fw-bold" style="font-size:13px; color:#1b3d63;">
                            Lihat Informasi Layanan
                            <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <img
                        src="https://images.unsplash.com/photo-1604335399105-a0c585fd81a1?auto=format&fit=crop&w=1000&q=85"
                        class="laundry-image"
                        alt="Layanan laundry"
                        loading="lazy"
                        decoding="async"
                    >
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LOKASI -->
<section class="section" id="lokasi" style="background: var(--cream);">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">Lokasi Kami</div>
            <h2 class="section-title">Temukan Lokasi Omah Amah</h2>
            <p class="section-description">
                Kunjungi lokasi Omah Amah untuk mengetahui lingkungan
                hunian secara langsung.
            </p>
        </div>

        <div class="row g-4 align-items-stretch">
            <div class="col-lg-5">
                <div class="location-card h-100">
                    <div class="location-row">
                        <i class="bi bi-geo-alt-fill"></i>
                        <div>
                            <strong>Alamat</strong>
                            <p>
                                {{ $kostProfile->address ?? 'Jl. Ketintang No. 145, Surabaya, Jawa Timur.' }}
                            </p>
                        </div>
                    </div>

                    <div class="location-row">
                        <i class="bi bi-telephone-fill"></i>
                        <div>
                            <strong>Nomor Kontak</strong>
                            <p>{{ $kostProfile->contact_phone ?? '081944873028' }}</p>
                        </div>
                    </div>

                    <div class="location-row">
                        <i class="bi bi-clock-fill"></i>
                        <div>
                            <strong>Jam Kunjungan</strong>
                            <p>{{ $kostProfile->visit_hours ?? '08.00 – 21.00 WIB' }}</p>
                        </div>
                    </div>

                    <a
                        href="{{ $kostProfile->maps_link ?? 'https://www.google.com/maps/search/?api=1&query=Jl.+Ketintang+No.145+Surabaya' }}"
                        target="_blank"
                        rel="noopener"
                        class="btn-main mt-4"
                    >
                        Buka Google Maps
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-7">
                <iframe
                    class="map-frame"
                    src="https://maps.google.com/maps?q=Jl.%20Ketintang%20No.145%20Surabaya&t=&z=15&ie=UTF8&iwloc=&output=embed"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Lokasi Omah Amah">
                </iframe>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta-section">
    <div class="container">
        <div class="cta-box">
            <div class="section-label">Omah Amah</div>

            <h2>Ingin Mengetahui Informasi Lebih Lanjut?</h2>

            <p>
                Masuk ke dashboard pengunjung {{ $kostProfile->name ?? 'Omah Amah' }} untuk melihat informasi kamar,
                harga, fasilitas, layanan, dan fitur lainnya tanpa perlu login.
            </p>

            <a href="{{ route('visitor.dashboard') }}" class="btn-main">
                Buka Dashboard Pengunjung
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer>
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="footer-brand">
                    <i class="bi bi-house-heart-fill me-2"></i>
                    Omah Amah
                </div>

                <p>
                    Website informasi kos yang membantu calon penghuni
                    dan penghuni mendapatkan informasi kamar, fasilitas,
                    serta layanan Omah Amah dengan lebih mudah.
                </p>
            </div>

            <div class="col-6 col-lg-3">
                <h6>Navigasi</h6>
                <p><a href="#beranda">Beranda</a></p>
                <p><a href="#tentang">Tentang Kami</a></p>
                <p><a href="#fasilitas">Fasilitas</a></p>
                <p><a href="#kamar">Pilihan Kamar</a></p>
            </div>

            <div class="col-6 col-lg-4">
                <h6>Hubungi Kami</h6>
                <p><i class="bi bi-geo-alt me-2"></i>{{ $kostProfile->address ?? 'Jl. Ketintang No. 145, Surabaya' }}</p>
                <p><i class="bi bi-telephone me-2"></i>{{ $kostProfile->contact_phone ?? '081944873028' }}</p>
                <p><i class="bi bi-clock me-2"></i>{{ $kostProfile->visit_hours ?? '08.00 – 21.00 WIB' }}</p>
            </div>
        </div>

        <div class="footer-bottom">
            <p class="mb-0">
                © {{ date('Y') }} Omah Amah. All Rights Reserved.
            </p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Menutup menu navigasi setelah salah satu link diklik di perangkat mobile
    document.querySelectorAll('.navbar-nav .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            const navbar = document.getElementById('mainNavbar');
            const collapse = bootstrap.Collapse.getInstance(navbar);

            if (collapse) {
                collapse.hide();
            }
        });
    });
</script>

</body>
</html>
