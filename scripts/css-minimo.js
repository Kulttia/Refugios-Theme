/**
 * Genera las reglas que cada página necesita para su primer dibujo:
 *   assets/css/portada.min.css  de style.css
 *   assets/css/tienda.min.css   de style.css y los estilos de WooCommerce (tienda y categorías)
 * Las hojas completas siguen llegando después.
 *
 * Correr después de cada cambio en style.css, en esas páginas o en la versión de WooCommerce:
 *   npm run build:minimo
 * Si se olvida, inc/rendimiento.php lo nota (huella) y carga las hojas como siempre.
 */
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const postcss = require('postcss');
const selectorParser = require('postcss-selector-parser');

const raiz = path.join(__dirname, '..');
const sitio = 'https://refugios.co';
const WOO = '/wp-content/plugins/woocommerce/assets/';
// El mismo orden en que las imprime WordPress. inc/rendimiento.php usa esta misma lista.
const HOJAS_WOO = [
    ['woocommerce-layout.css', ''],
    ['woocommerce-smallscreen.css', 'only screen and (max-width: 768px)'],
    ['woocommerce.css', ''],
];
const PAGINAS = {
    portada: { rutas: ['/'], woo: false },
    tienda: {
        rutas: ['/tienda-refugios/', '/tienda-refugios/page/2/', '/categoria-producto/historias-infaltables/', '/categoria-producto/de-cero-a-siempre/'],
        woo: true,
    },
};
// Pueden no estar hoy en la portada y aparecer mañana (ofertas).
const SIEMPRE = ['.onsale', 'ins', 'del', '.screen-reader-text', '.woocommerce-info', '.woocommerce-no-products-found'];
// Nada de esto se ve antes de que llegue style.css.
const INTERACCION = /:(hover|focus|focus-visible|focus-within|active|visited)\b/;

async function bajar(ruta) {
    const res = await fetch(sitio + ruta, { headers: { 'User-Agent': 'Mozilla/5.0 (css-minimo)' } });
    if (!res.ok) throw new Error(`${ruta} respondió ${res.status}`);
    return res.text();
}

const limpio = (texto) => texto.replace(/\r\n/g, '\n');

async function generar(nombre, { rutas, woo }) {
    const paginas = await Promise.all(rutas.map(bajar));
    if (!paginas.every((p) => p.includes('refugios'))) throw new Error('Alguna respuesta no parece del sitio');
    const html = paginas.join('\n').replace(/<(script|style)\b[\s\S]*?<\/\1>/g, '<$1>');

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

    const deWoo = woo ? (await Promise.all(HOJAS_WOO.map(([h]) => bajar(`${WOO}css/${h}`)))).map(limpio) : [];
    const propia = limpio(fs.readFileSync(path.join(raiz, 'style.css'), 'utf8'));
    const fuente = deWoo.join('') + propia;
    const css = postcss.parse(deWoo.map((t, i) => {
        const texto = t.replace(/^@charset[^;]*;/, '').replace(/\.\.\/(fonts|images)\//g, `${WOO}$1/`);
        return HOJAS_WOO[i][1] ? `@media ${HOJAS_WOO[i][1]}{${texto}}` : texto;
    }).join('\n') + '\n' + propia);
    css.walkRules((r) => {
        if (r.parent.type === 'atrule' && /keyframes$/.test(r.parent.name)) return;
        const quedan = r.selectors.filter(sirve);
        if (quedan.length) r.selectors = quedan; else r.remove();
    });
    css.walkAtRules('media', (a) => { if (!a.nodes.length || /print/.test(a.params)) a.remove(); });
    let animaciones = '';
    css.walkDecls(/^animation/, (d) => { animaciones += ' ' + d.value; });
    css.walkAtRules(/keyframes$/, (a) => { if (!animaciones.includes(a.params)) a.remove(); });

    let letras = '';
    css.walkDecls(/^font(-family)?$/, (d) => { if (d.parent.name !== 'font-face') letras += ' ' + d.value; });
    css.walkAtRules('font-face', (a) => {
        const familia = (a.nodes.find((n) => n.prop === 'font-family')?.value || '').replace(/['"]/g, '');
        if (!letras.includes(familia)) a.remove();
    });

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
    fs.writeFileSync(path.join(raiz, `assets/css/${nombre}.min.css`), salida);
    console.log(`${nombre}.min.css: ${salida.length} de ${fuente.length} caracteres`);
}

Promise.all(Object.entries(PAGINAS).map(([n, p]) => generar(n, p)))
    .catch((e) => { console.error(e.message); process.exit(1); });
