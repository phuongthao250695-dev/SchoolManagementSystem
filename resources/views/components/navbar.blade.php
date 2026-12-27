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
            <a href="{{ route('profile') }}" class="nav-link sidebar-link {{ request()->routeIs('profile', 'profile/update') ? 'active' : '' }}" title="Profile">
                <i class="bi bi-person-circle"></i>
                <span class="sidebar-link-text">Profile</span>
            </a>
        </li>
        @if (auth()->user()->isAdmin())
        <li class="nav-item">
            <a href="{{ route('users') }}" class="nav-link sidebar-link {{ request()->routeIs('users', 'users/create', 'users/edit') ? 'active' : '' }}" title="User">
                <i class="bi bi-people-fill"></i>
                <span class="sidebar-link-text">User</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('students') }}" class="nav-link sidebar-link {{ request()->routeIs('students', 'students/create', 'students/edit') ? 'active' : '' }}" title="Student">
                <i class="bi bi-person-badge-fill"></i>
                <span class="sidebar-link-text">Student</span>
            </a>
        </li>
        @endif
        <li class="nav-item">
            <a href="{{ auth()->user()->isAdmin() ? route('classes') : route('homeroom-class') }}" class="nav-link sidebar-link {{ request()->routeIs('classes', 'classes/create', 'classes/edit', 'student_scores', 'homeroom-class') ? 'active' : '' }}" title="Class">
                <i class="bi bi-easel2-fill"></i>
                <span class="sidebar-link-text">Class</span>
            </a>
        </li>
        @if (auth()->user()->isAdmin())
        <li class="nav-item">
            <a href="{{ route('subjects') }}" class="nav-link sidebar-link {{ request()->routeIs('subjects', 'subjects/create', 'subjects/edit') ? 'active' : '' }}" title="Subject">
                <i class="bi bi-book-fill"></i>
                <span class="sidebar-link-text">Subject</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('semesters') }}" class="nav-link sidebar-link {{ request()->routeIs('semesters', 'semesters/create', 'semesters/edit') ? 'active' : '' }}" title="Semester">
                <i class="bi bi-calendar-range-fill"></i>
                <span class="sidebar-link-text">Semester</span>
            </a>
        </li>
        @endif
        <li class="nav-item">
            <a href="{{ auth()->user()->isAdmin() ? route('teaching-assignments') : route('teaching-assignments-user') }}" class="nav-link sidebar-link {{ request()->routeIs('teaching-assignments', 'teaching-assignments/create', 'teaching-assignments/edit', 'teaching-assignments-user', 'teaching-assignments-user/classes/details') ? 'active' : '' }}" title="Teaching Assignment">
                <i class="bi bi-journal-check"></i>
                <span class="sidebar-link-text">Teaching Assignment</span>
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
