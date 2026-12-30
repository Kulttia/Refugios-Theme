/**
 * Genera assets/css/portada.min.css: las reglas de style.css que la portada
 * necesita para su primer dibujo. style.css sigue llegando completa después.
 *
 * Correr después de cada cambio en style.css o en la portada:
 *   npm run build:portada
 * Si se olvida, inc/rendimiento.php lo nota (huella) y carga style.css como siempre.
 */
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const postcss = require('postcss');
const selectorParser = require('postcss-selector-parser');

const raiz = path.join(__dirname, '..');
const url = process.argv[2] || 'https://refugios.co/';
// Pueden no estar hoy en la portada y aparecer mañana (ofertas).
const SIEMPRE = ['.onsale', 'ins', 'del', '.screen-reader-text'];
// Nada de esto se ve antes de que llegue style.css.
const INTERACCION = /:(hover|focus|focus-visible|focus-within|active|visited)\b/;

async function main() {
    const res = await fetch(url, { headers: { 'User-Agent': 'Mozilla/5.0 (portada-css)' } });
    if (!res.ok) throw new Error(`${url} respondió ${res.status}`);
    const html = (await res.text()).replace(/<(script|style)\b[\s\S]*?<\/\1>/g, '<$1>');
    if (!html.includes('refugios')) throw new Error('La respuesta no parece la portada');

    const usados = new Set([...SIEMPRE, 'html', 'body']);
    for (const m of html.matchAll(/<([a-z][a-z0-9-]*)/gi)) usados.add(m[1].toLowerCase());
    for (const m of html.matchAll(/\sclass=(?:"([^"]*)"|'([^']*)')/g)) {
        (m[1] ?? m[2]).split(/\s+/).filter(Boolean).forEach((c) => usados.add('.' + c));
    }
    for (const m of html.matchAll(/\sid=(?:"([^"]*)"|'([^']*)')/g)) usados.add('#' + (m[1] ?? m[2]));

    const sirve = (selector) => {
        if (INTERACCION.test(selector)) return false;
        let ok = true;
        selectorParser((arbol) => arbol.walk((n) => {
            // Lo que va dentro de :not(), :is(), :where() o :has() no obliga a existir.
            for (let p = n.parent; p; p = p.parent) if (p.type === 'pseudo') return;
            const clave = n.type === 'class' ? '.' + n.value
                : n.type === 'id' ? '#' + n.value
                : n.type === 'tag' ? n.value.toLowerCase() : null;
            if (clave && !usados.has(clave)) ok = false;
        })).processSync(selector);
        return ok;
    };

    const fuente = fs.readFileSync(path.join(raiz, 'style.css'), 'utf8').replace(/\r\n/g, '\n');
    const css = postcss.parse(fuente);
    css.walkRules((r) => {
        if (r.parent.type === 'atrule' && /keyframes$/.test(r.parent.name)) return;
        const quedan = r.selectors.filter(sirve);
        if (quedan.length) r.selectors = quedan; else r.remove();
    });
    css.walkAtRules('media', (a) => { if (!a.nodes.length || /print/.test(a.params)) a.remove(); });
    let animaciones = '';
    css.walkDecls(/^animation/, (d) => { animaciones += ' ' + d.value; });
    css.walkAtRules(/keyframes$/, (a) => { if (!animaciones.includes(a.params)) a.remove(); });

    // Compactar
    css.walkComments((c) => c.remove());
    css.walk((n) => {
        n.raws.before = '';
        if ('after' in n.raws || n.nodes) n.raws.after = '';
        if (n.nodes) n.raws.between = '';
        if (n.type === 'rule') { n.selector = n.selectors.join(','); n.raws.semicolon = false; }
        if (n.type === 'decl') { n.raws.between = ':'; if (!n.variable) n.value = n.value.replace(/\s*\n\s*/g, ' '); }
    });
    css.raws.after = '';

    const huella = crypto.createHash('md5').update(fuente).digest('hex');
    const salida = `/*${huella}*/${css.toString()}`;
    if (/<\/style/i.test(salida)) throw new Error('El CSS contiene </style');
    fs.writeFileSync(path.join(raiz, 'assets/css/portada.min.css'), salida);
    console.log(`portada.min.css: ${salida.length} de ${fuente.length} caracteres`);
}

main().catch((e) => { console.error(e.message); process.exit(1); });
