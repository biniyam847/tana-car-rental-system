// Get sidebar elements
const sidebar = document.getElementById('dashboard-sidebar');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarClose = document.getElementById('sidebar-close');
const sidebarOverlay = document.getElementById('sidebar-overlay');

// Open sidebar
if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {

        sidebar.classList.add('open');

        sidebarOverlay.classList.add('visible');

    });
}

// Close sidebar
function closeSidebar() {

    sidebar.classList.remove('open');

    sidebarOverlay.classList.remove('visible');

}

// Close sidebar using close button
if (sidebarClose) {
    sidebarClose.addEventListener('click', closeSidebar);
}

// Close sidebar by clicking outside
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


// Get profile elements
const profileButton = document.getElementById('profile-button');
const profileMenu = document.getElementById('profile-menu');

// Open and close profile dropdown
if (profileButton && profileMenu) {

    profileButton.addEventListener('click', function () {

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

}
// 3. CLOSE MENUS WITH ESCAPE KEY
document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {

        // Close sidebar
        if (sidebar) {
            closeSidebar();
        }

        // Close profile dropdown
        if (profileMenu) {
            profileMenu.hidden = true;
        }

    }

});
