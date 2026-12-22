<aside class="sidebar d-flex flex-column">
    <a href="#" class="sidebar-brand d-flex align-items-center text-decoration-none">
        <span class="sidebar-brand-icon d-flex align-items-center justify-content-center">
            <i class="bi bi-mortarboard-fill"></i>
        </span>
        <span class="sidebar-brand-text">School Management System</span>
    </a>

    <p class="sidebar-heading text-uppercase">Menu</p>

    <ul class="nav flex-column sidebar-menu">
        <li class="nav-item">
            <a href="{{ route('dashboard') }}" class="nav-link sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" aria-current="page" title="Dashboard">
                <i class="bi bi-bar-chart-line-fill"></i>
                <span class="sidebar-link-text">Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('users') }}" class="nav-link sidebar-link {{ request()->routeIs('users', 'users/create', 'users/edit') ? 'active' : '' }}" title="Quản lý User">
                <i class="bi bi-people-fill"></i>
                <span class="sidebar-link-text">Quản lý User</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('students') }}" class="nav-link sidebar-link {{ request()->routeIs('students', 'students/create', 'students/edit') ? 'active' : '' }}" title="Quản lý Student">
                <i class="bi bi-person-badge-fill"></i>
                <span class="sidebar-link-text">Quản lý Student</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('classes') }}" class="nav-link sidebar-link {{ request()->routeIs('classes', 'classes/create', 'classes/edit') ? 'active' : '' }}" title="Quản lý Class">
                <i class="bi bi-easel2-fill"></i>
                <span class="sidebar-link-text">Quản lý Class</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('subjects') }}" class="nav-link sidebar-link {{ request()->routeIs('subjects', 'subjects/create', 'subjects/edit') ? 'active' : '' }}" title="Quản lý Subject">
                <i class="bi bi-book-fill"></i>
                <span class="sidebar-link-text">Quản lý Subject</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('semesters') }}" class="nav-link sidebar-link {{ request()->routeIs('semesters', 'semesters/create', 'semesters/edit') ? 'active' : '' }}" title="Quản lý Semester">
                <i class="bi bi-calendar-range-fill"></i>
                <span class="sidebar-link-text">Quản lý Semester</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('teaching-assignments') }}" class="nav-link sidebar-link {{ request()->routeIs('teaching-assignments', 'teaching-assignments/create', 'teaching-assignments/edit') ? 'active' : '' }}" title="Quản lý Teaching Assignment">
                <i class="bi bi-journal-check"></i>
                <span class="sidebar-link-text">Quản lý Teaching Assignment</span>
            </a>
        </li>
    </ul>

    @auth
        <form method="POST" action="{{ route('logout') }}" class="sidebar-footer mt-auto">
            @csrf
            <button type="submit" class="nav-link sidebar-link w-100" title="Logout">
                <i class="bi bi-box-arrow-left"></i>
                <span class="sidebar-link-text">Logout</span>
            </button>
        </form>
    @endauth
</aside>
