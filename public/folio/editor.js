(() => {
    const workspace = document.getElementById('paper-workspace');
    const form = document.getElementById('paper-fields');
    const frame = document.getElementById('paper-canvas');
    const panel = document.getElementById('paper-panel');
    const settings = document.getElementById('paper-settings');
    const save = document.getElementById('paper-save');
    const notice = workspace.querySelector('.paper-notice');
    const help = notice.textContent;
    const field = name => form.elements.namedItem(name);
    let editing = true, dirty = false, revision = 0, scheduled, pending;
    panel.append(form.closest('.paper-editor'));
    document.body.append(workspace);
    document.body.classList.add('visual-open');
    workspace.hidden = false;
    const doc = frame.contentDocument;

    function status(message, error = false) {
        notice.textContent = message;
        notice.classList.toggle('error', error);
    }

    function drawer(open) {
        panel.hidden = !open;
        settings.setAttribute('aria-expanded', String(open));
    }

    function reveal(input) {
        if (!input) return;
        drawer(true);
        input.closest('details').open = true;
        input.focus({preventScroll:true});
        input.scrollIntoView({block:'center'});
    }

    function changed(refresh = false) {
        dirty = true;
        revision++;
        pending?.abort();
        clearTimeout(scheduled);
        status(workspace.dataset.unsaved);
        if (refresh) scheduled = setTimeout(render, 350);
    }

    // Keep the normal editor form as the only source of values sent to Laravel.
    const lists = new Map();

    function bind(node, name, index = null, part = null) {
        const input = field(name);
        if (!node || !input) return;
        node.dataset.edit = name;
        node.contentEditable = editing ? 'plaintext-only' : 'false';
        node.setAttribute('aria-label', input.closest('label').firstChild.textContent.trim());
        node.onkeydown = event => {
            if (event.key === 'Enter' && (index !== null || input.tagName === 'INPUT')) {
                event.preventDefault();
                node.blur();
            }
        };
        node.oninput = () => {
            const value = node.innerText.replace(/\r/g,'');
            if (index === null) {
                input.value = value;
                doc.querySelectorAll('[data-edit]').forEach(other => {
                    if (other !== node && other.dataset.edit === name) other.textContent = value;
                });
            } else {
                if (!lists.has(name)) lists.set(name, input.value.split(/\r?\n/).map(line => line.trim()).filter(Boolean));
                const lines = lists.get(name);
                if (part === null) lines[index] = value;
                else {
                    const pieces = (lines[index] || '').split('|');
                    pieces[part] = value;
                    lines[index] = pieces.map(piece => piece.trim()).join(' | ');
                }
                input.value = lines.join('\n');
            }
            changed();
        };
    }

    function decorate() {
        lists.clear();
        doc.querySelectorAll('.slide').forEach(slide => {
            const key = slide.dataset.section;
            const get = selector => slide.querySelector(selector);
            bind(get('header h2'), 'headings[' + key + ']');
            bind(get('.mast em'), 'headings[' + key + ']');
            bind(get('.mast h1 span'), key === 'cover' ? 'headings[title]' : 'headings[end]');
            bind(get('.mast strong'), 'content[name]');
            bind(get('.mast p'), 'content[role]');
            bind(get('.copy h3'), 'content[intro]');
            bind(get('.copy p'), 'content[bio]');
            bind(get('.offer p'), 'content[overview]');
            slide.querySelectorAll('.offer strong,ul li').forEach((el,i) => bind(el,'content['+key+']',i));
            slide.querySelectorAll('ol li').forEach((el,i) => {
                bind(el.querySelector('h3'),'content['+key+']',i,0);
                bind(el.querySelector('p'),'content['+key+']',i,1);
            });
            if (slide.dataset.project) {
                const prefix = 'cases['+slide.dataset.project+']';
                bind(get('.study>h3 span'),prefix+'[title]');
                slide.querySelectorAll('[data-field]').forEach(el => bind(el.querySelector('p'),prefix+'['+el.dataset.field+']'));
            }
            slide.querySelectorAll('[data-contact]').forEach(el => {
                const name = 'content['+el.dataset.contact+']';
                if (el.dataset.contact === 'website') el.textContent = field(name).value || field(name).placeholder;
                bind(el,name);
            });
            const photo = get('figure img');
            if (photo) photo.onclick = () => {
                if (!editing) return;
                const qr = form.querySelector('[name=profile_qr][type=checkbox]');
                if (key === 'contact' && qr?.checked) reveal(qr);
                else field(key).click();
            };
        });
    }

    async function submit(intent) {
        const data = new FormData(form);
        data.set('intent', intent);
        const response = await fetch(form.action, {
            method:'POST', body:data, headers:{Accept:'application/json'},
            signal:intent === 'preview' ? pending.signal : undefined,
        });
        if (!response.ok || response.redirected) {
            const result = await response.json().catch(() => ({}));
            const key = Object.keys(result.errors || {})[0];
            if (key) reveal(field(key.replace(/\.([^.]+)/g,'[$1]')));
            throw new Error(result.errors?.[key]?.[0] || workspace.dataset.error);
        }
        return response;
    }

    async function render() {
        clearTimeout(scheduled);
        pending?.abort();
        pending = new AbortController();
        const version = revision;
        const controller = pending;
        try {
            const response = await submit('preview');
            const html = await response.text();
            if (version !== revision || controller.signal.aborted) return;
            const result = new DOMParser().parseFromString(html, 'text/html');
            const main = result.querySelector('main.paper');
            if (!main) throw new Error(workspace.dataset.error);
            if (!doc.querySelector('link')) {
                doc.head.append(result.querySelector('link[rel=stylesheet]'));
                const style = doc.createElement('style');
                style.textContent = 'html.editing [data-edit]{cursor:text;outline-offset:4px} html.editing [data-edit]:hover,html.editing figure img:hover{outline:2px dashed #7563ee} html.editing [data-edit]:focus{outline:2px solid #7563ee} html.editing [data-edit]:empty:after{content:attr(aria-label);opacity:.45} html.editing figure img{cursor:pointer} html.editing figure{z-index:0} html.editing header,html.editing .folio{z-index:1;pointer-events:none} html.editing header>*,html.editing .folio{pointer-events:auto}';
                doc.head.append(style);
            }
            const top = frame.contentWindow.scrollY;
            doc.documentElement.lang = result.documentElement.lang;
            doc.body.replaceChildren(main);
            doc.documentElement.classList.toggle('editing',editing);
            if (editing) decorate();
            frame.contentWindow.scrollTo({top,behavior:'instant'});
            status(dirty ? workspace.dataset.unsaved : editing ? help : workspace.querySelector('[data-mode=preview]').textContent);
        } catch (error) {
            if (error.name !== 'AbortError') {
                mode(true);
                status(error.message,true);
            }
        }
    }

    doc.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link) return;
        event.preventDefault();
        const href = link.getAttribute('href');
        if (href.startsWith('#')) doc.getElementById(href.slice(1))?.scrollIntoView();
        else if (!editing) window.open(link.href,'_blank','noopener,noreferrer');
    });

    function mode(edit) {
        editing = edit;
        workspace.querySelectorAll('[data-mode]').forEach(tab => tab.setAttribute('aria-pressed',String((tab.dataset.mode==='edit')===editing)));
        if (!editing) drawer(false);
        settings.hidden = !editing;
    }
    workspace.querySelectorAll('[data-mode]').forEach(button => button.onclick = () => {
        mode(button.dataset.mode === 'edit');
        render();
    });
    settings.onclick = () => drawer(panel.hidden);
    // Reuse the local thumbnail while the server renders the full draft.
    form.addEventListener('change', event => {
        const slot = event.target.closest('[data-photo]');
        if (!slot) return;
        const figure = doc.querySelector('.slide[data-section="' + slot.dataset.photo + '"] figure');
        const image = slot.querySelector('.crop-frame img');
        if (!figure || figure.classList.contains('profile-qr') || !image) return;
        figure.className = 'image-' + slot.querySelector('select').value;
        figure.querySelector('img').src = image.src;
    });
    form.addEventListener('input', () => changed(true));
    form.addEventListener('invalid', event => reveal(event.target), true);
    form.onsubmit = async event => {
        event.preventDefault();
        clearTimeout(scheduled);
        pending?.abort();
        const version = revision;
        save.disabled = true;
        try {
            const result = await (await submit('save')).json();
            if (version === revision) {
                dirty = false;
                await render();
                if (version === revision) status(result.message);
            }
        } catch (error) {
            status(error.message,true);
        } finally {
            save.disabled = false;
        }
    };
    window.addEventListener('beforeunload',event=>{
        if (dirty) { event.preventDefault(); event.returnValue = ''; }
    });
    render();
})();
