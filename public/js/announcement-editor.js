(() => {
    const form = document.querySelector('[data-announcement-form]');
    const source = form.elements.message;
    const formatting = form.elements.formatting;
    const font = form.elements.font;
    const editor = form.querySelector('[data-announcement-editor]');
    const content = form.querySelector('[data-announcement-content]');
    const count = form.querySelector('#announcement-count');
    const buttons = [...form.querySelectorAll('[data-format]')];
    const limit = source.maxLength;
    let savedSelection;

    function appendText(run) {
        let node = document.createTextNode(run.text);
        for (const [active, tag] of [[run.italic, 'em'], [run.bold, 'strong']]) {
            if (active) {
                const wrapper = document.createElement(tag);
                wrapper.append(node);
                node = wrapper;
            }
        }
        content.append(node);
    }

    const initial = JSON.parse(formatting.value);
    if (initial.length) initial.forEach(appendText);
    else content.textContent = source.value;

    function readContent() {
        const runs = [];
        function append(text, bold, italic) {
            if (!text) return;
            const last = runs.at(-1);
            if (last && last.bold === bold && last.italic === italic) last.text += text;
            else runs.push({text, bold, italic});
        }
        function visit(node, bold = false, italic = false) {
            if (node.nodeType === Node.TEXT_NODE) {
                append(node.data.replaceAll('\u00a0', ' '), bold, italic);
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            if (node.tagName === 'BR') {
                if (node.nextSibling || node !== node.parentElement.firstChild) append('\n', bold, italic);
                return;
            }
            const block = node.matches('div, p');
            if (block && node !== content && runs.length && !runs.at(-1).text.endsWith('\n')) append('\n', false, false);
            const weight = node.style.fontWeight;
            const isBold = bold || node.matches('b, strong') || weight === 'bold' || Number(weight) >= 600;
            const isItalic = italic || node.matches('i, em') || node.style.fontStyle === 'italic';
            for (const child of node.childNodes) visit(child, isBold, isItalic);
            if (block && node !== content && node.nextSibling && !runs.at(-1)?.text.endsWith('\n')) append('\n', false, false);
        }
        visit(content);
        return runs;
    }

    function sync() {
        const runs = readContent();
        source.value = runs.map(run => run.text).join('');
        formatting.value = JSON.stringify(runs.some(run => run.bold || run.italic) ? runs : []);
        const length = Array.from(source.value).length;
        count.textContent = `${length} / ${limit}`;
        content.setAttribute('aria-invalid', String(length > limit));
    }

    function rememberSelection() {
        const selection = document.getSelection();
        if (!selection.rangeCount || !content.contains(selection.getRangeAt(0).commonAncestorContainer)) return;
        savedSelection = selection.getRangeAt(0).cloneRange();
        for (const button of buttons) {
            button.setAttribute('aria-pressed', String(document.queryCommandState(button.dataset.format)));
        }
    }

    function format(command) {
        content.focus();
        if (savedSelection && content.contains(savedSelection.commonAncestorContainer)) {
            const selection = document.getSelection();
            selection.removeAllRanges();
            selection.addRange(savedSelection);
        }
        document.execCommand(command);
        rememberSelection();
        sync();
        source.dispatchEvent(new Event('input', {bubbles: true}));
    }

    for (const button of buttons) {
        button.addEventListener('mousedown', event => event.preventDefault());
        button.addEventListener('click', () => format(button.dataset.format));
    }
    content.addEventListener('keydown', event => {
        const key = event.key.toLowerCase();
        if ((event.ctrlKey || event.metaKey) && !event.altKey && ['b', 'i'].includes(key)) {
            event.preventDefault();
            rememberSelection();
            format(key === 'b' ? 'bold' : 'italic');
        }
    });
    content.addEventListener('paste', event => {
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
    });
    content.addEventListener('drop', event => event.preventDefault());
    content.addEventListener('input', sync);
    document.addEventListener('selectionchange', rememberSelection);
    const setFont = () => { content.dataset.announcementFont = font.value; };
    font.addEventListener('change', setFont);
    form.addEventListener('submit', event => {
        sync();
        const length = Array.from(source.value).length;
        if (source.value.trim() && length <= limit) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        count.textContent = `Wpisz treść od 1 do ${limit} znaków.`;
        content.setAttribute('aria-invalid', 'true');
        content.focus();
    });

    setFont();
    sync();
    source.required = false;
    source.hidden = true;
    editor.hidden = false;
})();
