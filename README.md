# Refugios — Tema WordPress

Tema brutalista suizo-retro para [Refugios](https://refugios.co), librería y cafetería especializada en Itagüí, Antioquia. WordPress + WooCommerce.

## Estructura

- Raíz del repo = carpeta del tema (`wp-content/themes/refugios` en el servidor).
- CSS principal: `style.css` (design system propio).
- Tailwind: compilado localmente a `assets/css/tailwind.min.css` (no se usa CDN).

## Desarrollo

Requiere Node 18+.

```bash
npm install
npm run build:css   # compila Tailwind minificado
npm run watch:css   # recompila al editar plantillas
```

Si agregas o cambias clases Tailwind en archivos `.php`, corre `npm run build:css` y commitea el `tailwind.min.css` resultante — el servidor no compila nada.

Después de cada cambio en `style.css`, en la portada o en la tienda, y al actualizar WooCommerce, corre `npm run build:minimo` y commitea `assets/css/portada.min.css` y `assets/css/tienda.min.css`: son el CSS mínimo con que esas páginas dibujan primero. El comando lee las páginas publicadas en refugios.co; si agregaste clases nuevas, córrelo otra vez después de publicar. Si se olvida, las páginas cargan sus hojas completas como antes: se ven igual, solo más lentas.

Al usar un ícono nuevo de Font Awesome, corre `npm run build:iconos` (Python con `fonttools` y `brotli`) y commitea `assets/css/iconos-*.css` y `assets/fonts/iconos-*`. Si se olvida, el ícono se ve igual, pero llega desde cdnjs.

## Deploy

Deploy automático vía Git en hPanel de Hostinger (Avanzado → GIT), apuntando este repo a `wp-content/themes/refugios`. Cada push a `main` despliega con el webhook configurado. No se suben zips manualmente.
