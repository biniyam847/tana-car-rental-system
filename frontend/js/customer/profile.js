
// ========================================
// SIDEBAR ELEMENTS
// ========================================

const sidebar = document.getElementById('dashboard-sidebar');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarClose = document.getElementById('sidebar-close');
const sidebarOverlay = document.getElementById('sidebar-overlay');

// ========================================
// PROFILE DROPDOWN ELEMENTS
// ========================================

const profileButton = document.getElementById('profile-button');
const profileMenu = document.getElementById('profile-menu');

// ========================================
// SIDEBAR FUNCTIONS
// ========================================

// Open sidebar
function openSidebar() {
    if (!sidebar || !sidebarOverlay) return;

    sidebar.classList.add('active');
    sidebarOverlay.classList.add('active');
    document.body.classList.add('sidebar-open');
}

// Close sidebar
function closeSidebar() {
    if (!sidebar || !sidebarOverlay) return;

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

// Close sidebar button
if (sidebarClose) {
    sidebarClose.addEventListener('click', closeSidebar);
}

// Close sidebar when clicking overlay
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

// ========================================
// PROFILE DROPDOWN
// ========================================

if (profileButton && profileMenu) {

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

    // Close dropdown after clicking a link
    profileMenu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            profileMenu.hidden = true;
        });
    });
}

// ========================================
// EDIT PROFILE ELEMENTS
// ========================================

const editProfileButton = document.getElementById('edit-profile-btn');
const cancelProfileButton = document.getElementById('cancel-profile-btn');

const profileForm = document.getElementById('profile-form');

const fullNameInput = document.getElementById('full-name');
const emailInput = document.getElementById('email');
const phoneInput = document.getElementById('phone');

const profileFormActions = document.getElementById('profile-form-actions');

// Store original input values
const originalProfileValues = {
    fullName: fullNameInput ? fullNameInput.value : '',
    email: emailInput ? emailInput.value : '',
    phone: phoneInput ? phoneInput.value : ''
};

// ========================================
// ENABLE PROFILE EDITING
// ========================================

function enableProfileEditing() {

    if (fullNameInput) fullNameInput.disabled = false;

    if (emailInput) emailInput.disabled = false;

    if (phoneInput) phoneInput.disabled = false;

    if (profileFormActions) {
        profileFormActions.hidden = false;
    }

    if (editProfileButton) {
        editProfileButton.hidden = true;
    }

    if (fullNameInput) {
        fullNameInput.focus();
    }
}

// ========================================
// DISABLE PROFILE EDITING
// ========================================

function disableProfileEditing() {

    if (fullNameInput) fullNameInput.disabled = true;

    if (emailInput) emailInput.disabled = true;

    if (phoneInput) phoneInput.disabled = true;

    if (profileFormActions) {
        profileFormActions.hidden = true;
    }

    if (editProfileButton) {
        editProfileButton.hidden = false;
    }
}

// ========================================
// EDIT PROFILE BUTTON
// ========================================

if (editProfileButton) {
    editProfileButton.addEventListener('click', function () {
        enableProfileEditing();
    });
}

// ========================================
// CANCEL PROFILE EDITING
// ========================================

if (cancelProfileButton) {

    cancelProfileButton.addEventListener('click', function () {

        // Restore original values
        if (fullNameInput) {
            fullNameInput.value = originalProfileValues.fullName;
        }

        if (emailInput) {
            emailInput.value = originalProfileValues.email;
        }

        if (phoneInput) {
            phoneInput.value = originalProfileValues.phone;
        }

        // Disable editing
        disableProfileEditing();
    });
}

// ========================================
// KEEP FORM OPEN IF PHP VALIDATION FAILS
// ========================================

if (profileForm) {

    const profileSection = profileForm.closest('.profile-section');

    if (
        profileSection &&
        profileSection.querySelector('.profile-alert.alert-error')
    ) {
        enableProfileEditing();
    }
}

// ========================================
// PASSWORD VISIBILITY
// ========================================

const passwordToggleButtons = document.querySelectorAll('.toggle-password-btn');

passwordToggleButtons.forEach(function (button) {

    button.addEventListener('click', function () {

        const targetId = button.getAttribute('data-target');
        const passwordInput = document.getElementById(targetId);

        if (!passwordInput) return;

        const icon = button.querySelector('i');

        if (passwordInput.type === 'password') {

            // Show password
            passwordInput.type = 'text';

            if (icon) {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }

        } else {

            // Hide password
            passwordInput.type = 'password';

            if (icon) {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    });
});

// ========================================
// PASSWORD FORM VALIDATION
// ========================================

const passwordForm = document.getElementById('password-form');

const newPasswordInput = document.getElementById('new-password');
const confirmPasswordInput = document.getElementById('confirm-password');

if (passwordForm && newPasswordInput && confirmPasswordInput) {

    passwordForm.addEventListener('submit', function (event) {

        // Check whether passwords match
        if (newPasswordInput.value !== confirmPasswordInput.value) {

            event.preventDefault();

            confirmPasswordInput.setCustomValidity(
                'New password and confirm password do not match.'
            );

            confirmPasswordInput.reportValidity();

            return;
        }

        confirmPasswordInput.setCustomValidity('');
    });

    // Clear custom validation when the user changes the confirmation
    confirmPasswordInput.addEventListener('input', function () {
        confirmPasswordInput.setCustomValidity('');
    });
}

// ========================================
// CLOSE MENUS WITH ESCAPE KEY
// ========================================

document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {

        closeSidebar();

        if (profileMenu) {
            profileMenu.hidden = true;
        }
    }
});

// ========================================
// CLOSE SIDEBAR WHEN RESIZING TO DESKTOP
// ========================================

window.addEventListener('resize', function () {

    if (window.innerWidth > 768) {
        closeSidebar();
    }
});
