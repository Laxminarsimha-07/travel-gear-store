// Opens Razorpay Checkout. The result is sent to our server, which checks
// the signature. This script never decides that a payment succeeded.
const form = document.getElementById('pay-form');

form.addEventListener('submit', (event) => {
    if (form.razorpay_signature.value) {
        return; // payment finished, let the form go to the server
    }
    event.preventDefault();

    new Razorpay({
        key: form.dataset.key,
        order_id: form.dataset.order,
        amount: form.dataset.amount,
        currency: 'INR',
        name: 'Mini Travel Store',
        handler(result) {
            form.razorpay_payment_id.value = result.razorpay_payment_id;
            form.razorpay_signature.value = result.razorpay_signature;
            form.requestSubmit();
        },
    }).open();
});
