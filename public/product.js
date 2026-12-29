// Changes the colour of the big drawing when the customer picks a colour.
const drawing = document.querySelector('.photo-large .bag');

document.querySelectorAll('input[name="variant_id"]').forEach((option) => {
    option.addEventListener('change', () => {
        drawing.setAttribute('fill', option.dataset.hex);
    });
});
