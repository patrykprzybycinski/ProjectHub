(() => {
    const editor = document.querySelector('[data-workspace-editor]');
    const discard = document.querySelector('[data-editor-discard]');
    if (!editor || !discard || typeof editor.showModal !== 'function') {
        return;
    }

    const form = editor.querySelector('form');
    const cancelLinks = editor.querySelectorAll('[data-editor-cancel]');
    const leaveButton = discard.querySelector('[data-editor-leave]');
    const readValues = () => JSON.stringify([...new FormData(form)]);
    const initialValues = readValues();
    const hasUnsavedValues = () => editor.hasAttribute('data-editor-unsaved') || readValues() !== initialValues;
    let leaveUrl = cancelLinks[0].href;

    function warnBeforeUnload(event) {
        if (hasUnsavedValues()) {
            event.preventDefault();
            event.returnValue = true;
        }
    }

    function updateUnloadWarning() {
        if (hasUnsavedValues()) {
            window.addEventListener('beforeunload', warnBeforeUnload);
        } else {
            window.removeEventListener('beforeunload', warnBeforeUnload);
        }
    }

    function leave() {
        window.removeEventListener('beforeunload', warnBeforeUnload);
        window.location.replace(leaveUrl);
    }

    function requestClose(url) {
        leaveUrl = url;
        if (hasUnsavedValues()) {
            if (!discard.open) {
                discard.showModal();
            }
        } else {
            leave();
        }
    }

    for (const link of cancelLinks) {
        link.addEventListener('click', event => {
            event.preventDefault();
            requestClose(link.href);
        });
    }
    editor.addEventListener('cancel', event => {
        event.preventDefault();
        requestClose(cancelLinks[0].href);
    });
    leaveButton.addEventListener('click', leave);
    form.addEventListener('input', updateUnloadWarning);
    form.addEventListener('change', updateUnloadWarning);
    form.addEventListener('submit', () => window.removeEventListener('beforeunload', warnBeforeUnload));
    window.addEventListener('pageshow', updateUnloadWarning);
    updateUnloadWarning();

    editor.removeAttribute('open');
    editor.showModal();
})();
