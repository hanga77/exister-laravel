// Liseuse des rapports : affiche chaque page du PDF dans un <canvas>, sans barre d'outils
// ni bouton de téléchargement, et fonctionne aussi sur les téléphones (qui, sans elle,
// téléchargeraient le PDF au lieu de l'afficher). Les pages ne sont dessinées qu'à
// l'approche de l'écran, pour ménager les connexions mobiles.
import * as pdfjsLib from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;

async function renderPage(page, canvas, width) {
    const ratio = window.devicePixelRatio || 1;
    const viewport = page.getViewport({ scale: (width / page.getViewport({ scale: 1 }).width) * ratio });

    canvas.width = Math.floor(viewport.width);
    canvas.height = Math.floor(viewport.height);

    await page.render({ canvas, viewport }).promise;
}

async function mountViewer(container) {
    const status = container.querySelector('[data-pdf-status]');
    const pages = container.querySelector('[data-pdf-pages]');

    try {
        const pdf = await pdfjsLib.getDocument({ url: container.dataset.src }).promise;
        const width = pages.clientWidth;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;

                observer.unobserve(entry.target);
                pdf.getPage(Number(entry.target.dataset.page))
                    .then((page) => renderPage(page, entry.target, width));
            });
        }, { rootMargin: '600px 0px' });

        for (let numero = 1; numero <= pdf.numPages; numero++) {
            const page = await pdf.getPage(numero);
            const base = page.getViewport({ scale: 1 });
            const canvas = document.createElement('canvas');

            canvas.dataset.page = numero;
            canvas.className = 'w-full rounded-lg bg-white shadow-sm';
            canvas.style.aspectRatio = `${base.width} / ${base.height}`;
            canvas.setAttribute('aria-label', `Page ${numero} sur ${pdf.numPages}`);
            canvas.addEventListener('contextmenu', (event) => event.preventDefault());

            pages.append(canvas);
            observer.observe(canvas);
        }

        status.textContent = `${pdf.numPages} page${pdf.numPages > 1 ? 's' : ''}`;
    } catch {
        status.textContent = "Impossible d'afficher ce rapport pour le moment. Réessayez plus tard.";
    }
}

document.querySelectorAll('[data-pdf-viewer]').forEach(mountViewer);
