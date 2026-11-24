document.addEventListener('DOMContentLoaded', function () {
    const gooeyNav = document.querySelector('.gooey-nav');
    if (!gooeyNav) return;

    const pill = gooeyNav.querySelector('.gooey-nav__pill');
    const links = Array.from(gooeyNav.querySelectorAll('.gooey-nav__link'));
    const activeLink = links.find(function (link) {
        return link.classList.contains('active');
    }) || links[0];
    let currentPillLink = activeLink;

    function movePillTo(link) {
        if (!pill || !link) return;

        const navRect = gooeyNav.getBoundingClientRect();
        const linkRect = link.getBoundingClientRect();
        if (!navRect.width || !linkRect.width) return;

        pill.style.width = linkRect.width + 'px';
        pill.style.transform = 'translateX(' + (linkRect.left - navRect.left - 4) + 'px)';
        pill.style.opacity = '1';
        links.forEach(function (item) {
            item.classList.toggle('is-pill-active', item === link);
        });
        gooeyNav.classList.add('has-pill');
        currentPillLink = link;
    }

    links.forEach(function (link) {
        link.addEventListener('pointerenter', function () {
            movePillTo(link);
        });
        link.addEventListener('focus', function () {
            movePillTo(link);
        });
    });

    gooeyNav.addEventListener('pointerleave', function () {
        movePillTo(activeLink);
    });

    gooeyNav.addEventListener('focusout', function (event) {
        if (!gooeyNav.contains(event.relatedTarget)) {
            movePillTo(activeLink);
        }
    });

    if (activeLink) {
        requestAnimationFrame(function () {
            movePillTo(activeLink);
        });
    }

    window.addEventListener('resize', function () {
        movePillTo(currentPillLink);
    });
});
