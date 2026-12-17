const description = document.querySelector('#course-description');
const descriptionCount = document.querySelector('#description-count');
const scrollStorageKey = 'course-commons-scroll-position';

const savedScrollPosition = sessionStorage.getItem(scrollStorageKey);
if (savedScrollPosition !== null) {
    sessionStorage.removeItem(scrollStorageKey);
    window.requestAnimationFrame(() => window.scrollTo(0, Number(savedScrollPosition)));
}

if (description && descriptionCount) {
    const updateCount = () => {
        descriptionCount.textContent = description.value.length + ' / ' + description.maxLength + ' characters';
    };
    updateCount();
    descriptionCount.hidden = false;
    description.addEventListener('input', updateCount);
}

const material = document.querySelector('input[name="material"]');

if (material) {
    const uploadLimit = 10 * 1024 * 1024;
    material.addEventListener('change', () => {
        const file = material.files[0];
        const tooLarge = file && file.size > uploadLimit;
        material.setCustomValidity(tooLarge ? 'Choose a file that is 10 MB or smaller.' : '');
        if (tooLarge) {
            material.reportValidity();
        }
    });
}

const confirmationMessages = new Map([
    ['archive', 'Remove this listing?'],
    ['material-remove', 'Remove this material from the course?'],
]);

document.addEventListener('submit', (event) => {
    const action = event.target.querySelector('input[name="action"]');
    const message = action && confirmationMessages.get(action.value);
    if (message && !window.confirm(message)) {
        event.preventDefault();
        return;
    }
    sessionStorage.setItem(scrollStorageKey, String(window.scrollY));
});

