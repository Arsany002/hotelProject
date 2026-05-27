<style>
    .profile-dropdown-menu {
        background-color: #2d3035 !important;
        border: 1px solid #444951 !important;
    }
    .profile-dropdown-menu .dropdown-item {
        color: #ffffff !important; /* Forces text to white */
        padding: 10px 20px !important;
        transition: all 0.3s ease;
    }
    .profile-dropdown-menu .dropdown-item:hover {
        background-color: #db6574 !important; /* Pink/Red theme hover */
        color: #ffffff !important;
    }
    .profile-dropdown-menu .dropdown-divider {
        border-top: 1px solid #444951 !important;
        margin: 0;
    }
    .custom-logout-btn {
        color: #ffffff !important; /* Forces logout button text to white */
    }
    .force-show-menu {
        display: block !important;
    }
</style>

<header class="header">
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid d-flex align-items-center justify-content-between">
            <div class="navbar-header">
                <a href="index.html" class="navbar-brand">
                    <div class="brand-text brand-big visible text-uppercase"><strong class="text-primary">Dark</strong><strong>Admin</strong></div>
                    <div class="brand-text brand-sm"><strong class="text-primary">D</strong><strong>A</strong></div>
                </a>
                <button class="sidebar-toggle"><i class="fa fa-long-arrow-left"></i></button>
            </div>

            <div class="right-menu list-inline no-margin-bottom">
                <div class="list-inline-item dropdown d-inline-block" id="userProfileContainer">
                    <a id="logoutDropdown" class="nav-link dropdown-toggle d-flex align-items-center" href="#" onclick="forceOpenMenu(event)">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name) }}&background=random&color=fff" 
                             class="rounded-circle me-2" width="32" height="32" alt="User Avatar">
                        <span class="d-none d-md-inline-block">{{ Auth::user()->name }}</span>
                    </a>

                    <div id="customLogoutMenu" class="dropdown-menu dropdown-menu-right shadow-lg mt-2 profile-dropdown-menu">
                        <a class="dropdown-item" href="{{ route('profile.show') }}">My Profile</a>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}" class="m-0 p-0">
                            @csrf
                            <button type="submit" class="dropdown-item custom-logout-btn" 
                                    style="background: none; border: none; width: 100%; text-align: left; cursor: pointer;">
                                Log Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>

<script>
    function forceOpenMenu(event) {
        event.preventDefault();
        event.stopPropagation();
        document.getElementById('customLogoutMenu').classList.toggle('force-show-menu');
    }
    // Close menu when clicking elsewhere
    document.addEventListener('click', function(event) {
        let container = document.getElementById('userProfileContainer');
        if (!container.contains(event.target)) {
            document.getElementById('customLogoutMenu').classList.remove('force-show-menu');
        }
    });
</script>