<div class="nav-section">

    <div class="nav-section-title">Administration</div>
    <a href="{{ route('admin.dashboard') }}" class="nav-link">
        <i class="fas fa-tachometer-alt"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('admin.users') }}" class="nav-link">
        <i class="fas fa-users"></i><span>Manage Users</span>
    </a>
    <a href="{{ route('admin.pending') }}" class="nav-link">
        <i class="fas fa-user-clock"></i><span>Pending Registrations</span>
    </a>
    <a href="{{ route('admin.courses.index') }}" class="nav-link">
        <i class="fas fa-book"></i><span>Courses</span>
    </a>
    <a href="{{ route('admin.semesters') }}" class="nav-link">
        <i class="fas fa-calendar"></i><span>Semesters</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">System</div>
    <a href="{{ route('admin.logs') }}" class="nav-link"><i class="fas fa-list-alt"></i><span>Activity Logs</span></a>
</div>

