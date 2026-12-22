import { Modal } from 'bootstrap';

const LIGHTBOX_ID = 'app-lightbox';

/**
 * @returns {HTMLElement}
 */
function getLightboxElement() {
    let element = document.getElementById(LIGHTBOX_ID);

    if (element) {
        return element;
    }

    element = document.createElement('div');
    element.id = LIGHTBOX_ID;
    element.className = 'modal fade ekko-lightbox';
    element.tabIndex = -1;
    element.setAttribute('aria-hidden', 'true');
    element.innerHTML = `
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-header border-0">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center position-relative p-0">
                    <img class="img-fluid ekko-lightbox-image" alt="">
                    <div class="ekko-lightbox-nav-overlay">
                        <a href="#" class="ekko-lightbox-prev" aria-label="Previous"><span>&#10094;</span></a>
                        <a href="#" class="ekko-lightbox-next" aria-label="Next"><span>&#10095;</span></a>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(element);

    return element;
}

/**
 * @param {HTMLElement} trigger
 * @returns {HTMLElement[]}
 */
function getGalleryItems(trigger) {
    const gallery = trigger.getAttribute('data-gallery');

    if (!gallery) {
        return [trigger];
    }

    return Array.from(
        document.querySelectorAll(
            `[data-toggle="lightbox"][data-gallery="${gallery}"]`
        )
    );
}

document.body.addEventListener('click', (event) => {
    const trigger =
        event.target instanceof Element
            ? event.target.closest('[data-toggle="lightbox"]')
            : null;

    if (!trigger) {
        return;
    }

    event.preventDefault();

    const items = getGalleryItems(trigger);
    let index = Math.max(0, items.indexOf(trigger));
    const lightbox = getLightboxElement();
    const image = lightbox.querySelector('.ekko-lightbox-image');
    const prev = lightbox.querySelector('.ekko-lightbox-prev');
    const next = lightbox.querySelector('.ekko-lightbox-next');
    const modal = Modal.getOrCreateInstance(lightbox);

    const render = () => {
        const current = items[index];
        image.src = current.getAttribute('href');
        image.alt =
            current.querySelector('img')?.getAttribute('alt') || '';
        prev.classList.toggle('disabled', items.length < 2);
        next.classList.toggle('disabled', items.length < 2);
    };

    prev.onclick = (navEvent) => {
        navEvent.preventDefault();
        index = (index - 1 + items.length) % items.length;
        render();
    };

    next.onclick = (navEvent) => {
        navEvent.preventDefault();
        index = (index + 1) % items.length;
        render();
    };

    render();
    modal.show();
});
