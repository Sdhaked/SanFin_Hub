(() => {
    'use strict';

    const otpForm = document.querySelector('[data-otp-form]');

    if (otpForm) {
        const otpValue = otpForm.querySelector('[data-otp-value]');
        const digits = Array.from(otpForm.querySelectorAll('[data-otp-digit]'));

        const syncOtp = () => {
            otpValue.value = digits.map((input) => input.value).join('');
        };

        const clearOtpValidity = () => {
            digits.forEach((input) => input.setCustomValidity(''));
        };

        const fillOtp = (value, startIndex = 0) => {
            const numbers = String(value).replace(/\D/g, '').slice(0, digits.length - startIndex);

            numbers.split('').forEach((number, offset) => {
                digits[startIndex + offset].value = number;
            });

            clearOtpValidity();
            syncOtp();
            const nextIndex = Math.min(startIndex + numbers.length, digits.length - 1);
            digits[nextIndex]?.focus();
        };

        if (/^\d{6}$/.test(otpValue.value)) {
            fillOtp(otpValue.value);
        }

        digits.forEach((input, index) => {
            input.addEventListener('input', () => {
                const cleaned = input.value.replace(/\D/g, '');

                if (cleaned.length > 1) {
                    input.value = '';
                    fillOtp(cleaned, index);
                    return;
                }

                input.value = cleaned;
                clearOtpValidity();
                syncOtp();

                if (cleaned && index < digits.length - 1) {
                    digits[index + 1].focus();
                }
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Backspace' && !input.value && index > 0) {
                    digits[index - 1].focus();
                }

                if (event.key === 'ArrowLeft' && index > 0) {
                    event.preventDefault();
                    digits[index - 1].focus();
                }

                if (event.key === 'ArrowRight' && index < digits.length - 1) {
                    event.preventDefault();
                    digits[index + 1].focus();
                }
            });

            input.addEventListener('paste', (event) => {
                const pasted = event.clipboardData?.getData('text') ?? '';

                if (/\d/.test(pasted)) {
                    event.preventDefault();
                    fillOtp(pasted, index);
                }
            });
        });

        otpForm.addEventListener('submit', (event) => {
            clearOtpValidity();
            syncOtp();

            if (!/^\d{6}$/.test(otpValue.value)) {
                event.preventDefault();
                digits[0].setCustomValidity('Please enter the complete 6-digit code.');
                digits[0].reportValidity();
                digits.find((input) => !input.value)?.focus();
            }
        });
    }

    const resendButton = document.querySelector('[data-resend-button]');

    if (resendButton) {
        const timer = resendButton.querySelector('[data-resend-timer]');
        let remaining = Number.parseInt(resendButton.dataset.cooldown ?? '0', 10);

        const renderCooldown = () => {
            resendButton.disabled = remaining > 0;
            timer.textContent = remaining > 0 ? `in 00:${String(remaining).padStart(2, '0')}` : '';

            if (remaining > 0) {
                remaining -= 1;
                window.setTimeout(renderCooldown, 1000);
            }
        };

        renderCooldown();
    }

    document.querySelectorAll('[data-auth-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || !form.checkValidity()) {
                return;
            }

            const button = form.querySelector('[data-submit-button], button[type="submit"]');

            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }
        });
    });
})();
