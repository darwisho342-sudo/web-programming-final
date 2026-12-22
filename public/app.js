/* Remember the editor scroll position across form submissions. */
const scrollStorageKey = 'course-commons-scroll-position';
const editorUrl = window.location.pathname + window.location.search;
const staysInEditor = new Set(['save-course', 'upload', 'material-preview', 'material-remove']);

try {
    const saved = JSON.parse(sessionStorage.getItem(scrollStorageKey));
    sessionStorage.removeItem(scrollStorageKey);
    if (!window.location.hash && saved?.url === editorUrl && Number.isFinite(saved.y) && saved.y >= 0) {
        window.requestAnimationFrame(() => window.scrollTo(0, saved.y));
    }
} catch {
    // Scroll restoration is optional when the browser restricts session storage.
}

/* Update the description character count as the user types. */
const description = document.querySelector('#course-description');
const descriptionCount = document.querySelector('#description-count');

if (description && descriptionCount) {
    const updateCount = () => {
        descriptionCount.textContent = description.value.length + ' / ' + description.maxLength + ' characters';
    };
    updateCount();
    descriptionCount.hidden = false;
    description.addEventListener('input', updateCount);
}

/* Show a message when the selected file exceeds the upload limit. */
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

/* Ask for confirmation before removing a listing or material. */
const confirmationMessages = new Map([
    ['archive', 'Remove this listing?'],
    ['material-remove', 'Remove this material from the course?'],
]);

document.addEventListener('submit', (event) => {
    const action = event.target.querySelector('input[name="action"]')?.value;
    const message = confirmationMessages.get(action);
    if (message && !window.confirm(message)) {
        event.preventDefault();
        return;
    }
    if (event.defaultPrevented || !description || !staysInEditor.has(action)) {
        return;
    }
    try {
        sessionStorage.setItem(scrollStorageKey, JSON.stringify({url: editorUrl, y: window.scrollY}));
    } catch {
        // The form can still submit if the browser restricts session storage.
    }
});
