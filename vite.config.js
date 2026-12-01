import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

function oklabLinearToSrgbCss(L, a, b, alphaRaw) {
    const l_ = L + 0.3963377774 * a + 0.2158037573 * b;
    const m_ = L - 0.1055613458 * a - 0.0638541728 * b;
    const s_ = L - 0.0894841775 * a - 1.2914855480 * b;

    const l = l_ * l_ * l_;
    const m = m_ * m_ * m_;
    const s = s_ * s_ * s_;

    const rLin = +4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s;
    const gLin = -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s;
    const bLin = -0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s;

    const toChannel = (v) => {
        const clamped = Math.max(0, Math.min(1, v));
        const srgb = clamped <= 0.0031308
            ? 12.92 * clamped
            : 1.055 * Math.pow(clamped, 1 / 2.4) - 0.055;
        return Math.round(srgb * 255);
    };

    const r = toChannel(rLin);
    const g = toChannel(gLin);
    const bl = toChannel(bLin);

    if (alphaRaw !== undefined && alphaRaw !== null && alphaRaw !== '') {
        const al = alphaRaw.endsWith('%') ? parseFloat(alphaRaw) / 100 : parseFloat(alphaRaw);
        if (Number.isFinite(al) && al < 1) {
            return `rgba(${r},${g},${bl},${Number(al.toFixed(4))})`;
        }
    }

    return '#' + [r, g, bl].map((x) => x.toString(16).padStart(2, '0')).join('');
}

function parsePercentOrNumber(token, scale = 1) {
    if (!token || token === 'none') {
        return 0;
    }
    return token.endsWith('%') ? (parseFloat(token) / 100) * scale : parseFloat(token);
}

function convertModernColorsForLegacyChrome(css) {
    // Convert oklch(...) to hex/rgba for Chrome < 111 (Windows 7 Chrome 109)
    let out = css.replace(/oklch\(\s*([^\s/)]+)\s+([^\s/)]+)\s+([^\s/)]+)(?:\s*\/\s*([^)]+?))?\s*\)/gi, (_, lRaw, cRaw, hRaw, aRaw) => {
        const L = parsePercentOrNumber(lRaw, 1);
        const C = parsePercentOrNumber(cRaw, 0.4);
        const hDeg = hRaw === 'none' ? 0 : parseFloat(hRaw);
        if (!Number.isFinite(L) || !Number.isFinite(C) || !Number.isFinite(hDeg)) {
            return _;
        }
        const hRad = hDeg * (Math.PI / 180);
        return oklabLinearToSrgbCss(L, C * Math.cos(hRad), C * Math.sin(hRad), aRaw?.trim());
    });

    // Convert oklab(...) to hex/rgba if present
    out = out.replace(/oklab\(\s*([^\s/)]+)\s+([^\s/)]+)\s+([^\s/)]+)(?:\s*\/\s*([^)]+?))?\s*\)/gi, (_, lRaw, aLabRaw, bLabRaw, aRaw) => {
        const L = parsePercentOrNumber(lRaw, 1);
        const a = parsePercentOrNumber(aLabRaw, 0.4);
        const b = parsePercentOrNumber(bLabRaw, 0.4);
        if (!Number.isFinite(L) || !Number.isFinite(a) || !Number.isFinite(b)) {
            return _;
        }
        return oklabLinearToSrgbCss(L, a, b, aRaw?.trim());
    });

    return out;
}

function legacyChromeCssFallbackPlugin() {
    return {
        name: 'legacy-chrome-css-fallback',
        enforce: 'post',
        generateBundle(_, bundle) {
            for (const asset of Object.values(bundle)) {
                if (asset.type === 'asset' && asset.fileName.endsWith('.css') && typeof asset.source === 'string') {
                    asset.source = convertModernColorsForLegacyChrome(asset.source);
                }
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
        legacyChromeCssFallbackPlugin(),
    ],
    build: {
        target: 'chrome109',
        cssTarget: 'chrome109',
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
