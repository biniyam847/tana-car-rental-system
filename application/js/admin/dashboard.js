
document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("dashboard-sidebar");
    const sidebarToggle = document.getElementById("sidebar-toggle");
    const sidebarClose = document.getElementById("sidebar-close");
    const sidebarOverlay = document.getElementById("sidebar-overlay");

    const profileButton = document.getElementById("profile-button");
    const profileMenu = document.getElementById("profile-menu");

    // Open sidebar
    function openSidebar() {
        if (!sidebar || !sidebarOverlay) return;

        sidebar.classList.add("active");
        sidebarOverlay.classList.add("active");
        document.body.style.overflow = "hidden";
    }

    // Close sidebar
    function closeSidebar() {
        if (!sidebar || !sidebarOverlay) return;

        sidebar.classList.remove("active");
        sidebarOverlay.classList.remove("active");
        document.body.style.overflow = "";
    }

    // Toggle sidebar
    if (sidebarToggle) {
        sidebarToggle.addEventListener("click", function () {
            if (sidebar.classList.contains("active")) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    // Close sidebar button
    if (sidebarClose) {
        sidebarClose.addEventListener("click", closeSidebar);
    }

    // Close sidebar using overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener("click", closeSidebar);
    }

    // Close sidebar when a navigation link is selected
    if (sidebar) {
        const sidebarLinks = sidebar.querySelectorAll(".sidebar-link, .logout-link");

        sidebarLinks.forEach(function (link) {
            link.addEventListener("click", function () {
                closeSidebar();
            });
        });
    }

    // Open and close profile dropdown
    if (profileButton && profileMenu) {
        profileButton.addEventListener("click", function (event) {
            event.stopPropagation();

            const isOpen = !profileMenu.hidden;
            profileMenu.hidden = isOpen;
            profileButton.setAttribute("aria-expanded", String(!isOpen));
        });

        // Close dropdown when clicking outside
        document.addEventListener("click", function (event) {
            if (
                !profileButton.contains(event.target) &&
                !profileMenu.contains(event.target)
            ) {
                profileMenu.hidden = true;
                profileButton.setAttribute("aria-expanded", "false");
            }
        });

        // Close dropdown when selecting an item
        profileMenu.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", function () {
                profileMenu.hidden = true;
                profileButton.setAttribute("aria-expanded", "false");
            });
        });
    }

    // Close menus using Escape key
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeSidebar();

            if (profileMenu && profileButton) {
                profileMenu.hidden = true;
                profileButton.setAttribute("aria-expanded", "false");
            }
        }
    });

    // Close sidebar when returning to desktop screen size
    window.addEventListener("resize", function () {
        if (window.innerWidth > 900) {
            closeSidebar();
        }
    });
});

// Delete Vehicle Confirmation Modal
const deleteModal = document.getElementById("delete-modal-overlay");
const deleteCarForm = document.getElementById("delete-car-form");
const deleteCarId = document.getElementById("delete-car-id");
const deleteCarName = document.getElementById("delete-car-name");

const closeDeleteModal = document.getElementById("delete-modal-close");
const cancelDeleteButton = document.getElementById("delete-cancel-button");

const deleteButtons = document.querySelectorAll("[data-delete-car]");

function openDeleteModal(carId, carName) {
    deleteCarId.value = carId;
    deleteCarName.textContent = carName;

    deleteModal.classList.add("active");
    document.body.style.overflow = "hidden";
}

function closeDeleteConfirmation() {
    deleteModal.classList.remove("active");
    document.body.style.overflow = "";
}

deleteButtons.forEach(button => {
    button.addEventListener("click", function () {
        const carId = this.dataset.carId;
        const carName = this.dataset.carName;

        openDeleteModal(carId, carName);

        const dropdown = this.closest(".car-actions-dropdown");

        if (dropdown) {
            dropdown.removeAttribute("open");
        }
    });
});

closeDeleteModal.addEventListener("click", closeDeleteConfirmation);
cancelDeleteButton.addEventListener("click", closeDeleteConfirmation);

deleteModal.addEventListener("click", function (event) {
    if (event.target === deleteModal) {
        closeDeleteConfirmation();
    }
});

document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && deleteModal.classList.contains("active")) {
        closeDeleteConfirmation();
    }
});