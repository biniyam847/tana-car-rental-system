document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('dashboard-sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarClose = document.getElementById('sidebar-close');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const sidebarLinks = document.querySelectorAll('.sidebar-navigation .sidebar-link');

    const profileButton = document.getElementById('profile-button');
    const profileMenu = document.getElementById('profile-menu');

    const cancelTrigger = document.getElementById('cancel-booking-trigger');
    const cancelModal = document.getElementById('cancel-modal');
    const cancelModalClose = document.getElementById('cancel-modal-close');
    const cancelModalConfirm = document.getElementById('cancel-modal-confirm');
    const cancelForm = document.getElementById('details-cancel-form');

    let previousBodyOverflow = '';

    function openSidebar() {
        if (!sidebar || !sidebarOverlay) {
            return;
        }

        sidebar.classList.add('active');
        sidebarOverlay.classList.add('active');
        document.body.classList.add('sidebar-open');
    }

    function closeSidebar() {
        if (!sidebar || !sidebarOverlay) {
            return;
        }

        sidebar.classList.remove('active');
        sidebarOverlay.classList.remove('active');
        document.body.classList.remove('sidebar-open');
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            if (sidebar && sidebar.classList.contains('active')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', closeSidebar);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    sidebarLinks.forEach(function (link) {
        link.addEventListener('click', closeSidebar);
    });

    if (profileButton && profileMenu) {
        profileButton.addEventListener('click', function (event) {
            event.stopPropagation();

            profileMenu.hidden = !profileMenu.hidden;
        });

        document.addEventListener('click', function (event) {
            if (
                !profileButton.contains(event.target) &&
                !profileMenu.contains(event.target)
            ) {
                profileMenu.hidden = true;
            }
        });

        profileMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                profileMenu.hidden = true;
            });
        });
    }

    function openCancelModal() {
        if (!cancelModal || !cancelForm) {
            return;
        }

        previousBodyOverflow = document.body.style.overflow;

        cancelModal.hidden = false;
        document.body.style.overflow = 'hidden';

        if (cancelModalClose) {
            cancelModalClose.focus();
        }
    }

    function closeCancelModal() {
        if (!cancelModal) {
            return;
        }

        cancelModal.hidden = true;
        document.body.style.overflow = previousBodyOverflow;
    }

    if (cancelTrigger) {
        cancelTrigger.addEventListener('click', openCancelModal);
    }

    if (cancelModalClose) {
        cancelModalClose.addEventListener('click', closeCancelModal);
    }

    if (cancelModal) {
        cancelModal.addEventListener('click', function (event) {
            if (event.target === cancelModal) {
                closeCancelModal();
            }
        });
    }

    if (cancelModalConfirm && cancelForm) {
        cancelModalConfirm.addEventListener('click', function () {
            cancelModalConfirm.disabled = true;
            cancelModalConfirm.textContent = 'Cancelling...';

            cancelForm.submit();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();

            if (profileMenu) {
                profileMenu.hidden = true;
            }

            if (cancelModal && !cancelModal.hidden) {
                closeCancelModal();
            }
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            closeSidebar();
        }
    });
});