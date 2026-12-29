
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
    sidebar.classList.add('active');
    sidebarOverlay.classList.add('active');
    document.body.classList.add('sidebar-open');
}

// Close sidebar
function closeSidebar() {
    sidebar.classList.remove('active');
    sidebarOverlay.classList.remove('active');
    document.body.classList.remove('sidebar-open');
}

// Toggle sidebar
if (sidebarToggle) {
    sidebarToggle.addEventListener('click', openSidebar);
}

// Close sidebar button
if (sidebarClose) {
    sidebarClose.addEventListener('click', closeSidebar);
}

// Close sidebar using overlay
if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', closeSidebar);
}

// Close sidebar after clicking navigation links on mobile
const sidebarLinks = document.querySelectorAll('.sidebar-navigation .sidebar-link');

sidebarLinks.forEach(link => {
    link.addEventListener('click', () => {
        if (window.innerWidth <= 768) {
            closeSidebar();
        }
    });
});

// Toggle profile dropdown
if (profileButton && profileMenu) {
    profileButton.addEventListener('click', (event) => {
        event.stopPropagation();
        profileMenu.hidden = !profileMenu.hidden;
    });

    // Prevent clicks inside the menu from closing it immediately
    profileMenu.addEventListener('click', (event) => {
        event.stopPropagation();
    });

    // Close profile dropdown when clicking outside
    document.addEventListener('click', (event) => {
        if (!profileButton.contains(event.target) && !profileMenu.contains(event.target)) {
            profileMenu.hidden = true;
        }
    });
}

// Close menus using Escape key
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeSidebar();

        if (profileMenu) {
            profileMenu.hidden = true;
        }
    }
});

// Handle desktop screen resizing
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
        closeSidebar();
    }
});
