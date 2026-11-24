document.addEventListener('DOMContentLoaded', function () {
    const grids = document.querySelectorAll('[data-masonry-products]');
    if (!grids.length) return;

    grids.forEach(function (grid) {
        const items = Array.from(grid.querySelectorAll('[data-masonry-item]'));

        if (!('IntersectionObserver' in window)) {
            items.forEach(function (item) {
                item.classList.add('is-visible');
            });
            return;
        }

        grid.classList.add('is-enhanced');
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -24px 0px'
        });

        items.forEach(function (item, index) {
            item.style.setProperty('--masonry-delay', Math.min(index, 8) * 55 + 'ms');
            observer.observe(item);
        });
    });
});
