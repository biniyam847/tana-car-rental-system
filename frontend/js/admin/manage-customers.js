
document.addEventListener("DOMContentLoaded", function () {
    const actionButtons = document.querySelectorAll(".customer-actions-toggle");
    const statusForms = document.querySelectorAll(".customer-status-form");

    const modal = document.getElementById("customerConfirmModal");
    const modalTitle = document.getElementById("customerModalTitle");
    const modalMessage = document.getElementById("customerModalMessage");
    const modalIcon = document.getElementById("customerModalIcon");
    const cancelButton = document.getElementById("customerModalCancel");
    const confirmButton = document.getElementById("customerModalConfirm");

    let pendingForm = null;

    function closeAllMenus() {
        document.querySelectorAll(".customer-actions-menu").forEach(function (menu) {
            menu.hidden = true;
        });

        actionButtons.forEach(function (button) {
            button.setAttribute("aria-expanded", "false");
        });
    }

    actionButtons.forEach(function (button) {
        button.addEventListener("click", function (event) {
            event.stopPropagation();

            const menu = button.nextElementSibling;

            if (!menu) return;

            const isOpen = !menu.hidden;

            closeAllMenus();

            if (!isOpen) {
                menu.hidden = false;
                button.setAttribute("aria-expanded", "true");
            }
        });
    });

    document.addEventListener("click", function (event) {
        if (!event.target.closest(".customer-actions-wrapper")) {
            closeAllMenus();
        }
    });

    function openModal(form) {
        pendingForm = form;

        const action = form.dataset.action;
        const customerName = form.dataset.customer || "this customer";

        if (action === "deactivate") {
            modalTitle.textContent = "Deactivate Customer Account";
            modalMessage.textContent =
                "Are you sure you want to deactivate " +
                customerName +
                "'s account? This customer will no longer be able to access the system using an active account.";

            modalIcon.className = "customer-modal-icon deactivate-modal-icon";
            modalIcon.innerHTML = '<i class="fas fa-user-slash"></i>';

            confirmButton.textContent = "Yes, Deactivate";
            confirmButton.className = "customer-modal-confirm deactivate-confirm-button";
        } else if (action === "activate") {
            modalTitle.textContent = "Activate Customer Account";
            modalMessage.textContent =
                "Are you sure you want to activate " +
                customerName +
                "'s account? This customer will be able to access the system again.";

            modalIcon.className = "customer-modal-icon activate-modal-icon";
            modalIcon.innerHTML = '<i class="fas fa-user-check"></i>';

            confirmButton.textContent = "Yes, Activate";
            confirmButton.className = "customer-modal-confirm activate-confirm-button";
        } else {
            pendingForm = null;
            return;
        }

        modal.hidden = false;
        document.body.classList.add("customer-modal-open");
        cancelButton.focus();
    }

    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove("customer-modal-open");
        pendingForm = null;
    }

    statusForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            closeAllMenus();
            openModal(form);
        });
    });

    cancelButton.addEventListener("click", function () {
        closeModal();
    });

    confirmButton.addEventListener("click", function () {
        if (pendingForm) {
            const form = pendingForm;
            closeModal();
            form.submit();
        }
    });

    modal.addEventListener("click", function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeAllMenus();

            if (!modal.hidden) {
                closeModal();
            }
        }
    });
});
