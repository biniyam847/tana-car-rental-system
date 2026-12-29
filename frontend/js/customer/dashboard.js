
// Get sidebar elements
const sidebar = document.getElementById('dashboard-sidebar');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarClose = document.getElementById('sidebar-close');
const sidebarOverlay = document.getElementById('sidebar-overlay');

// Get profile elements
const profileButton = document.getElementById('profile-button');
const profileMenu = document.getElementById('profile-menu');

// Open sidebar
function openSidebar() {

    if (!sidebar || !sidebarOverlay) {
        return;
    }

    sidebar.classList.add('active');
    sidebarOverlay.classList.add('active');
    document.body.classList.add('sidebar-open');

}

// Close sidebar
function closeSidebar() {

    if (!sidebar || !sidebarOverlay) {
        return;
    }

    sidebar.classList.remove('active');
    sidebarOverlay.classList.remove('active');
    document.body.classList.remove('sidebar-open');

}

// Toggle sidebar
if (sidebarToggle) {

    sidebarToggle.addEventListener('click', function () {

        if (sidebar && sidebar.classList.contains('active')) {
            closeSidebar();
        } else {
            openSidebar();
        }

    });

}

// Close sidebar using close button
if (sidebarClose) {
    sidebarClose.addEventListener('click', closeSidebar);
}

// Close sidebar by clicking overlay
if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', closeSidebar);
}

// Close sidebar after clicking a navigation link on mobile
const sidebarLinks = document.querySelectorAll('.sidebar-navigation a');

sidebarLinks.forEach(function (link) {

    link.addEventListener('click', function () {

        if (window.innerWidth <= 768) {
            closeSidebar();
        }

    });

});


// Profile dropdown
if (profileButton && profileMenu) {

    // Open and close profile dropdown
    profileButton.addEventListener('click', function (event) {

        event.stopPropagation();

        profileMenu.hidden = !profileMenu.hidden;

    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function (event) {

        if (
            !profileButton.contains(event.target) &&
            !profileMenu.contains(event.target)
        ) {

            profileMenu.hidden = true;

        }

    });

    // Close dropdown after clicking a menu link
    profileMenu.querySelectorAll('a').forEach(function (link) {

        link.addEventListener('click', function () {
            profileMenu.hidden = true;
        });

    });

}


// Close menus with Escape key
document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {

        closeSidebar();

        if (profileMenu) {
            profileMenu.hidden = true;
        }

    }

});


// Close sidebar when resizing to desktop
window.addEventListener('resize', function () {

    if (window.innerWidth > 768) {
        closeSidebar();
    }

});
