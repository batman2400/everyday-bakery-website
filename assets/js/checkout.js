(function () {
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const cardFields = document.getElementById('card-payment-fields');
    const cardNumberInput = document.getElementById('card_number');
    const cardExpiryInput = document.getElementById('card_expiry');
    const cardBrandBadge = document.getElementById('card_brand_badge');

    if (!paymentRadios.length || !cardFields) {
        return;
    }

    const detectCardBrand = (digits) => {
        if (/^4/.test(digits)) {
            return 'Visa';
        }
        if (/^(5[1-5]|2[2-7])/.test(digits)) {
            return 'Mastercard';
        }
        if (/^3[47]/.test(digits)) {
            return 'Amex';
        }
        if (/^(6011|65|64[4-9])/.test(digits)) {
            return 'Discover';
        }
        return 'Card';
    };

    const formatCardNumber = (value) => {
        const digits = value.replace(/\D/g, '').slice(0, 19);
        const groups = digits.match(/.{1,4}/g) || [];
        return {
            digits,
            formatted: groups.join(' ')
        };
    };

    const formatExpiry = (value) => {
        const digits = value.replace(/\D/g, '').slice(0, 4);
        if (digits.length <= 2) {
            return digits;
        }
        return digits.slice(0, 2) + '/' + digits.slice(2);
    };

    const toggleCardFields = () => {
        const selected = document.querySelector('input[name="payment_method"]:checked');
        const isCard = selected && selected.value === 'card';
        cardFields.classList.toggle('hidden', !isCard);
        const inputs = cardFields.querySelectorAll('input');
        inputs.forEach((input) => {
            input.required = !!isCard;
        });
    };

    paymentRadios.forEach((radio) => {
        radio.addEventListener('change', toggleCardFields);
    });

    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', () => {
            const result = formatCardNumber(cardNumberInput.value);
            cardNumberInput.value = result.formatted;
            if (cardBrandBadge) {
                cardBrandBadge.textContent = detectCardBrand(result.digits);
            }
        });

        const seeded = formatCardNumber(cardNumberInput.value);
        cardNumberInput.value = seeded.formatted;
        if (cardBrandBadge) {
            cardBrandBadge.textContent = detectCardBrand(seeded.digits);
        }
    }

    if (cardExpiryInput) {
        cardExpiryInput.addEventListener('input', () => {
            cardExpiryInput.value = formatExpiry(cardExpiryInput.value);
        });
        cardExpiryInput.value = formatExpiry(cardExpiryInput.value);
    }

    toggleCardFields();
})();
