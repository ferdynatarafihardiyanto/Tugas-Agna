@php
    $isVisitor = ($isVisitorMode ?? false) || request()->is('pengunjung*');
    $routeGroup = $isVisitor ? 'visitor' : 'user';
@endphp

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="brand">
        <span class="brand-icon">⌂</span>
        <span class="brand-text">Omah Amah</span>
    </div>

    <div class="menu-label">MENU UTAMA</div>

    <nav class="sidebar-nav">
        <a href="{{ route($routeGroup . '.dashboard') }}"
           class="menu-link sidebar-link {{ request()->routeIs($routeGroup . '.dashboard') ? 'active' : '' }}"
           title="Dashboard">
            <i class="bi bi-grid menu-icon"></i>
            <span class="menu-text">Dashboard</span>
        </a>

        @if(!$isVisitor)
            <a href="{{ route('user.billing') }}"
               class="menu-link sidebar-link {{ request()->routeIs('user.billing') ? 'active' : '' }}"
               title="Tagihan dan Laundry">
                <span class="menu-icon">
                    <i class="bi bi-receipt"></i>
                </span>
                <span class="menu-text">Tagihan &amp; Laundry</span>
            </a>

            <a href="{{ route('user.complaints') }}"
               class="menu-link sidebar-link {{ request()->routeIs('user.complaints') ? 'active' : '' }}"
               title="Keluhan Fasilitas">
                <span class="menu-icon">
                    <i class="bi bi-tools"></i>
                </span>
                <span class="menu-text">Keluhan Fasilitas</span>
            </a>
        @endif

        <a href="{{ route($routeGroup . '.inform') }}"
           class="menu-link sidebar-link {{ request()->routeIs($routeGroup . '.inform') ? 'active' : '' }}"
           title="Informasi Kost">
            <i class="bi bi-info-circle menu-icon"></i>
            <span class="menu-text">Informasi Kost</span>
        </a>

        <a href="{{ route($routeGroup . '.rooms') }}"
           class="menu-link {{ request()->routeIs($routeGroup . '.rooms*') ? 'active' : '' }}"
           title="Kamar dan Fasilitas">
            <span class="menu-icon">
                <i class="bi bi-house-door"></i>
            </span>
            <span class="menu-text">Kamar dan Fasilitas</span>
        </a>

        <a href="{{ route($routeGroup . '.chatbot') }}"
           class="menu-link {{ request()->routeIs($routeGroup . '.chatbot') ? 'active' : '' }}"
           title="Chatbot">
            <span class="menu-icon">
                <i class="bi bi-robot"></i>
            </span>
            <span class="menu-text">Chatbot</span>
        </a>

        @auth
            @if(in_array(auth()->user()->role, ['penghuni', 'user'], true))
                <!-- MENU PROFIL SAYA -->
                <a href="{{ route('user.profile') }}"
                   class="menu-link {{ request()->routeIs('user.profile*') ? 'active' : '' }}"
                   title="Profil Saya">
                    <span class="menu-icon">
                        <i class="bi bi-person"></i>
                    </span>
                    <span class="menu-text">Profil Saya</span>
                </a>
            @endif

            <!-- MENU KELUAR (LOGOUT) -->
            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                @csrf
            </form>
            <a href="#"
               class="menu-link"
               onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
               title="Keluar">
                <span class="menu-icon">
                    <i class="bi bi-box-arrow-right"></i>
                </span>
                <span class="menu-text">Keluar</span>
            </a>
        @endauth

    </nav>

    @if($isVisitor && !auth()->check())
        <div class="sidebar-footer">
            <a href="{{ url('/') }}"
               class="btn-back-home"
               title="Kembali ke Beranda">
                <i class="bi bi-arrow-left"></i>
                <span class="menu-text">Kembali ke Beranda</span>
            </a>
        </div>
    @endif
</aside>
