(function () {
    function initCarousel(root) {
        var track = root.querySelector('.dc-track');
        var prev = root.querySelector('.dc-prev');
        var next = root.querySelector('.dc-next');
        if (!track) { return; }

        function step() { return Math.max(track.clientWidth * 0.8, 180); }

        if (prev) { prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); }); }
        if (next) { next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); }); }

        // Drag-to-scroll dengan mouse (sentuh sudah menggeser native via overflow-x).
        var down = false, startX = 0, startScroll = 0, moved = false;

        function handlePointerMove(e) {
            if (down) {
                if (Math.abs(e.clientX - startX) > 3) {
                    moved = true;
                }
                track.scrollLeft = startScroll - (e.clientX - startX);
            }
        }

        function handlePointerUp() {
            if (down) {
                down = false;
                track.classList.remove('dc-dragging');
                window.removeEventListener('pointermove', handlePointerMove);
                window.removeEventListener('pointerup', handlePointerUp);
                window.removeEventListener('pointercancel', handlePointerUp);
            }
        }

        track.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'mouse') {
                down = true;
                startX = e.clientX;
                startScroll = track.scrollLeft;
                moved = false;
                track.classList.add('dc-dragging');
                window.addEventListener('pointermove', handlePointerMove);
                window.addEventListener('pointerup', handlePointerUp);
                window.addEventListener('pointercancel', handlePointerUp);
            }
        });

        track.addEventListener('click', function (e) {
            if (moved) {
                e.preventDefault();
                e.stopPropagation();
                moved = false;
            }
        }, true);

        function update() {
            if (!prev || !next) { return; }
            var atStart = track.scrollLeft <= 4;
            var atEnd = (track.scrollLeft + track.clientWidth) >= (track.scrollWidth - 4);
            // Tombol tetap terlihat di sisi; hanya diredupkan saat mentok.
            prev.style.opacity = atStart ? '0.35' : '1';
            next.style.opacity = atEnd ? '0.35' : '1';
        }
        track.addEventListener('scroll', update);
        window.addEventListener('resize', update);
        update();
    }

    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }
    ready(function () {
        var nodes = document.querySelectorAll('.dc-carousel');
        for (var i = 0; i < nodes.length; i++) { initCarousel(nodes[i]); }
    });
})();
