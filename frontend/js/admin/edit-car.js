
document.addEventListener("DOMContentLoaded", function () {

    const editCarForm = document.getElementById("edit-car-form");

    const currentCarImage = document.getElementById("current-car-image");
    const removeCurrentImageButton = document.getElementById("remove-current-image");
    const removeCurrentImageInput = document.getElementById("remove-current-image-input");

    const imageUploadArea = document.getElementById("edit-car-image-upload-area");
    const carImageInput = document.getElementById("car_image");

    const uploadContent = document.getElementById("edit-car-upload-content");
    const browseImageButton = document.getElementById("browse-edit-car-image");

    const newImagePreview = document.getElementById("edit-car-new-image-preview");
    const newImageElement = document.getElementById("edit-car-new-image");
    const removeNewImageButton = document.getElementById("remove-new-car-image");

    const MAX_FILE_SIZE = 5 * 1024 * 1024;

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    let previewImageUrl = null;
    browseImageButton.addEventListener("click", function () {

        carImageInput.click();

    });

    imageUploadArea.addEventListener("click", function (event) {

        if (
            event.target.closest("button") ||
            event.target.closest("input")
        ) {
            return;
        }

        carImageInput.click();

    });

    function restoreCurrentImage() {

        removeCurrentImageInput.value = "0";

        if (currentCarImage && currentCarImage.querySelector("img")) {
            currentCarImage.hidden = false;
        }

    }



    removeCurrentImageButton.addEventListener("click", function () {

        const confirmRemoval = confirm(
            "Are you sure you want to remove the current vehicle image?"
        );

        if (!confirmRemoval) {
            return;
        }

        currentCarImage.hidden = true;

        removeCurrentImageInput.value = "1";

    });

    /* =========================================
       DISPLAY IMAGE PREVIEW
    ========================================= */

    function displayNewImage(file) {

        if (!file) {
            return;
        }

        /* Validate file type */

        if (!allowedTypes.includes(file.type)) {

            alert("Only JPG, PNG, and WebP images are allowed.");

            carImageInput.value = "";

            return;
        }

        /* Validate file size */

        if (file.size > MAX_FILE_SIZE) {

            alert("Vehicle image must not exceed 5 MB.");

            carImageInput.value = "";

            return;
        }

        /* Restore current image if it was marked for removal */

        restoreCurrentImage();

        /* Release previous preview URL */

        if (previewImageUrl) {

            URL.revokeObjectURL(previewImageUrl);

        }

        /* Create new preview URL */

        previewImageUrl = URL.createObjectURL(file);

        newImageElement.src = previewImageUrl;

        /* Update upload area */

        uploadContent.hidden = true;

        newImagePreview.hidden = false;

    }
    carImageInput.addEventListener("change", function () {

        const selectedFile = this.files[0];

        if (selectedFile) {

            displayNewImage(selectedFile);

        }

    });
    removeNewImageButton.addEventListener("click", function () {

        carImageInput.value = "";

        newImagePreview.hidden = true;

        uploadContent.hidden = false;

        newImageElement.src = "";

        if (previewImageUrl) {

            URL.revokeObjectURL(previewImageUrl);

            previewImageUrl = null;

        }

    });

    ["dragenter", "dragover", "dragleave", "drop"].forEach(function (eventName) {

        imageUploadArea.addEventListener(eventName, function (event) {

            event.preventDefault();

            event.stopPropagation();

        });

    });

    ["dragenter", "dragover"].forEach(function (eventName) {

        imageUploadArea.addEventListener(eventName, function () {

            imageUploadArea.classList.add("drag-over");

        });

    });


    ["dragleave", "drop"].forEach(function (eventName) {

        imageUploadArea.addEventListener(eventName, function () {

            imageUploadArea.classList.remove("drag-over");

        });

    });


    imageUploadArea.addEventListener("drop", function (event) {

        const files = event.dataTransfer.files;

        if (!files.length) {
            return;
        }

        const droppedFile = files[0];

    

        const dataTransfer = new DataTransfer();

        dataTransfer.items.add(droppedFile);

        carImageInput.files = dataTransfer.files;

        displayNewImage(droppedFile);

    });


    editCarForm.addEventListener("submit", function (event) {

        const selectedFile = carImageInput.files[0];

        if (selectedFile) {

            if (!allowedTypes.includes(selectedFile.type)) {

                event.preventDefault();

                alert("Please select a valid JPG, PNG, or WebP image.");

                return;
            }

            if (selectedFile.size > MAX_FILE_SIZE) {

                event.preventDefault();

                alert("Vehicle image must not exceed 5 MB.");

                return;
            }

        }

        if (
            removeCurrentImageInput.value === "1" &&
            selectedFile
        ) {

            event.preventDefault();

            alert(
                "Choose either to remove the current image or upload a replacement."
            );

        }

    });
    window.addEventListener("beforeunload", function () {

        if (previewImageUrl) {

            URL.revokeObjectURL(previewImageUrl);

        }

    });

});
