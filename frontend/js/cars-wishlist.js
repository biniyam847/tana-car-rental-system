
document.addEventListener('DOMContentLoaded', function () {

    const wishlistForms = document.querySelectorAll('.wishlist-form');

    wishlistForms.forEach(function (form) {

        form.addEventListener('submit', async function (event) {

            event.preventDefault();

            const button = form.querySelector('.wishlist-btn');
            const icon = button.querySelector('i');

            // Prevent multiple clicks while processing
            if (button.disabled) {
                return;
            }

            button.disabled = true;

            try {

                // Send the form data to PHP
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                // Redirect guests to login
                if (response.status === 401) {
                    window.location.href = data.login_url;
                    return;
                }

                // Handle unsuccessful requests
                if (!response.ok || !data.success) {
                    alert(data.message || 'Something went wrong.');
                    return;
                }

                // Update the heart after PHP confirms success
                if (data.saved) {

                    button.classList.add('saved');

                    icon.classList.remove('fa-regular');
                    icon.classList.add('fa-solid');

                } else {

                    button.classList.remove('saved');

                    icon.classList.remove('fa-solid');
                    icon.classList.add('fa-regular');

                }

            } catch (error) {

                console.error('Wishlist error:', error);

                alert('Unable to update your wishlist. Please try again.');

            } finally {

                button.disabled = false;

            }

        });

    });

});
