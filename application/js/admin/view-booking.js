document.addEventListener("DOMContentLoaded", function () {
    /* GET MODAL ELEMENTS */
    const modal = document.getElementById("booking-action-modal");
    const modalTitle = document.getElementById("booking-modal-title");
    const modalMessage = document.getElementById("booking-modal-message");
    const modalIcon = document.getElementById("booking-modal-icon");
    const actionInput = document.getElementById("booking-action-input");
    const actionForm = document.getElementById("booking-action-form");
    const reasonField = document.getElementById("booking-reason-field");
    const reasonInput = document.getElementById("booking-reason");
    const conditionField = document.getElementById("booking-condition-field");
    const conditionInput = document.getElementById("vehicle-condition");
    const confirmButton = document.getElementById("booking-modal-confirm");
    const closeButton = document.getElementById("booking-modal-close");
    const cancelButton = document.getElementById("booking-modal-cancel");
    const actionButtons = document.querySelectorAll(".booking-action-button");
    /* ACTION CONFIGURATION */
    const actionSettings = {
        approve: {
            title: "Approve Booking",
            message: "Are you sure you want to approve this booking? The booking status will change to confirmed.",
            icon: "fa-circle-check",
            iconColor: "approve",
            buttonText: "Approve Booking",
            buttonClass: "approve"
        },
        reject: {
            title: "Reject Booking",
            message: "Are you sure you want to reject this booking? Please provide a reason for rejection.",
            icon: "fa-circle-xmark",
            iconColor: "reject",
            buttonText: "Reject Booking",
            buttonClass: "reject"
        },
        cancel: {
            title: "Cancel Booking",
            message: "Are you sure you want to cancel this booking? This action cannot be undone.",
            icon: "fa-ban",
            iconColor: "cancel",
            buttonText: "Cancel Booking",
            buttonClass: "cancel"
        },
        complete: {
            title: "Complete Booking",
            message: "Confirm that the vehicle has been returned and inspected. Please record its condition.",
            icon: "fa-flag-checkered",
            iconColor: "complete",
            buttonText: "Mark as Completed",
            buttonClass: "complete"
        }
    };
    /* OPEN ACTION MODAL */
    function openModal(action) {
        const settings = actionSettings[action];
        if (!settings) {
            return;
        }
        // Set action information
        actionInput.value = action;
        modalTitle.textContent = settings.title;
        modalMessage.textContent = settings.message;
        confirmButton.textContent = settings.buttonText;
        // Update modal icon
        modalIcon.innerHTML = `
            <i class="fa-solid ${settings.icon}"></i>
        `;
        modalIcon.className = "booking-modal-icon";
        modalIcon.classList.add("modal-" + settings.iconColor);
        // Reset input fields
        reasonInput.value = "";
        conditionInput.value = "";
        // Hide both input sections initially
        reasonField.hidden = true;
        conditionField.hidden = true;
        reasonInput.required = false;
        conditionInput.required = false;
        // Show the required input for the selected action
        if (action === "reject" || action === "cancel") {
            reasonField.hidden = false;
            reasonInput.required = true;
            reasonInput.placeholder = action === "reject"
                ? "Enter the reason for rejecting this booking..."
                : "Enter the reason for cancelling this booking...";
        }
        if (action === "complete") {
            conditionField.hidden = false;
            conditionInput.required = true;
        }
        // Update confirmation button color
        confirmButton.className = "booking-modal-confirm";
        confirmButton.classList.add("modal-confirm-" + settings.buttonClass);
        // Display modal
        modal.hidden = false;
        document.body.style.overflow = "hidden";
        // Focus the appropriate input
        if (action === "reject" || action === "cancel") {
            reasonInput.focus();
        } else if (action === "complete") {
            conditionInput.focus();
        } else {
            confirmButton.focus();
        }
    }
    /* CLOSE ACTION MODAL */
    function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = "";
        actionInput.value = "";
        reasonInput.value = "";
        conditionInput.value = "";
        reasonField.hidden = true;
        conditionField.hidden = true;
        reasonInput.required = false;
        conditionInput.required = false;
    }
    /* ACTION BUTTON EVENTS */
    actionButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            const action = button.dataset.action;
            openModal(action);
        });
    });
    /* CLOSE BUTTON EVENTS */
    closeButton.addEventListener("click", closeModal);
    cancelButton.addEventListener("click", closeModal);
    /* CLOSE WITH ESCAPE KEY */
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !modal.hidden) {
            closeModal();
        }
    });
    /* FORM VALIDATION */
    actionForm.addEventListener("submit", function (event) {
        const action = actionInput.value;
        if (!actionSettings[action]) {
            event.preventDefault();
            return;
        }
        if (
            (action === "reject" || action === "cancel") &&
            reasonInput.value.trim() === ""
        ) {
            event.preventDefault();
            reasonInput.value = "";
            reasonInput.focus();
            return;
        }
        if (
            action === "complete" &&
            conditionInput.value.trim() === ""
        ) {
            event.preventDefault();
            conditionInput.value = "";
            conditionInput.focus();
            return;
        }
        // Prevent duplicate submissions
        confirmButton.disabled = true;
        confirmButton.textContent = "Processing...";
    });
});
