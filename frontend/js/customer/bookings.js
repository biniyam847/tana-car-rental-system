
document.addEventListener('DOMContentLoaded', function () {
    // Sidebar elements
    const sidebar = document.getElementById('dashboard-sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarClose = document.getElementById('sidebar-close');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const sidebarLinks = document.querySelectorAll('.sidebar-navigation .sidebar-link');

    // Profile dropdown elements
    const profileButton = document.getElementById('profile-button');
    const profileMenu = document.getElementById('profile-menu');

    // Booking filter elements
    const filterTabs = document.querySelectorAll('.booking-filter-tab');
    const bookingCards = document.querySelectorAll('.booking-card');
    const emptyState = document.getElementById('bookings-empty-state');
    const emptyTitle = document.getElementById('empty-bookings-title');
    const emptyMessage = document.getElementById('empty-bookings-message');

    // Cancellation modal elements
    const cancelModal = document.getElementById('cancel-modal');
    const cancelModalClose = document.getElementById('cancel-modal-close');
    const cancelModalConfirm = document.getElementById('cancel-modal-confirm');
    const cancelButtons = document.querySelectorAll('.cancel-booking-trigger');

    let selectedBookingForm = null;
    let previousBodyOverflow = '';

    // Open mobile sidebar
    function openSidebar() {
        if (!sidebar || !sidebarOverlay) {
            return;
        }

        sidebar.classList.add('active');
        sidebarOverlay.classList.add('active');
        document.body.classList.add('sidebar-open');
    }

    // Close mobile sidebar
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

    // Close sidebar after clicking a navigation link
    sidebarLinks.forEach(function (link) {
        link.addEventListener('click', closeSidebar);
    });

    // Profile dropdown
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

        // Close dropdown after selecting a menu link
        profileMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                profileMenu.hidden = true;
            });
        });
    }

    // Filter bookings by status
    function filterBookings(filter) {
        let visibleCount = 0;

        bookingCards.forEach(function (card) {
            const status = card.dataset.status;
            const shouldShow = filter === 'all' || status === filter;

            card.hidden = !shouldShow;

            if (shouldShow) {
                visibleCount++;
            }
        });

        // Update empty state
        if (emptyState) {
            emptyState.hidden = visibleCount !== 0;

            if (visibleCount === 0 && emptyTitle && emptyMessage) {
                if (filter === 'all') {
                    emptyTitle.textContent = 'No bookings found';
                    emptyMessage.textContent = 'You do not have any car rental bookings yet. Browse our available fleet to reserve your next ride.';
                } else {
                    const filterNames = {
                        pending: 'Pending',
                        confirmed: 'Approved',
                        rejected: 'Rejected',
                        completed: 'Completed',
                        cancelled: 'Cancelled'
                    };

                    const selectedStatus = filterNames[filter] || 'selected';

                    emptyTitle.textContent = 'No ' + selectedStatus + ' Bookings';
                    emptyMessage.textContent = 'You do not have any ' + selectedStatus.toLowerCase() + ' bookings at the moment.';
                }
            }
        }
    }

    // Handle booking filter buttons
    filterTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const selectedFilter = this.dataset.filter;

            filterTabs.forEach(function (item) {
                item.classList.remove('active');
            });

            this.classList.add('active');

            filterBookings(selectedFilter);
        });
    });

    // Open cancellation confirmation modal
    function openCancelModal(form) {
        if (!cancelModal) {
            return;
        }

        selectedBookingForm = form;
        previousBodyOverflow = document.body.style.overflow;

        cancelModal.hidden = false;
        document.body.style.overflow = 'hidden';

        if (cancelModalClose) {
            cancelModalClose.focus();
        }
    }

    // Handle Cancel Booking buttons
    cancelButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const form = this.closest('.booking-cancel-form');

            if (form) {
                openCancelModal(form);
            }
        });
    });

    // Close cancellation modal
    function closeCancelModal() {
        if (!cancelModal) {
            return;
        }

        cancelModal.hidden = true;
        document.body.style.overflow = previousBodyOverflow;
        selectedBookingForm = null;
    }

    // Keep booking button
    if (cancelModalClose) {
        cancelModalClose.addEventListener('click', closeCancelModal);
    }

    // Close modal by clicking outside
    if (cancelModal) {
        cancelModal.addEventListener('click', function (event) {
            if (event.target === cancelModal) {
                closeCancelModal();
            }
        });
    }

    // Confirm booking cancellation
    if (cancelModalConfirm) {
        cancelModalConfirm.addEventListener('click', function () {
            if (selectedBookingForm) {
                selectedBookingForm.submit();
            }
        });
    }

    // Close menus and modal with Escape key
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
});
