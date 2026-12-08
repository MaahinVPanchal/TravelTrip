const form = document.getElementById('braintree-checkout');
const status = document.getElementById('checkout-status');
const cardButton = document.getElementById('pay-by-card');
const paypalButton = document.getElementById('pay-by-paypal');
let submitting = false;

function sendPayment(nonce) {
    form.elements.payment_nonce.value = nonce;
    status.textContent = 'Waiting for Braintree to confirm payment…';
    form.submit();
}

async function setupCard(client) {
    const fields = await window.braintree.hostedFields.create({
        client,
        fields: {
            number: { selector: '#card-number', placeholder: '4111 1111 1111 1111' },
            expirationDate: { selector: '#card-expiry', placeholder: 'MM/YY' },
            cvv: { selector: '#card-cvv', placeholder: '123' },
        },
    });
    status.textContent = '';
    cardButton.disabled = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submitting) return;
        submitting = true;
        cardButton.disabled = true;
        if (paypalButton) paypalButton.disabled = true;
        try {
            const { nonce } = await fields.tokenize();
            sendPayment(nonce);
        } catch {
            status.textContent = 'Check the test card number, expiry, and security code.';
            submitting = false;
            cardButton.disabled = false;
            if (paypalButton) paypalButton.disabled = false;
        }
    });
}

async function setupPaypal(client) {
    const feedback = document.getElementById('paypal-status');
    try {
        const paypal = await window.braintree.paypalCheckoutV6.create({ client });
        await paypal.loadPayPalSDK();
        const session = paypal.createOneTimePaymentSession({
            amount: form.dataset.amount,
            currency: form.dataset.currency,
            intent: 'capture',
            onApprove: async ({ payerId, orderId }) => {
                if (submitting) return;
                submitting = true;
                try {
                    const { nonce } = await paypal.tokenizePayment({ payerID: payerId, orderID: orderId });
                    sendPayment(nonce);
                } catch {
                    feedback.textContent = 'PayPal could not verify the payment method.';
                    submitting = false;
                }
            },
        });
        paypalButton.hidden = false;
        paypalButton.addEventListener('click', () => {
            if (submitting) return;
            Promise.resolve(session.start()).catch(() => {
                feedback.textContent = 'PayPal checkout could not be completed.';
            });
        });
    } catch {
        feedback.textContent = 'PayPal Sandbox is unavailable for this checkout.';
    }
}

async function setupCheckout() {
    try {
        const client = await window.braintree.client.create({ authorization: form.dataset.authorization });
        const card = setupCard(client).catch(() => {
            status.textContent = 'Braintree card fields could not load.';
        });
        await Promise.all([card, paypalButton ? setupPaypal(client) : null]);
    } catch {
        status.textContent = 'Braintree checkout could not load.';
    }
}

setupCheckout();
