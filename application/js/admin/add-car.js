
document.addEventListener("DOMContentLoaded", function () {

    const addCarForm = document.getElementById("add-car-form");

    const imageInput = document.getElementById("car_image");
    const uploadArea = document.getElementById("car-image-upload-area");
    const uploadContent = document.getElementById("car-image-upload-content");

    const imagePreview = document.getElementById("car-image-preview");
    const previewImage = document.getElementById("car-image-preview-img");

    const browseButton = document.getElementById("browse-image-button");
    const removeButton = document.getElementById("remove-car-image");

    if (!addCarForm) {
        return;
    }

    let currentImageUrl = null;

    function validateImage(file) {

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        const maximumSize = 5 * 1024 * 1024; // 5 MB

        if (!file) {
            return false;
        }

        if (!allowedTypes.includes(file.type)) {
            alert("Please select a JPG, PNG, or WebP image.");
            return false;
        }

        if (file.size > maximumSize) {
            alert("Image size must not exceed 5 MB.");
            return false;
        }

        return true;
    }


    function displayImage(file) {

        if (!validateImage(file)) {
            imageInput.value = "";
            return;
        }

        // Remove the previous preview URL.
        if (currentImageUrl) {
            URL.revokeObjectURL(currentImageUrl);
        }

        // Create a temporary URL for preview.
        currentImageUrl = URL.createObjectURL(file);

        previewImage.src = currentImageUrl;

        // Show preview and hide upload instructions.
        uploadContent.hidden = true;
        imagePreview.hidden = false;
    }


    if (browseButton) {

        browseButton.addEventListener("click", function (event) {

            event.preventDefault();

            imageInput.click();

        });

    }


    imageInput.addEventListener("change", function () {

        const selectedFile = imageInput.files[0];

        if (selectedFile) {
            displayImage(selectedFile);
        }

    });



    if (uploadArea) {

        // Prevent browser default behavior.
        ["dragenter", "dragover", "dragleave", "drop"].forEach(function (eventName) {

            uploadArea.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();
            });

        });


        // Highlight upload area while dragging.
        ["dragenter", "dragover"].forEach(function (eventName) {

            uploadArea.addEventListener(eventName, function () {
                uploadArea.classList.add("drag-over");
            });

        });


        // Remove highlight when dragging ends.
        ["dragleave", "drop"].forEach(function (eventName) {

            uploadArea.addEventListener(eventName, function () {
                uploadArea.classList.remove("drag-over");
            });

        });


        // Handle dropped image.
        uploadArea.addEventListener("drop", function (event) {

            const droppedFiles = event.dataTransfer.files;

            if (droppedFiles.length === 0) {
                return;
            }

            const selectedFile = droppedFiles[0];

            // Assign dropped file to the input.
            const dataTransfer = new DataTransfer();

            dataTransfer.items.add(selectedFile);

            imageInput.files = dataTransfer.files;

            displayImage(selectedFile);

        });

    }

    if (removeButton) {

        removeButton.addEventListener("click", function () {

            // Clear selected file.
            imageInput.value = "";

            // Remove preview image.
            previewImage.src = "";

            // Release temporary URL.
            if (currentImageUrl) {
                URL.revokeObjectURL(currentImageUrl);
                currentImageUrl = null;
            }

            // Restore upload area.
            imagePreview.hidden = true;
            uploadContent.hidden = false;

        });

    }

    addCarForm.addEventListener("submit", function (event) {

        // Use browser's built-in form validation.
        if (!addCarForm.checkValidity()) {

            event.preventDefault();

            addCarForm.reportValidity();

            return;
        }

        // Validate image again before submission.
        if (imageInput.files.length > 0) {

            const selectedFile = imageInput.files[0];

            if (!validateImage(selectedFile)) {

                event.preventDefault();

                return;
            }

        }

        // Prevent accidental multiple submissions.
        const submitButton = addCarForm.querySelector(
            'button[type="submit"]'
        );

        if (submitButton) {

            submitButton.disabled = true;

            submitButton.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Saving Car...';

        }

    });

    window.addEventListener("beforeunload", function () {

        if (currentImageUrl) {
            URL.revokeObjectURL(currentImageUrl);
            currentImageUrl = null;
        }

    });

});
