// Heritage: the chronology dial tracks scroll progress and shows the current chapter.
(function () {
    var page = document.getElementById('hrPage');
    if (!page) return;

    var chron = page.querySelector('.hr-chron');
    var dial = document.getElementById('hrDial');
    if (!chron || !dial) return;

    var arc = dial.querySelector('.hr-dial-arc');
    var hand = dial.querySelector('.hr-dial-hand');
    var reads = Array.prototype.slice.call(dial.querySelectorAll('[data-read]'));
    var chapters = Array.prototype.slice.call(chron.querySelectorAll('[data-chapter]'));
    var active = 0;
    var queued = false;

    function setActive(index) {
        if (index === active) return;
        active = index;
        reads.forEach(function (read, i) {
            read.classList.toggle('is-on', i === index);
        });
    }

    function update() {
        queued = false;
        var vh = window.innerHeight || 1;
        var box = chron.getBoundingClientRect();
        var p = Math.max(0, Math.min(1, (vh * 0.5 - box.top) / box.height));

        arc.style.strokeDashoffset = String(100 - p * 100);
        hand.style.transform = 'rotate(' + (p * 360).toFixed(2) + 'deg)';

        var index = 0;
        chapters.forEach(function (chapter, i) {
            if (chapter.getBoundingClientRect().top < vh * 0.55) index = i;
        });
        setActive(index);
    }

    function queue() {
        if (queued) return;
        queued = true;
        window.requestAnimationFrame(update);
    }

    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    update();
})();
