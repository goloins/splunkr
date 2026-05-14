/*
    vibe.js - client-side voting and UI interactions for splunkr.
    
    Adapted from the original 2006-era Digg AJAX voting pattern (xmlhttp.js, hover.js).
    All identifiers and strings are splunkr-specific.
*/

/* ---- colour arrays for vibe animations ---- */
/* flash shades: warm yellow → deep gold (for new/voted item highlight) */
var VibeColorFlash = {
    1: '#F8F2C6',
    2: '#F5E280',
    3: '#F0CC30',
    4: '#E8B800',
    5: '#D0A000',
    6: '#A88000',
    7: '#806000'
};

/* spy shades: white → steel blue-gray (for live spy ticker flashes) */
var VibeColorSpy = {
    1: '#FFFFFF',
    2: '#F1F3F5',
    3: '#EBEEF1',
    4: '#DEE2E7',
    5: '#CCD5DB',
    6: '#BCC7CF',
    7: '#ACB9C4'
};

var _vibeTimers = {};

function _vibeClearTimer(id) {
    if (_vibeTimers[id]) {
        clearTimeout(_vibeTimers[id]);
        delete _vibeTimers[id];
    }
}

/* Flash the vibe-count badge on a story card (warm gold highlight). */
function vibeFlash(id, step) {
    var el = document.getElementById('main' + id);
    if (!el) return;
    step = step || 1;
    if (step <= 7) {
        el.style.backgroundColor = VibeColorFlash[step];
        _vibeTimers[id] = setTimeout(function () { vibeFlash(id, step + 1); }, 80);
    } else {
        el.style.backgroundColor = '';
        _vibeClearTimer(id);
    }
}

/* Flash a spy-ticker entry (gray fade-in, used for live tickers). */
function vibeSpy(id, step) {
    var el = document.getElementById('main' + id);
    if (!el) return;
    step = step || 7;
    if (step >= 1) {
        el.style.backgroundColor = VibeColorSpy[step];
        _vibeTimers[id] = setTimeout(function () { vibeSpy(id, step - 1); }, 100);
    } else {
        el.style.backgroundColor = 'transparent';
        _vibeClearTimer(id);
    }
}

/* Briefly fade the count number out then back in to signal an update. */
function _fadeCount(id, dir, cb) {
    var el = document.getElementById('vibes-strong-' + id);
    if (!el) { if (cb) cb(); return; }
    var opacity = dir === 'out' ? 1 : 0;
    var target  = dir === 'out' ? 0 : 1;
    var step    = dir === 'out' ? -0.1 : 0.1;
    (function tick() {
        opacity += step;
        el.style.opacity = Math.max(0, Math.min(1, opacity));
        if ((step < 0 && opacity > target) || (step > 0 && opacity < target)) {
            setTimeout(tick, 30);
        } else {
            el.style.opacity = target;
            if (cb) cb();
        }
    })();
}

/*
    vibeUp(id, shade)
    Called from the "vibe it" link on each story card.
    POSTs to /vote/{id} and updates the count inline.
    Falls back to a full-page redirect if fetch is unavailable.
    
    `shade` is the current shade class (1-5) used to pick the highlight tone.
*/
function vibeUp(id, shade) {
    var linkEl  = document.getElementById('diglink' + id);
    var countEl = document.getElementById('vibes-strong-' + id);
    var formEl  = document.getElementById('vibeform' + id);
    var anchorEl = linkEl ? linkEl.querySelector('a') : null;
    var voteUrl = '';

    if (formEl && formEl.action) {
        voteUrl = formEl.action;
    } else if (anchorEl && anchorEl.href) {
        voteUrl = anchorEl.href;
    } else {
        voteUrl = '/vote/' + encodeURIComponent(id);
    }

    if (!window.fetch) {
        // no-JS fallback: submit the hidden form if present
        if (formEl) formEl.submit();
        return;
    }

    // grab CSRF token from the hidden meta tag
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // disable the link to prevent double-taps
    if (linkEl) {
        var anchor = linkEl.querySelector('a');
        if (anchor) {
            anchor.onclick = function () { return false; };
            anchor.textContent = '...';
        }
    }

    fetch(voteUrl, {
        method:  'POST',
        headers: {
            'Content-Type':     'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'csrf_token=' + encodeURIComponent(csrfToken)
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.ok) {
            _fadeCount(id, 'out', function () {
                if (countEl) countEl.textContent = data.votes;
                _fadeCount(id, 'in', function () {
                    vibeFlash(id, shade || 1);
                });
            });
            // swap "vibe it" for "vibed!"
            if (linkEl) {
                var a = linkEl.querySelector('a');
                if (a) {
                    a.classList.add('already-vibed');
                    a.textContent = 'vibed!';
                    a.onclick = function () {
                        alreadyVibed();
                        return false;
                    };
                }
            }
        } else if (data.redirect) {
            window.location.href = data.redirect;
        } else {
            // re-enable the link on error
            if (linkEl) {
                var a = linkEl.querySelector('a');
                if (a) {
                    a.onclick = null;
                    a.textContent = 'vibe it';
                }
            }
            if (data.error === 'already_vibed') {
                alreadyVibed();
            } else {
                alert(data.error || 'something went wrong, try again.');
            }
        }
    })
    .catch(function () {
        // network error — fall back to redirect
        window.location.href = voteUrl;
    });
}

function alreadyVibed() {
    alert('you have already vibed this story!');
}

/* ---- dropdown hover (sidebar nav) ---- */
/* Adapted from hover.js — no Digg-specific identifiers remain. */
(function () {
    function sfHoverInit() {
        var nav = document.getElementById('sidebar');
        if (!nav) return;
        var lis = nav.getElementsByTagName('LI');
        for (var i = 0; i < lis.length; i++) {
            lis[i].onmouseover = function () { this.className += ' sfhover'; };
            lis[i].onmouseout  = function () {
                this.className = this.className.replace(/ sfhover\b/, '');
            };
        }
    }
    if (window.addEventListener) {
        window.addEventListener('load', sfHoverInit, false);
    } else if (window.attachEvent) {
        window.attachEvent('onload', sfHoverInit);
    }
})();

/* ---- label placeholder behaviour (adapted from label.js) ---- */
/*
    Emulates placeholder text for browsers that don't support it natively.
    Hides the <label class="inside"> over its input and clears/restores the
    value on focus/blur.
*/
(function () {
    function labelsInit() {
        if (!document.getElementById || !document.styleSheets) return;
        var labels = document.getElementsByTagName('label');
        for (var i = 0; i < labels.length; i++) {
            if (labels[i].className === 'inside') {
                labelSetup(labels[i]);
            }
        }
    }

    function labelSetup(label) {
        var el = document.getElementById(label.htmlFor);
        if (!el) return;
        var type = (el.nodeName === 'TEXTAREA') ? 'textarea' : el.getAttribute('type');
        if (type !== 'text' && type !== 'textarea' && type !== 'search') return;

        el._labelText = label.firstChild ? label.firstChild.nodeValue : '';
        label.style.display = 'none'; // we handle the hint ourselves

        // use native placeholder if supported
        if ('placeholder' in el) {
            el.setAttribute('placeholder', el._labelText);
            return;
        }

        el.value = el._labelText;
        el.addEventListener('focus', function () {
            if (el.value === el._labelText) el.value = '';
        });
        el.addEventListener('blur', function () {
            if (el.value === '') el.value = el._labelText;
        });
    }

    if (window.addEventListener) {
        window.addEventListener('load', labelsInit, false);
    }
})();
