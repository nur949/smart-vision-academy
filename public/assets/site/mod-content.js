document.addEventListener('alpine:init', () => {
    // Exam calendar: month grid or list. The choice is remembered per browser.
    Alpine.data('examCal', () => ({
        view: 'grid',
        init() {
            let saved = null;
            try { saved = localStorage.getItem('examcal-view'); } catch (e) { saved = null; }
            if (saved === 'grid' || saved === 'list') {
                this.view = saved;
            } else if (window.matchMedia && window.matchMedia('(max-width: 640px)').matches) {
                this.view = 'list';
            }
        },
        get isGrid() { return this.view === 'grid'; },
        get isList() { return this.view === 'list'; },
        get gridClass() { return this.view === 'grid' ? 'is-active' : ''; },
        get listClass() { return this.view === 'list' ? 'is-active' : ''; },
        remember() {
            try { localStorage.setItem('examcal-view', this.view); } catch (e) { /* storage blocked: view still switches */ }
        },
        showGrid() { this.view = 'grid'; this.remember(); },
        showList() { this.view = 'list'; this.remember(); },
    }));

    // YouTube lite embed: the iframe (and YouTube's scripts) load only after a click.
    Alpine.data('ytLite', () => ({
        playing: false,
        videoId: '',
        init() {
            const id = this.$root.dataset.id || '';
            this.videoId = /^[A-Za-z0-9_-]{11}$/.test(id) ? id : '';
        },
        get idle() { return !this.playing; },
        get src() { return this.videoId ? 'https://www.youtube-nocookie.com/embed/' + this.videoId + '?autoplay=1&rel=0' : ''; },
        play() { if (this.videoId) { this.playing = true; } },
    }));
});
