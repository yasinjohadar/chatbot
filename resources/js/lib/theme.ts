/**
 * Port of the Valex template behaviour (custom.js theme toggle, custom-switcher.min.js
 * and defaultmenu.min.js sidebar toggle). Same <html> attributes and localStorage keys,
 * so public/assets/js/main.js restores the saved options on every load exactly as before.
 */

const html = document.documentElement;
const ls = {
    get: (k: string) => {
        try {
            return localStorage.getItem(k);
        } catch {
            return null;
        }
    },
    set: (k: string, v: string) => {
        try {
            localStorage.setItem(k, v);
        } catch {}
    },
    del: (...keys: string[]) => {
        try {
            keys.forEach((k) => localStorage.removeItem(k));
        } catch {}
    },
};
const attr = (name: string, value?: string | null) => (value == null ? html.removeAttribute(name) : html.setAttribute(name, value));
const BG_VARS = ['--body-bg-rgb', '--body-bg-rgb2', '--light-rgb', '--form-control-bg', '--input-border'];
const clearBgVars = () => BG_VARS.forEach((v) => html.style.removeProperty(v));

/* ---------------------------------------------------------------- light / dark */

function setMode(mode: 'light' | 'dark') {
    attr('data-theme-mode', mode);
    attr('data-header-styles', mode);
    attr('data-menu-styles', mode);
    if (!ls.get('primaryRGB')) html.setAttribute('style', '');
    clearBgVars();
    if (mode === 'dark') {
        ls.set('valexdarktheme', 'true');
        ls.set('valexMenu', 'dark');
        ls.set('valexHeader', 'dark');
        ls.del('valexlighttheme', 'bodyBgRGB', 'bodylightRGB', 'valexbgColor', 'valexHeaderbg', 'valexbgwhite', 'valexMenubg');
    } else {
        ls.set('valexHeader', 'light');
        ls.del('valexdarktheme', 'valexMenu', 'bodyBgRGB', 'bodylightRGB', 'valexbgColor', 'valexHeaderbg', 'valexbgwhite', 'valexMenubg');
    }
    syncSwitcher();
}

/** Header moon/sun button. */
export const toggleTheme = () => setMode(html.getAttribute('data-theme-mode') === 'dark' ? 'light' : 'dark');

/* ---------------------------------------------------------------- sidebar toggle */

const isMobile = () => window.innerWidth < 992;

/** data-toggled value used by each sidebar style when collapsed on desktop. */
const CLOSED_STATE: Record<string, string> = {
    closed: 'close-menu-close',
    overlay: 'icon-overlay-close',
    icontext: 'icon-text-close',
    detached: 'detached-close',
    doublemenu: 'double-menu-close',
    'menu-click': 'menu-click-closed',
    'menu-hover': 'menu-hover-closed',
    'icon-click': 'icon-click-closed',
    'icon-hover': 'icon-hover-closed',
};

const sidebarStyle = () => html.getAttribute('data-nav-style') || html.getAttribute('data-vertical-style') || 'overlay';

export function toggleSidebar() {
    const current = html.getAttribute('data-toggled');
    if (isMobile()) {
        attr('data-toggled', current === 'open' ? 'close' : 'open');
        return;
    }
    if (html.getAttribute('data-nav-layout') === 'horizontal') return;
    const closed = CLOSED_STATE[sidebarStyle()];
    if (!closed) return attr('data-toggled', null);
    if (sidebarStyle() === 'doublemenu') return attr('data-toggled', current === 'double-menu-open' ? 'double-menu-close' : 'double-menu-open');
    attr('data-toggled', current === closed ? null : closed);
}

export const closeMobileSidebar = () => isMobile() && attr('data-toggled', 'close');

/** Hover / click expansion of a collapsed sidebar (mouseEntered, icontextOpen in defaultmenu). */
export function sidebarPointer(event: 'enter' | 'leave' | 'click') {
    const toggled = html.getAttribute('data-toggled');
    if (event === 'click' && toggled === 'icon-text-close') attr('data-icon-text', 'open');
    if (toggled === 'icon-overlay-close' || toggled === 'detached-close') attr('data-icon-overlay', event === 'enter' ? 'open' : null);
}

export const closeIconText = () => attr('data-icon-text', null);

/** Keep the right state when crossing the mobile breakpoint. */
export function onResizeSidebar() {
    let wasMobile = isMobile();
    const handler = () => {
        if (isMobile() === wasMobile) return;
        wasMobile = isMobile();
        attr('data-toggled', wasMobile ? 'close' : null);
    };
    window.addEventListener('resize', handler);
    return () => window.removeEventListener('resize', handler);
}

/* ---------------------------------------------------------------- theme switcher */

