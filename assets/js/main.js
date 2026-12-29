// view-hub/assets/js/main.js

document.addEventListener('DOMContentLoaded', () => {
    initMobileDrawer();
    initWatchPageControls();
    initVideoPlayer();
});

function initMobileDrawer() {
    const toggleBtn = document.getElementById('mobileNavToggle');
    const searchTrigger = document.getElementById('mobileSearchToggle');
    const searchInput = document.getElementById('mobileSearchInput');
    const drawer = document.getElementById('mobileDrawer');
    if (!toggleBtn || !drawer) return;

    const iconOpen = toggleBtn.querySelector('.menu-icon-open');
    const iconClose = toggleBtn.querySelector('.menu-icon-close');

    const setDrawerState = (open) => {
        drawer.classList.toggle('open', open);
        toggleBtn.setAttribute('aria-expanded', String(open));
        if (iconOpen && iconClose) {
            iconOpen.hidden = open;
            iconClose.hidden = !open;
        }
    };

    toggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        setDrawerState(!drawer.classList.contains('open'));
    });

    if (searchTrigger) {
        searchTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            setDrawerState(true);
            if (searchInput) {
                setTimeout(() => searchInput.focus(), 40);
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (
            drawer.classList.contains('open') &&
            !drawer.contains(e.target) &&
            !toggleBtn.contains(e.target) &&
            (!searchTrigger || !searchTrigger.contains(e.target))
        ) {
            setDrawerState(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && drawer.classList.contains('open')) {
            setDrawerState(false);
            toggleBtn.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 768 && drawer.classList.contains('open')) {
            setDrawerState(false);
        }
    });
}

function initWatchPageControls() {
    // Theater Mode (desktop)
    const theaterBtn = document.getElementById('theaterToggleBtn');
    const watchLayout = document.getElementById('watchLayout');

    if (theaterBtn && watchLayout) {
        if (localStorage.getItem('vh_theater_mode') === '1' && window.innerWidth > 768) {
            watchLayout.classList.add('theater-mode');
            theaterBtn.setAttribute('aria-pressed', 'true');
            theaterBtn.textContent = 'Default View';
        }

        theaterBtn.addEventListener('click', () => {
            const isTheater = watchLayout.classList.toggle('theater-mode');
            theaterBtn.setAttribute('aria-pressed', String(isTheater));
            theaterBtn.textContent = isTheater ? 'Default View' : 'Theater Mode';
            localStorage.setItem('vh_theater_mode', isTheater ? '1' : '0');
        });
    }

    // Native Web Share / Clipboard Share
    const shareBtn = document.getElementById('shareVideoBtn');
    if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
            const url = window.location.href;
            const title = shareBtn.dataset.title || document.title;

            if (navigator.share) {
                try {
                    await navigator.share({ title, url });
                    return;
                } catch {
                    // Fallback to clipboard if user cancels or browser rejects
                }
            }

            try {
                await navigator.clipboard.writeText(url);
                const original = shareBtn.textContent;
                shareBtn.textContent = '✓ Link Copied';
                setTimeout(() => {
                    shareBtn.textContent = original;
                }, 2000);
            } catch {
                window.prompt('Copy video link:', url);
            }
        });
    }

    // Description expand / collapse
    const descContent = document.getElementById('watchDescContent');
    const descToggle = document.getElementById('descToggleBtn');
    if (descContent && descToggle) {
        if (descContent.scrollHeight > 120) {
            descContent.classList.add('is-collapsed');
            descToggle.hidden = false;

            descToggle.addEventListener('click', () => {
                const collapsed = descContent.classList.toggle('is-collapsed');
                descToggle.textContent = collapsed ? 'Show more' : 'Show less';
                descToggle.setAttribute('aria-expanded', String(!collapsed));
            });
        }
    }
}

function initVideoPlayer() {
    const videoEl = document.getElementById('html5VideoPlayer');
    const errorOverlay = document.getElementById('playerErrorOverlay');
    const retryBtn = document.getElementById('playerRetryBtn');
    if (!videoEl) return;

    const src = videoEl.dataset.src || '';
    const isHls = /\.m3u8(\?.*)?$/i.test(src);

    const showError = () => {
        if (errorOverlay) errorOverlay.hidden = false;
    };

    const hideError = () => {
        if (errorOverlay) errorOverlay.hidden = true;
    };

    videoEl.addEventListener('playing', hideError);
    videoEl.addEventListener('loadeddata', hideError);
    videoEl.addEventListener('error', showError);

    const sourceEl = videoEl.querySelector('source');
    if (sourceEl) {
        sourceEl.addEventListener('error', showError);
    }

    // Load HLS.js dynamically for browsers without native HLS support (Chrome, Firefox, Edge, Android)
    const attachHls = () => {
        if (!isHls || !src) return;
        if (videoEl.canPlayType('application/vnd.apple.mpegurl')) {
            videoEl.src = src;
            return;
        }

        const bootHls = () => {
            if (window.Hls && window.Hls.isSupported()) {
                const hls = new window.Hls({ enableWorker: true });
                hls.loadSource(src);
                hls.attachMedia(videoEl);
                hls.on(window.Hls.Events.ERROR, (_, data) => {
                    if (data.fatal) showError();
                });
            } else {
                showError();
            }
        };

        if (window.Hls) {
            bootHls();
        } else {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js';
            script.async = true;
            script.onload = bootHls;
            script.onerror = showError;
            document.head.appendChild(script);
        }
    };

    if (isHls) {
        attachHls();
    }

    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            hideError();
            if (isHls) {
                attachHls();
            } else {
                videoEl.load();
                videoEl.play().catch(() => {});
            }
        });
    }
}
