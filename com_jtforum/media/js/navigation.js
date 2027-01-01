// A native disclosure keeps the menu operable when scripting is unavailable.
for (const drawer of document.querySelectorAll('.jtforum-frontend .jtforum-drawer')) {
    const narrow = matchMedia('(max-width: 991.98px)');
    const summary = drawer.querySelector('summary');
    const key = () => 'jtforum.drawer.' + (narrow.matches ? 'mobile' : 'desktop');
    const restore = (element, name, initial) => {
        try {
            const value = localStorage.getItem(name);
            element.open = value === null ? initial : value === 'true';
        } catch {
            element.open = initial;
        }
    };
    const remember = (element, name) => {
        try {
            localStorage.setItem(name, String(element.open));
        } catch {
            // Private browsing may restrict storage. Native controls still work.
        }
    };
    const resize = () => {
        if (drawer.contains(document.activeElement)) {
            summary.focus();
        }
        restore(drawer, key(), !narrow.matches);
    };
    drawer.addEventListener('toggle', () => remember(drawer, key()));
    drawer.querySelectorAll('.jtforum-navigation-group').forEach((group, index) => {
        const name = 'jtforum.group.' + index;
        restore(group, name, group.open);
        group.addEventListener('toggle', () => remember(group, name));
    });
    resize();
    narrow.addEventListener('change', resize);
    drawer.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer.open) {
            drawer.open = false;
            summary.focus();
        }
    });
}

// Count a visible first page. Reading must still work if reporting is unavailable.
const impression = document.querySelector('.jtforum-frontend .jtforum-impression');
if (impression) {
    const report = () => {
        if (document.visibilityState !== 'visible') {
            return;
        }
        document.removeEventListener('visibilitychange', report);
        fetch(impression.action, {
            method: 'POST',
            mode: 'same-origin',
            body: new FormData(impression),
        }).catch(() => {});
    };
    document.addEventListener('visibilitychange', report);
    report();
}

for (const thread of document.querySelectorAll('.jtforum-frontend .jtforum-thread')) {
    const contents = thread.querySelector('.jtforum-contents');
    if (contents) {
        const headings = thread.querySelectorAll('#jtforum-post-0 .jtforum-message :is(h2,h3,h4,h5,h6)');
        for (const [index, heading] of headings.entries()) {
            const title = heading.textContent.trim();
            if (!title) {
                continue;
            }
            heading.id = 'jtforum-heading-' + index;
            heading.tabIndex = -1;
            const link = document.createElement('a');
            link.href = '#' + heading.id;
            link.textContent = title;
            contents.querySelector('nav').append(link);
            contents.hidden = false;
        }
    }
    const position = thread.querySelector('.jtforum-position');
    if (position) {
        const posts = [...thread.querySelectorAll('.jtforum-post[data-position]')];
        let pending = false;
        const update = () => {
            pending = false;
            const current = posts.findLast(post => post.getBoundingClientRect().top <= innerHeight * 0.4) || posts[0];
            if (current && position.querySelector('strong').textContent !== current.dataset.position) {
                position.querySelector('strong').textContent = current.dataset.position;
                position.querySelector('progress').value = Number(current.dataset.position);
            }
        };
        const schedule = () => {
            if (!pending) {
                pending = true;
                requestAnimationFrame(update);
            }
        };
        addEventListener('scroll', schedule, { passive: true });
        addEventListener('resize', schedule);
        update();
    }

}

// Follow explicit template changes first and OS preferences otherwise.
for (const forum of document.querySelectorAll('.jtforum-frontend[data-appearance="auto"]')) {
    const media = matchMedia('(prefers-color-scheme: dark)');
    const apply = () => {
        const theme = forum.parentElement.closest('[data-bs-theme]')?.dataset.bsTheme;
        forum.dataset.bsTheme = ['light', 'dark'].includes(theme) ? theme : (media.matches ? 'dark' : 'light');
    };
    apply();
    media.addEventListener('change', apply);
    const observer = new MutationObserver(apply);
    for (let parent = forum.parentElement; parent; parent = parent.parentElement) {
        observer.observe(parent, { attributes: true, attributeFilter: ['data-bs-theme'] });
    }
}

