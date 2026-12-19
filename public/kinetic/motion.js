const film = document.querySelector('#intro-film');
const toggle = document.querySelector('.toggle');
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
film.controls = false;
toggle.hidden = false;
function updateButton() {
    toggle.textContent = film.paused ? '▶ ' + toggle.dataset.play : 'Ⅱ ' + toggle.dataset.pause;
}
film.addEventListener('play', updateButton);
film.addEventListener('pause', updateButton);
toggle.addEventListener('click', () => film.paused ? film.play().catch(updateButton) : film.pause());
if (!reduced.matches) film.play().catch(updateButton);
reduced.addEventListener('change', () => { if (reduced.matches) film.pause(); });

const projects = document.querySelector('.projects');
if (projects) {
    const switcher = document.querySelector('.switcher');
    switcher.hidden = false;
    switcher.querySelectorAll('button').forEach(button => button.onclick = () => {
        projects.classList.toggle('list', button.dataset.mode === 'list');
        switcher.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b === button));
    });

    const dialog = document.querySelector('dialog');
    dialog.querySelector('.close').onclick = () => dialog.close();
    dialog.onclick = event => {
        if (event.target === dialog) dialog.close();
    };
    document.querySelectorAll('.open').forEach(button => button.onclick = () => {
        const card = button.closest('article');
        dialog.querySelector('img').src = card.querySelector('img').src;
        dialog.querySelector('h2').textContent = card.querySelector('.title').textContent;
        dialog.querySelector('p').textContent = card.querySelector('p')?.textContent ?? '';
        const link = dialog.querySelector('a');
        const url = card.querySelector('a')?.href;
        link.hidden = !url;
        if (url) link.href = url;
        dialog.showModal();
    });

    if (!reduced.matches && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('arrive');
                observer.unobserve(entry.target);
            });
        });
        document.querySelectorAll('article').forEach(article => observer.observe(article));
    }
}
