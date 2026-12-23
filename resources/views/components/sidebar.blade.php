<header class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h1 class="page-title">@yield('title', 'Dashboard')</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb page-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="#">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">@yield('title', 'Dashboard')</li>
            </ol>
        </nav>
    </div>

    <div class="header-user d-flex align-items-center gap-2">
        <span class="header-avatar d-flex align-items-center justify-content-center">
            <i class="bi bi-person-fill"></i>
        </span>
        <div class="lh-sm">
            <div class="header-user-name">{{ auth()->user()->name }}</div>
            <small class="text-body-secondary">{{ auth()->user()->role->label() }}</small>
        </div>
    </div>
</header>