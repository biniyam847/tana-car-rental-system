
const faqTriggers = document.querySelectorAll('.faq-trigger');

faqTriggers.forEach(function (trigger) {

    trigger.addEventListener('click', function () {

        const faqItem = trigger.parentElement;
        const panel = faqItem.querySelector('.faq-panel');
        const icon = trigger.querySelector('.faq-icon');

        const isOpen = !panel.classList.contains('hidden');

        if (isOpen) {

            panel.classList.add('hidden');
            faqItem.classList.remove('active');

            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');

        } else {

            panel.classList.remove('hidden');
            faqItem.classList.add('active');

            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');

        }

    });

});


const contactForm = document.getElementById('contact-form');

const errorAlert = document.getElementById('contact-error-alert');

const errorText = document.getElementById('contact-error-text');

const successAlert = document.getElementById('contact-success-alert');


if (contactForm) {

    contactForm.addEventListener('submit', function (event) {

        const fullName = document.getElementById('contact-fullname').value.trim();

        const email = document.getElementById('contact-email').value.trim();

        const message = document.getElementById('contact-message').value.trim();

        const subject = document.getElementById('contact-subject').value;

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (
            !fullName ||
            !emailPattern.test(email) ||
            !subject ||
            !message
        ) {

            event.preventDefault();

            successAlert.classList.add('hidden');

            errorText.textContent =
                'Please provide your full name, a valid email address, subject, and message.';

            errorAlert.classList.remove('hidden');

            return;

        }
    });

}