for (const thread of document.querySelectorAll('.jtforum-discussions')) {
    for (const quote of thread.querySelectorAll('.jtforum-message > blockquote')) {
        if (quote.scrollHeight < 220) continue;
        const toggle = document.createElement('button');
        toggle.className = 'btn btn-sm btn-link jt-quote-toggle';
        toggle.type = 'button';
        const display = expanded => {
            quote.classList.toggle('jt-folded', !expanded);
            toggle.textContent = expanded ? thread.dataset.fold : thread.dataset.expand;
            toggle.setAttribute('aria-expanded', String(expanded));
        };
        display(false);
        toggle.addEventListener('click', () => display(quote.classList.contains('jt-folded')));
        quote.addEventListener('focusin', () => display(true));
        quote.after(toggle);
    }
    const button = thread.querySelector('.jt-preview');
    const field = thread.querySelector('textarea[name="jform[body]"]');
    if (button && field) {
        const output = thread.querySelector('.jt-preview-body');
        button.hidden = false;
        button.addEventListener('click', () => {
            const editor = window.tinymce?.get(field.id);
            output.textContent = editor && !editor.isHidden() ? editor.getContent({format: 'text'}) : field.value;
            output.hidden = !output.hidden;
            button.setAttribute('aria-expanded', String(!output.hidden));
        });
    }
}
const compose = document.querySelector('[data-jt-compose]');
const panel = document.getElementById('jtforum-editor');
if (compose && panel) {
    panel.querySelector('summary').classList.add('visually-hidden-focusable');
    compose.addEventListener('click', event => {
        event.preventDefault();
        panel.scrollIntoView();
        panel.open = true;
        panel.querySelector('input[name="jform[title]"]')?.focus();
    });
}

// Keep profile links usable on touch screens and without scripts.
let closeMemberPreview;
let updateMemberPreview;
document.querySelectorAll('.jt-member-preview').forEach((box, index) => {
    const link = box.parentElement.querySelector('.jt-member-name');
    if (!link) return;
    box.id = 'jt-member-preview-' + index;
    box.setAttribute('role', 'tooltip');
    // Keep viewport coordinates independent of template containers and transforms.
    const topLayer = typeof box.showPopover === 'function';
    if (topLayer) box.setAttribute('popover', 'manual');
    else document.body.append(box);
    let timer;
    let frame;
    const hide = () => {
        clearTimeout(timer);
        cancelAnimationFrame(frame);
        if (topLayer && !box.hidden) box.hidePopover();
        box.hidden = true;
        link.removeAttribute('aria-describedby');
        if (closeMemberPreview === hide) closeMemberPreview = null;
    };
    const place = () => {
        const rect = link.getBoundingClientRect();
        const height = document.documentElement.clientHeight;
        const width = document.documentElement.clientWidth;
        if (!link.isConnected || rect.bottom <= 0 || rect.top >= height || !rect.width) {
            hide();
            return;
        }
        const gap = 8;
        const below = height - rect.bottom - 2 * gap;
        const above = rect.top - 2 * gap;
        const size = box.getBoundingClientRect();
        const top = below >= size.height || below >= above
            ? rect.bottom + gap : rect.top - gap - size.height;
        const left = Math.max(gap, Math.min(rect.left, width - size.width - gap));
        box.style.setProperty('--jt-preview-x', Math.round(left) + 'px');
        box.style.setProperty('--jt-preview-y', Math.round(Math.max(gap, Math.min(top, height - size.height - gap))) + 'px');
    };
    const update = () => {
        cancelAnimationFrame(frame);
        if (!box.hidden) frame = requestAnimationFrame(place);
    };
    const show = () => {
        clearTimeout(timer);
        if (!box.hidden) return;
        closeMemberPreview?.();
        closeMemberPreview = hide;
        updateMemberPreview = update;
        box.hidden = false;
        if (topLayer) box.showPopover();
        link.setAttribute('aria-describedby', box.id);
        place();
    };
    const leave = () => {
        clearTimeout(timer);
        if (!link.matches(':focus-visible')) timer = setTimeout(hide, 160);
    };
    link.addEventListener('pointerenter', e => {
        if (e.pointerType !== 'mouse') return;
        clearTimeout(timer);
        timer = setTimeout(show, 180);
    });
    link.addEventListener('pointerleave', leave);
    box.addEventListener('pointerenter', () => clearTimeout(timer));
    box.addEventListener('pointerleave', leave);
    link.addEventListener('focus', () => { if (link.matches(':focus-visible')) show(); });
    link.addEventListener('blur', hide);

});
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMemberPreview?.(); });
const repositionMember = () => {
    if (closeMemberPreview) updateMemberPreview();
};
window.addEventListener('resize', repositionMember);
window.addEventListener('scroll', repositionMember, {capture:true, passive:true});