const PRIMARY: Record<string, string> = {
    'switcher-primary': '58, 88, 146',
    'switcher-primary1': '49, 176, 176',
    'switcher-primary2': '170, 82, 216',
    'switcher-primary3': '80, 198, 118',
    'switcher-primary4': '244, 86, 86',
};
const BACKGROUND: Record<string, [string, string]> = {
    'switcher-background': ['20, 30, 96', '25, 38, 101'],
    'switcher-background1': ['15, 95, 95', '16, 104, 104'],
    'switcher-background2': ['87, 48, 121', '98, 51, 140'],
    'switcher-background3': ['26, 93, 48', '28, 103, 53'],
    'switcher-background4': ['157, 41, 41', '172, 56, 56'],
};
const BG_IMAGE: Record<string, string> = {
    'switcher-bg-img': 'bgimg1',
    'switcher-bg-img1': 'bgimg2',
    'switcher-bg-img2': 'bgimg3',
    'switcher-bg-img3': 'bgimg4',
    'switcher-bg-img4': 'bgimg5',
};
const MENU: Record<string, string> = {
    'switcher-menu-light': 'light',
    'switcher-menu-primary': 'color',
    'switcher-menu-dark': 'dark',
    'switcher-menu-gradient': 'gradient',
    'switcher-menu-transparent': 'transparent',
};
const HEADER: Record<string, string> = {
    'switcher-header-light': 'light',
    'switcher-header-primary': 'color',
    'switcher-header-dark': 'dark',
    'switcher-header-gradient': 'gradient',
    'switcher-header-transparent': 'transparent',
};
const VERTICAL: Record<string, string | null> = {
    'switcher-default-menu': null,
    'switcher-closed-menu': 'closed',
    'switcher-icontext-menu': 'icontext',
    'switcher-icon-overlay': 'overlay',
    'switcher-detached': 'detached',
    'switcher-double-menu': 'doublemenu',
};
const NAV: Record<string, string> = {
    'switcher-menu-click': 'menu-click',
    'switcher-menu-hover': 'menu-hover',
    'switcher-icon-click': 'icon-click',
    'switcher-icon-hover': 'icon-hover',
};
/** Exclusive pairs: [attribute, value, key to set, key to remove]. */
const PAIRS: Record<string, [string, string, string, string[]]> = {
    'switcher-full-width': ['data-width', 'fullwidth', 'valexfullwidth', ['valexboxed']],
    'switcher-boxed': ['data-width', 'boxed', 'valexboxed', ['valexfullwidth']],
    'switcher-regular': ['data-page-style', 'regular', 'valexregular', ['valexclassic', 'valexmodern']],
    'switcher-classic': ['data-page-style', 'classic', 'valexclassic', ['valexregular', 'valexmodern']],
    'switcher-modern': ['data-page-style', 'modern', 'valexmodern', ['valexregular', 'valexclassic']],
    'switcher-header-fixed': ['data-header-position', 'fixed', 'valexHeaderfixed', ['valexHeaderscrollable']],
    'switcher-header-scroll': ['data-header-position', 'scrollable', 'valexHeaderscrollable', ['valexHeaderfixed']],
    'switcher-menu-fixed': ['data-menu-position', 'fixed', 'valexMenufixed', ['valexMenuscrollable']],
    'switcher-menu-scroll': ['data-menu-position', 'scrollable', 'valexMenuscrollable', ['valexMenufixed']],
};

function setVertical(style: string | null) {
    attr('data-nav-layout', 'vertical');
    attr('data-nav-style', null);
    attr('data-vertical-style', style ?? 'overlay');
    if (style === 'detached') attr('data-header-position', 'fixed');
    // Selecting a style shows it collapsed right away, like toggleSidemenu() did.
    attr('data-toggled', style && !isMobile() ? CLOSED_STATE[style] : isMobile() ? 'close' : null);
    ls.del('valexnavstyles');
    if (style) ls.set('valexverticalstyles', style);
    else ls.del('valexverticalstyles');
}

function setDirection(dir: 'rtl' | 'ltr') {
    attr('dir', dir);
    document.querySelector('#style')?.setAttribute('href', `/assets/libs/bootstrap/css/bootstrap${dir === 'rtl' ? '.rtl' : ''}.min.css`);
    ls.set(dir === 'rtl' ? 'valexrtl' : 'valexltr', 'true');
    ls.del(dir === 'rtl' ? 'valexltr' : 'valexrtl');
}

function resetAll() {
    try {
        localStorage.clear();
    } catch {}
    html.removeAttribute('style');
    ['data-nav-style', 'data-menu-position', 'data-header-position', 'data-width', 'data-page-style', 'data-bg-img', 'data-toggled', 'data-icon-overlay', 'data-icon-text'].forEach((a) => attr(a, null));
    attr('data-theme-mode', 'light');
    attr('data-header-styles', 'light');
    attr('data-menu-styles', 'light');
    attr('data-nav-layout', 'vertical');
    attr('data-vertical-style', 'overlay');
    attr('loader', 'disable');
    setDirection('rtl');
    if (isMobile()) attr('data-toggled', 'close');
    syncSwitcher();
}

