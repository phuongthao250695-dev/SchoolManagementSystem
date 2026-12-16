@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    {{-- ===== Header ===== --}}
    <header class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb page-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                </ol>
            </nav>
        </div>

        <div class="header-user d-flex align-items-center gap-2">
            <span class="header-avatar d-flex align-items-center justify-content-center">
                <i class="bi bi-person-fill"></i>
            </span>
            <div class="lh-sm">
                <div class="header-user-name">Admin</div>
                <small class="text-body-secondary">Administrator</small>
            </div>
        </div>
    </header>

    {{-- ===== Thẻ thống kê ===== --}}
    <section class="row g-4 mb-4">
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-icon stat-icon-primary d-flex align-items-center justify-content-center">
                        <i class="bi bi-people-fill"></i>
                    </span>
                    <div>
                        <p class="stat-label mb-1">Total Users</p>
                        <h2 class="stat-value mb-0">25</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-icon stat-icon-success d-flex align-items-center justify-content-center">
                        <i class="bi bi-person-badge-fill"></i>
                    </span>
                    <div>
                        <p class="stat-label mb-1">Total Students</p>
                        <h2 class="stat-value mb-0">450</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-icon stat-icon-warning d-flex align-items-center justify-content-center">
                        <i class="bi bi-easel2-fill"></i>
                    </span>
                    <div>
                        <p class="stat-label mb-1">Total Classes</p>
                        <h2 class="stat-value mb-0">18</h2>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Thống kê bổ sung ===== --}}
    <section class="row g-4">
        {{-- Bảng lớp học gần đây --}}
        <div class="col-12 col-xl-8">
            <div class="card panel-card h-100">
                <div class="card-header panel-header d-flex align-items-center justify-content-between">
                    <h3 class="panel-title mb-0">Lớp học gần đây</h3>
                    <a href="#" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 dashboard-table">
                        <thead>
                            <tr>
                                <th scope="col">STT</th>
                                <th scope="col">Tên lớp</th>
                                <th scope="col">Giáo viên phụ trách</th>
                                <th scope="col" class="text-center">Số học sinh</th>
                                <th scope="col">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1</td>
                                <td class="fw-semibold">10A1</td>
                                <td>Nguyễn Văn An</td>
                                <td class="text-center">42</td>
                                <td><span class="badge rounded-pill status-badge status-active">Đang học</span></td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td class="fw-semibold">10A2</td>
                                <td>Trần Thị Bình</td>
                                <td class="text-center">40</td>
                                <td><span class="badge rounded-pill status-badge status-active">Đang học</span></td>
                            </tr>
                            <tr>
                                <td>3</td>
                                <td class="fw-semibold">11B1</td>
                                <td>Lê Hoàng Cường</td>
                                <td class="text-center">38</td>
                                <td><span class="badge rounded-pill status-badge status-pending">Chờ phân công</span></td>
                            </tr>
                            <tr>
                                <td>4</td>
                                <td class="fw-semibold">11B2</td>
                                <td>Phạm Thu Dung</td>
                                <td class="text-center">41</td>
                                <td><span class="badge rounded-pill status-badge status-active">Đang học</span></td>
                            </tr>
                            <tr>
                                <td>5</td>
                                <td class="fw-semibold">12C1</td>
                                <td>Võ Minh Em</td>
                                <td class="text-center">36</td>
                                <td><span class="badge rounded-pill status-badge status-closed">Đã kết thúc</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Hoạt động gần đây --}}
        <div class="col-12 col-xl-4">
            <div class="card panel-card h-100">
                <div class="card-header panel-header">
                    <h3 class="panel-title mb-0">Hoạt động gần đây</h3>
                </div>
                <ul class="list-group list-group-flush activity-list">
                    <li class="list-group-item d-flex gap-3">
                        <span class="activity-icon stat-icon-primary d-flex align-items-center justify-content-center">
                            <i class="bi bi-person-plus-fill"></i>
                        </span>
                        <div>
                            <p class="mb-0">Thêm giáo viên <strong>Trần Thị Bình</strong></p>
                            <small class="text-body-secondary">10 phút trước</small>
                        </div>
                    </li>
                    <li class="list-group-item d-flex gap-3">
                        <span class="activity-icon stat-icon-success d-flex align-items-center justify-content-center">
                            <i class="bi bi-person-badge-fill"></i>
                        </span>
                        <div>
                            <p class="mb-0">Thêm 5 học sinh vào lớp <strong>10A1</strong></p>
                            <small class="text-body-secondary">1 giờ trước</small>
                        </div>
                    </li>
                    <li class="list-group-item d-flex gap-3">
                        <span class="activity-icon stat-icon-warning d-flex align-items-center justify-content-center">
                            <i class="bi bi-easel2-fill"></i>
                        </span>
                        <div>
                            <p class="mb-0">Tạo lớp mới <strong>11B2</strong></p>
                            <small class="text-body-secondary">Hôm qua</small>
                        </div>
                    </li>
                    <li class="list-group-item d-flex gap-3">
                        <span class="activity-icon stat-icon-info d-flex align-items-center justify-content-center">
                            <i class="bi bi-journal-check"></i>
                        </span>
                        <div>
                            <p class="mb-0">Phân công <strong>Lê Hoàng Cường</strong> dạy Toán lớp 11B1</p>
                            <small class="text-body-secondary">2 ngày trước</small>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </section>
@endsection
