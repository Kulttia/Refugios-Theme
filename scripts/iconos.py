"""
Genera las fuentes de íconos con solo los que usa el sitio (Font Awesome Free 6.5.1).

    pip install fonttools brotli
    npm run build:iconos

Correr al usar un ícono nuevo. Si se olvida, el ícono igual se ve: iconos-*.css le dice al
navegador que lo busque en la fuente completa de cdnjs, solo más lento.
"""
import hashlib
import io
import re
import sys
import urllib.request
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont

RAIZ = Path(__file__).resolve().parent.parent
CDN = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/'
FUENTES = {'solid-900': 'solido', 'regular-400': 'linea', 'brands-400': 'marcas'}
# Puestos en contenido de WordPress, no en el tema.
EXTRA = ['fa-arrow-alt-circle-right']
OMITIR = {'node_modules', '_borradores', 'graphify-out', '.git'}


def bajar(ruta):
    with urllib.request.urlopen(CDN + ruta, timeout=60) as r:
        return r.read()


def rangos(codigos):
    """[1,2,3,7] -> U+1-3,U+7"""
    salida, codigos = [], sorted(codigos)
    inicio = previo = None
    for c in codigos + [None]:
        if inicio is not None and (c is None or c != previo + 1):
            salida.append(f'U+{inicio:x}' if inicio == previo else f'U+{inicio:x}-{previo:x}')
            inicio = None
        if inicio is None:
            inicio = c
        previo = c
    return ','.join(salida)


def main():
    css = bajar('css/all.min.css').decode('utf8')

    texto = ''
    for f in RAIZ.rglob('*'):
        if f.suffix in {'.php', '.js', '.css', '.json'} and not OMITIR & set(f.relative_to(RAIZ).parts) and not f.name.startswith('iconos-'):
            texto += f.read_text('utf8', errors='replace') + '\n'
    nombres = set(re.findall(r'\bfa-[a-z0-9-]+', texto)) | set(EXTRA)

    codigo_de = {}
    for selectores, codigo in re.findall(r'((?:\.fa-[a-z0-9-]+:before,?)+)\{content:"\\?([^"]+)"\}', css):
        valor = int(codigo, 16) if re.fullmatch(r'[0-9a-f]{2,5}', codigo) else ord(codigo)
        for n in re.findall(r'\.(fa-[a-z0-9-]+):before', selectores):
            codigo_de[n] = valor
    usados = {codigo_de[n] for n in nombres if n in codigo_de}
    # Los que el CSS del tema pone por código: content:"\f002"
    usados |= {int(c, 16) for c in re.findall(r'content:\s*["\']\\(f[0-9a-f]{3})["\']', texto)}
    print(len(usados), 'íconos; sin código (modificadores):', sorted(n for n in nombres if n not in codigo_de))

    for viejo in (*RAIZ.glob('assets/fonts/iconos-*'), *RAIZ.glob('assets/css/iconos-*.css')):
        viejo.unlink()

    for original, corto in FUENTES.items():
        completa = bajar(f'webfonts/fa-{original}.woff2')
        fuente = TTFont(io.BytesIO(completa), recalcTimestamp=False)
        todos = set(fuente.getBestCmap())
        propios = usados & todos
        opciones = subset.Options(flavor='woff2', layout_features=['*'], notdef_outline=True)
        s = subset.Subsetter(opciones)
        s.populate(unicodes=propios)
        s.subset(fuente)
        # La licencia OFL reserva el nombre "Font Awesome" para la fuente sin modificar.
        for r in fuente['name'].names:
            if r.nameID in (1, 3, 4, 6, 16):
                r.string = f'RefugiosIconos-{corto}' if r.nameID == 6 else f'Refugios Iconos {corto}'
        if 'CFF ' in fuente:
            sys.exit('Fuente CFF: revisar el cambio de nombre')
        memoria = io.BytesIO()
        fuente.flavor = 'woff2'
        fuente.save(memoria)
        datos = memoria.getvalue()
        archivo = f'iconos-{corto}-{hashlib.md5(datos).hexdigest()[:8]}.woff2'
        (RAIZ / 'assets/fonts' / archivo).write_bytes(datos)
        print(f'{archivo}: {len(datos)} de {len(completa)} bytes, {len(propios)} íconos')

        def cara(m):
            regla = m[0]
            if '"Font Awesome 6' not in regla or f'fa-{original}.woff2' not in regla:
                return regla
            base = re.sub(r'src:.*\}$', '', regla)
            return (f'{base}src:url(../fonts/{archivo}) format("woff2");unicode-range:{rangos(propios)}}}'
                    f'{base}src:url({CDN}webfonts/fa-{original}.woff2) format("woff2");unicode-range:{rangos(todos - propios)}}}')
        css = re.sub(r'@font-face\{[^}]*\}', cara, css)

    css = css.replace('url(../webfonts/', f'url({CDN}webfonts/')
    (RAIZ / f'assets/css/iconos-{hashlib.md5(css.encode()).hexdigest()[:8]}.css').write_text(css, 'utf8', newline='\n')


main()
