const carousel = document.getElementById('carouselExampleIndicators');
const current = carousel?.querySelector('.gallery-counter-current');

if (carousel && current) {
    carousel.addEventListener('slide.bs.carousel', (event) => {
        current.textContent = String(event.to + 1);
    });
}