document.querySelectorAll('.jt-share').forEach(root => {
    const menu = root.querySelector('details');
    const popup = root.querySelector('.jt-share-popup');
    const position = () => {
        if (!menu?.open) return;
        const box = root.getBoundingClientRect();
        popup.style.left = Math.min(0, innerWidth - box.left - popup.offsetWidth - 18) + 'px';
        const above = box.top > innerHeight - box.bottom && innerHeight - box.bottom < 390;
        popup.style.top = above ? 'auto' : 'calc(100% + 6px)';
        popup.style.bottom = above ? 'calc(100% + 6px)' : 'auto';
        popup.style.maxHeight = Math.max(100, (above ? box.top : innerHeight - box.bottom) - 20) + 'px';
    };
    if (menu) {
        menu.addEventListener('toggle', position);
        window.addEventListener('resize', position);
        document.addEventListener('click', e => { if (!root.contains(e.target)) menu.open = false; });
        root.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        });
        root.addEventListener('focusout', e => {
            if (e.relatedTarget && !root.contains(e.relatedTarget)) menu.open = false;
        });
    }
    const status = root.querySelector('[role=status]');
    const url = root.dataset.url;
    root.querySelectorAll('[data-share]').forEach(button => {
        const native = button.dataset.share === 'native';
        if (native && !navigator.share) return;
        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                if (native) return await navigator.share({url, title: document.title});
                await navigator.clipboard.writeText(url);
                status.textContent = root.dataset.success;
                setTimeout(() => {status.textContent = '';}, 2500);
            } catch (error) {
                if (error.name !== 'AbortError') window.prompt(native ? root.dataset.error : button.title, url);
            }
        });
    });
    if (!root.querySelector('a,button:not([hidden])')) root.hidden = true;
});

for (const hub of document.querySelectorAll('.jt-hub')) {
    const close = (except) => {
        for (const menu of hub.querySelectorAll('details[open]')) {
            if (!menu.contains(except)) menu.open = false;
        }
    };
    document.addEventListener('click', event => close(event.target));
    document.addEventListener('focusin', event => close(event.target));
    hub.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            hub.querySelector('details[open] summary')?.focus();
            close(null);
        }
    });
    if (hub.dataset.refresh) {
        let pending = false;
        setInterval(async () => {
            if (document.hidden || pending || hub.querySelector('details[open]')) return;
            pending = true;
            try {
                const response = await fetch(hub.dataset.refresh, {cache:'no-store',mode:'same-origin'});
                if (!response.ok) return;
                const template = document.createElement('template');
                template.innerHTML = await response.text();
                const next = template.content.querySelector('.jt-hub');
                if (next?.dataset.owner !== hub.dataset.owner || hub.querySelector('details[open]')) return;
                for (const selector of ['[data-pm]', '[data-count]', '[data-feed]']) {
                    const updated = next.querySelector(selector);
                    if (updated) hub.querySelector(selector)?.replaceWith(updated);
                }
            } catch { /* Keep the last successful snapshot. */ }
            finally { pending = false; }
        }, 60000);
    }
}
const editMember = () => {
    const editor = document.querySelector('.jtforum-frontend details#edit');
    if (editor && location.hash === '#edit') editor.open = true;
};
editMember();
window.addEventListener('hashchange',editMember);

for (const hub of document.querySelectorAll('.jt-hub')) {
    const place = () => {
        const panel = hub.querySelector('details[open] .jt-hub-panel');
        if (!panel) return;
        const rect = hub.getBoundingClientRect();
        const below = window.innerHeight - rect.bottom - 16;
        const above = rect.top - 16;
        const flip = below < panel.scrollHeight && above > below;
        panel.classList.toggle('jt-above',flip);
        panel.style.setProperty('--jt-space',Math.max(80,flip ? above : below)+'px');
    };
    for (const item of hub.querySelectorAll('details')) item.addEventListener('toggle',place);
    window.addEventListener('resize',place);
    window.addEventListener('scroll',place,{passive:true});
}

// Another tab may have signed out or switched accounts. Never replace a stale
// token with one belonging to a new session. Joomla validates the original POST.
const memberBar = document.querySelector('.jt-hub[data-forum-home]');
if (memberBar) {
    const home = memberBar.dataset.forumHome;
    const logoutForms = document.querySelectorAll('form.jt-signout, form.mod-login-logout');
    let checking = false;
    for (const form of logoutForms) {
        if (form.method !== 'post' || form.elements.namedItem('task')?.value !== 'user.logout') continue;
        let verified = false;
        form.addEventListener('submit', async event => {
            if (event.defaultPrevented || verified) return;
            event.preventDefault();
            if (checking) return;
            checking = true;
            try {
                const response = await fetch(home, {
                    mode: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(4000)
                });
                if (response.ok) {
                    const template = document.createElement('template');
                    template.innerHTML = await response.text();
                    const current = template.content.querySelector('.jt-hub');
                    const token = current?.dataset.sessionToken;
                    if (current?.dataset.owner !== memberBar.dataset.owner ||
                        !token || token !== memberBar.dataset.sessionToken || !form.elements.namedItem(token)) {
                        location.replace(home);
                        return;
                    }
                }
            } catch {
                // If offline or preflight is unsupported, retain the normal Joomla flow.
            }
            checking = false;
            verified = true;
            try {
                form.requestSubmit(event.submitter || undefined);
            } finally {
                verified = false;
            }
        });
    }
}
