
document.addEventListener("DOMContentLoaded", function () {
    /* ACCOUNT CONFIRMATION MODAL */

    const accountActionButtons = document.querySelectorAll(".account-action-button");

    const confirmationModal = document.getElementById("account-confirmation-modal");
    const confirmationIcon = document.getElementById("confirmation-icon");
    const confirmationTitle = document.getElementById("confirmation-title");
    const confirmationMessage = document.getElementById("confirmation-message");
    const confirmationClose = document.getElementById("confirmation-close");
    const confirmationCancel = document.getElementById("confirmation-cancel");
    const confirmationSubmit = document.getElementById("confirmation-submit");

    const accountStatusForm = document.getElementById("account-status-form");
    const accountActionInput = document.getElementById("account-action-input");

    let currentActionButton = null;

    function openConfirmationModal(button) {
        if (!confirmationModal || !confirmationSubmit || !accountActionInput) {
            return;
        }

        currentActionButton = button;

        const action = button.dataset.accountAction;
        const customerName = button.dataset.customerName || "this customer";

        accountActionInput.value = action;

        if (action === "deactivate") {
            confirmationTitle.textContent = "Deactivate Customer Account";

            confirmationMessage.textContent =
                "Are you sure you want to deactivate " +
                customerName +
                "'s account? The customer will no longer be able to use their account.";

            confirmationIcon.innerHTML =
                '<i class="fa-solid fa-user-slash" aria-hidden="true"></i>';

            confirmationSubmit.textContent = "Deactivate Account";
            confirmationSubmit.classList.add("deactivate-confirm-button");
        } else if (action === "activate") {
            confirmationTitle.textContent = "Activate Customer Account";

            confirmationMessage.textContent =
                "Are you sure you want to activate " +
                customerName +
                "'s account? The customer will regain access to their account.";

            confirmationIcon.innerHTML =
                '<i class="fa-solid fa-user-check" aria-hidden="true"></i>';

            confirmationSubmit.textContent = "Activate Account";
            confirmationSubmit.classList.remove("deactivate-confirm-button");
        } else {
            return;
        }

        confirmationModal.hidden = false;
        document.body.style.overflow = "hidden";

        confirmationSubmit.focus();
    }

    function closeConfirmationModal() {
        if (!confirmationModal) {
            return;
        }

        confirmationModal.hidden = true;
        document.body.style.overflow = "";

        if (currentActionButton) {
            currentActionButton.focus();
            currentActionButton = null;
        }
    }

    /* Open the confirmation modal */

    accountActionButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            openConfirmationModal(button);
        });
    });

    /* Close using the close button */

    if (confirmationClose) {
        confirmationClose.addEventListener("click", closeConfirmationModal);
    }

    /* Close using the cancel button */

    if (confirmationCancel) {
        confirmationCancel.addEventListener("click", closeConfirmationModal);
    }

    /* Close by clicking outside the modal */

    if (confirmationModal) {
        confirmationModal.addEventListener("click", function (event) {
            if (event.target === confirmationModal) {
                closeConfirmationModal();
            }
        });
    }

    /* Close using the Escape key */

    document.addEventListener("keydown", function (event) {
        if (
            event.key === "Escape" &&
            confirmationModal &&
            !confirmationModal.hidden
        ) {
            closeConfirmationModal();
        }
    });

    /* ACCOUNT STATUS FORM */

    if (accountStatusForm) {
        accountStatusForm.addEventListener("submit", function (event) {
            if (!accountActionInput.value) {
                event.preventDefault();
                closeConfirmationModal();
            }
        });
    }

    /* FEEDBACK NOTIFICATION*/

    const feedbackMessage = document.querySelector(".customer-feedback");

    if (feedbackMessage) {
        const feedbackClose = feedbackMessage.querySelector(".feedback-close");

        if (feedbackClose) {
            feedbackClose.addEventListener("click", function () {
                feedbackMessage.remove();
            });
        }
    }
});