function applyOption(id: string) {
    if (id === 'switcher-light-theme') return setMode('light');
    if (id === 'switcher-dark-theme') return setMode('dark');
    if (id === 'switcher-rtl') return setDirection('rtl');
    if (id === 'switcher-ltr') return setDirection('ltr');
    if (id === 'switcher-loader-enable' || id === 'switcher-loader-disable') {
        const on = id === 'switcher-loader-enable';
        attr('loader', on ? 'enable' : 'disable');
        return ls.set('loaderEnable', String(on));
    }
    if (id === 'switcher-vertical') {
        ls.del('valexlayout');
        return setVertical(null);
    }
    if (id === 'switcher-horizontal') {
        ls.set('valexlayout', 'horizontal');
        ls.del('valexverticalstyles');
        attr('data-nav-layout', 'horizontal');
        attr('data-vertical-style', null);
        attr('data-toggled', null);
        if (!html.getAttribute('data-nav-style')) attr('data-nav-style', 'menu-click');
        if (!ls.get('valexMenu') && !ls.get('bodylightRGB')) attr('data-menu-styles', 'light');
        return syncSwitcher();
    }
    if (id in PRIMARY) {
        ls.set('primaryRGB', PRIMARY[id]);
        return html.style.setProperty('--primary-rgb', PRIMARY[id]);
    }
    if (id in BACKGROUND) {
        const [bg, light] = BACKGROUND[id];
        ls.set('bodyBgRGB', bg);
        ls.set('bodylightRGB', light);
        attr('data-theme-mode', 'dark');
        attr('data-menu-styles', 'dark');
        attr('data-header-styles', 'dark');
        html.style.setProperty('--body-bg-rgb', bg);
        html.style.setProperty('--body-bg-rgb2', light);
        html.style.setProperty('--light-rgb', light);
        html.style.setProperty('--form-control-bg', `rgb(${light})`);
        return html.style.setProperty('--input-border', 'rgba(255,255,255,0.1)');
    }
    if (id in BG_IMAGE) {
        attr('data-bg-img', BG_IMAGE[id]);
        return ls.set('bgimg', BG_IMAGE[id]);
    }
    if (id in MENU) {
        attr('data-menu-styles', MENU[id]);
        return ls.set('valexMenu', MENU[id]);
    }
    if (id in HEADER) {
        attr('data-header-styles', HEADER[id]);
        return ls.set('valexHeader', HEADER[id]);
    }
    if (id in VERTICAL) return setVertical(VERTICAL[id]);
    if (id in NAV) {
        attr('data-vertical-style', null);
        attr('data-nav-style', NAV[id]);
        attr('data-toggled', null);
        ls.set('valexnavstyles', NAV[id]);
        return ls.del('valexverticalstyles');
    }
    if (id in PAIRS) {
        const [name, value, key, remove] = PAIRS[id];
        attr(name, value);
        ls.set(key, 'true');
        return ls.del(...remove);
    }
}

const check = (id: string) => {
    const input = document.getElementById(id) as HTMLInputElement | null;
    if (input) input.checked = true;
};

/** Reflect the current state in the switcher radios (checkOptions in the template). */
export function syncSwitcher() {
    if (!document.getElementById('switcher-canvas')) return;
    const find = (map: Record<string, string | null>, value: string | null) => Object.keys(map).find((k) => map[k] === value);
    check(html.getAttribute('data-theme-mode') === 'dark' ? 'switcher-dark-theme' : 'switcher-light-theme');
    check(html.getAttribute('dir') === 'ltr' ? 'switcher-ltr' : 'switcher-rtl');
    check(html.getAttribute('data-nav-layout') === 'horizontal' ? 'switcher-horizontal' : 'switcher-vertical');
    const menu = find(MENU, html.getAttribute('data-menu-styles')?.trim() ?? null);
    const header = find(HEADER, html.getAttribute('data-header-styles'));
    if (menu) check(menu);
    if (header) check(header);
    const vertical = ls.get('valexverticalstyles');
    check(find(VERTICAL, vertical) ?? 'switcher-default-menu');
    const nav = find(NAV, html.getAttribute('data-nav-style'));
    if (nav) check(nav);
    check(html.getAttribute('data-width') === 'boxed' ? 'switcher-boxed' : 'switcher-full-width');
    check({ classic: 'switcher-classic', modern: 'switcher-modern' }[html.getAttribute('data-page-style') ?? ''] ?? 'switcher-regular');
    check(html.getAttribute('data-header-position') === 'scrollable' ? 'switcher-header-scroll' : 'switcher-header-fixed');
    check(html.getAttribute('data-menu-position') === 'scrollable' ? 'switcher-menu-scroll' : 'switcher-menu-fixed');
    check(ls.get('loaderEnable') === 'true' ? 'switcher-loader-enable' : 'switcher-loader-disable');
}

/** Wire the server-rendered switcher (admin.layouts.switcher) once. */
export function initSwitcher() {
    const canvas = document.getElementById('switcher-canvas');
    if (!canvas || canvas.dataset.ready) return;
    canvas.dataset.ready = '1';
    canvas.addEventListener('change', (e) => {
        const input = e.target as HTMLInputElement;
        if (input.type === 'radio' && input.checked) applyOption(input.id);
    });
    document.getElementById('reset-all')?.addEventListener('click', resetAll);
    syncSwitcher();
}
