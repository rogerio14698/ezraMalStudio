// =====================================================================
// Editor de tarjetas promocionales (panel → Talleres/Actividades → "Crear tarjeta")
//
//   - Lienzo Fabric.js: foto, franja de color, logo, textos y QR, todo arrastrable.
//   - Tres plantillas y varios formatos (redes e imprenta) con vista previa en vivo.
//   - Colores: paleta de la marca por defecto, editables con selector libre.
//   - Elementos añadidos a mano (texto, imagen, rectángulo, círculo, línea) sobre la tarjeta.
//   - Lienzo en blanco opcional: se parte solo del fondo y se añaden las piezas con una checklist.
//   - Exporta a PNG a tamaño real (imprenta a 300 ppp).
//   - La composición se guarda en el servidor (Livewire: TarjetaPromocional::guardar).
//
// Se inicia desde resources/views/filament/pages/tarjeta-promocional.blade.php
// con window.iniciarTarjetas(raiz, configuracion, guardar).
// =====================================================================
import { Canvas, Circle, FabricImage, FabricObject, Rect, Textbox, filters } from 'fabric';
import QRCode from 'qrcode';

// Fabric 7 coloca los objetos por su centro. Todo este editor (diseños, imán, guardado) razona
// con la esquina superior izquierda, así que se fija como origen para todos los objetos.
Object.assign(FabricObject.ownDefaults, { originX: 'left', originY: 'top' });

// Imprenta: 1 mm = 5,9055 px lógicos; al exportar se duplica → 300 ppp.
const PX_POR_MM = 300 / 25.4 / 2;
const mm = (n) => Math.round(n * PX_POR_MM);

const FORMATOS = [
    { id: 'post', grupo: 'Redes sociales', nombre: 'Post Instagram 4:5', w: 1080, h: 1350, escala: 1, medida: '1080 × 1350 px' },
    { id: 'story', grupo: 'Redes sociales', nombre: 'Story / Reel 9:16', w: 1080, h: 1920, escala: 1, medida: '1080 × 1920 px', story: true },
    { id: 'cuadrado', grupo: 'Redes sociales', nombre: 'Cuadrado 1:1', w: 1080, h: 1080, escala: 1, medida: '1080 × 1080 px' },
    { id: 'a6', grupo: 'Impresión', nombre: 'A6 (105 × 148 mm)', w: mm(105), h: mm(148), escala: 2, medida: '105 × 148 mm · 300 ppp' },
    { id: 'a5', grupo: 'Impresión', nombre: 'A5 (148 × 210 mm)', w: mm(148), h: mm(210), escala: 2, medida: '148 × 210 mm · 300 ppp', grande: true },
    { id: 'a4', grupo: 'Impresión', nombre: 'A4 (210 × 297 mm)', w: mm(210), h: mm(297), escala: 2, medida: '210 × 297 mm · 300 ppp', grande: true },
    { id: 'tarjeta-h', grupo: 'Impresión', nombre: 'Tarjeta 85 × 55 mm (horizontal)', w: mm(85), h: mm(55), escala: 2, medida: '85 × 55 mm · 300 ppp' },
    { id: 'tarjeta-v', grupo: 'Impresión', nombre: 'Tarjeta 55 × 85 mm (vertical)', w: mm(55), h: mm(85), escala: 2, medida: '55 × 85 mm · 300 ppp' },
];

const PLANTILLAS = [
    { id: 'foto', nombre: 'Foto completa', texto: 'La foto ocupa toda la tarjeta y el texto va en una franja de color.' },
    { id: 'dividida', nombre: 'Dividida', texto: 'Foto arriba y bloque de color con el texto debajo.' },
    { id: 'tipografica', nombre: 'Tipográfica', texto: 'Fondo de color, título grande y la foto como recuadro.' },
];

// Piezas de la tarjeta que se pueden mostrar u ocultar desde la lista "Elementos" (el fondo siempre está).
const ELEMENTOS = [
    ['foto', 'Foto'],
    ['zona', 'Franja de color'],
    ['logo', 'Logo'],
    ['etiqueta', 'Etiqueta'],
    ['titulo', 'Título'],
    ['linea1', 'Fecha u horario'],
    ['linea2', 'Precio / plazas'],
    ['url', 'Dirección web'],
    ['qr', 'Código QR'],
];

// Combinaciones con contraste AA según AGENTS.md §5.
const PALETAS = {
    crema: { nombre: 'Crema', bg: '#EAEAE2', text: '#141414', accent: '#CA0001' },
    azul: { nombre: 'Azul', bg: '#0211E5', text: '#EAEAE2', accent: '#F4BEE0' },
    rosa: { nombre: 'Rosa', bg: '#F4BEE0', text: '#141414', accent: '#0211E5' },
    rojo: { nombre: 'Rojo', bg: '#CA0001', text: '#FFFFFF', accent: '#EAEAE2' },
    tinta: { nombre: 'Tinta', bg: '#141414', text: '#EAEAE2', accent: '#F4BEE0' },
};

const FUENTE_TITULO = 'Fraunces';
const FUENTE_TEXTO = '"Plus Jakarta Sans"';

// ---------- utilidades de color ----------
const luminancia = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};
const contraste = (a, b) => {
    const [x, y] = [luminancia(a), luminancia(b)].sort((p, q) => q - p);
    return (x + 0.05) / (y + 0.05);
};

// "Texto con *cursiva*" → texto plano + rangos a resaltar
const analizarEnfasis = (cadena) => {
    const rangos = [];
    let plano = '';
    let resto = String(cadena ?? '');
    const re = /\*(.+?)\*/;
    let m;
    while ((m = re.exec(resto))) {
        plano += resto.slice(0, m.index);
        rangos.push([plano.length, plano.length + m[1].length]);
        plano += m[1];
        resto = resto.slice(m.index + m[0].length);
    }
    return { plano: plano + resto, rangos };
};

const cargarImagen = (url, opciones = {}) => FabricImage.fromURL(url, { crossOrigin: 'anonymous', ...opciones });

export function iniciarTarjetas(raiz, config, guardar) {
    const $ = (selector) => raiz.querySelector(selector);
    const $$ = (selector) => [...raiz.querySelectorAll(selector)];

    const guardado = config.estado || {};
    const estado = {
        formato: FORMATOS.some((f) => f.id === guardado.formato) ? guardado.formato : 'post',
        plantilla: PLANTILLAS.some((p) => p.id === guardado.plantilla) ? guardado.plantilla : 'foto',
        textos: { ...config.textos, ...(guardado.textos || {}) },
        colores: { ...PALETAS.crema, qrDark: '#141414', qrLight: '#FFFFFF', ...(guardado.colores || {}) },
        logo: guardado.logo || 'auto',
        foto: config.fotos.some((f) => f.id === guardado.foto) ? guardado.foto : config.fotos[0]?.id ?? null,
        overrides: guardado.overrides || {},
        extras: guardado.extras || {}, // elementos añadidos a mano, por formato
        // null = se ven todas las piezas; una lista = solo esas (lienzo en blanco + checklist).
        visibles: Array.isArray(guardado.visibles) ? guardado.visibles.filter((n) => ELEMENTOS.some(([id]) => id === n)) : null,
        fotoSubida: null,
    };
    const esVisible = (nombre) => estado.visibles === null || estado.visibles.includes(nombre);
    let seleccionPendiente = null;

    const lienzoEl = $('[data-lienzo]');
    const marco = $('[data-marco]');
    const canvas = new Canvas(lienzoEl, { preserveObjectStacking: true, selection: false, backgroundColor: '#ffffff', enableRetinaScaling: false });
    raiz.__lienzo = canvas; // acceso para depuración y pruebas
    let zoom = 1;
    let secuencia = 0;
    let contexto = {}; // marco de la foto y escala base, para el zoom
    const cacheQr = new Map();

    const formato = () => FORMATOS.find((f) => f.id === estado.formato);
    const claveOverrides = () => `${estado.formato}:${estado.plantilla}`;
    const overridesActuales = () => (estado.overrides[claveOverrides()] ||= {});
    const extrasActuales = () => (estado.extras[estado.formato] ||= []);
    const nombreExtra = (e) => `extra:${e.id}`;
    const esExtra = (o) => o?.name?.startsWith('extra:');
    const especExtra = (o) => extrasActuales().find((e) => nombreExtra(e) === o?.name);
    const ETIQUETAS_EXTRA = { texto: 'Texto', imagen: 'Imagen', rect: 'Rectángulo', circulo: 'Círculo', linea: 'Línea' };

    // ------------------------------------------------------------------
    // Construcción de la tarjeta
    // ------------------------------------------------------------------
    const texto = (cadena, opciones) =>
        new Textbox(cadena, { editable: false, lockRotation: true, objectCaching: true, splitByGrapheme: false, ...opciones });

    const crearTitulo = (base, ancho) => {
        const { plano, rangos } = analizarEnfasis(estado.textos.titulo);
        const caja = texto(plano || ' ', {
            name: 'titulo', width: ancho, fontFamily: FUENTE_TITULO, fontWeight: 400, fontSize: base,
            lineHeight: 1.04, charSpacing: -15, fill: estado.colores.text,
        });
        rangos.forEach(([a, b]) => caja.setSelectionStyles({ fontStyle: 'italic', fill: estado.colores.accent }, a, b));
        caja.initDimensions();
        return caja;
    };

    const disposicion = (f) => {
        const { w: W, h: H } = f;
        const horizontal = W > H * 1.15;
        const m = Math.round((horizontal ? H : W) * (horizontal ? 0.09 : 0.07));
        const B = horizontal ? H * 1.6 : W; // base tipográfica
        const margenInf = f.story ? 340 : m;
        const margenSup = f.story ? 250 : m;
        const base = { W, H, horizontal, m, B, margenInf, margenSup };

        if (horizontal) {
            const px = Math.round(W * 0.4);
            return { ...base, foto: { x: 0, y: 0, w: px, h: H, r: 0 }, zona: { x: px, y: 0, w: W - px, h: H }, areaX: px + m, areaW: W - px - 2 * m, inicioY: m };
        }

        if (estado.plantilla === 'dividida') {
            const ph = Math.round(H * (f.story ? 0.44 : 0.5));
            return { ...base, foto: { x: 0, y: 0, w: W, h: ph, r: 0 }, zona: { x: 0, y: ph, w: W, h: H - ph }, areaX: m, areaW: W - 2 * m, inicioY: ph + Math.round(m * 0.8) };
        }

        if (estado.plantilla === 'tipografica') {
            return { ...base, foto: null, zona: { x: 0, y: 0, w: W, h: H }, areaX: m, areaW: W - 2 * m, inicioY: margenSup };
        }

        const zh = Math.round(H * (f.story ? 0.5 : f.h === f.w ? 0.52 : 0.46));
        return { ...base, foto: { x: 0, y: 0, w: W, h: H, r: 0 }, zona: { x: 0, y: H - zh, w: W, h: zh }, areaX: m, areaW: W - 2 * m, inicioY: H - zh + Math.round(m * 0.8) };
    };

    // Logo según el modo elegido (claro/oscuro/auto/sin logo).
    const logoUrl = () => {
        if (estado.logo === 'ninguno') return { modo: 'ninguno' };
        const oscuro = estado.logo === 'auto' ? luminancia(estado.colores.bg) < 0.4 : estado.logo === 'claro';
        if (oscuro && config.logo.claro) return { url: config.logo.claro, modo: 'claro' };
        if (!oscuro && config.logo.oscuro) return { url: config.logo.oscuro, modo: 'oscuro' };
        const cualquiera = config.logo.oscuro || config.logo.claro;
        return cualquiera ? { url: cualquiera, modo: oscuro ? 'tinte-blanco' : 'tinte-negro' } : { modo: 'texto', oscuro };
    };

    const urlQr = () => {
        const clave = `${estado.textos.qr}|${estado.colores.qrDark}|${estado.colores.qrLight}`;
        if (!cacheQr.has(clave)) {
            cacheQr.set(clave, QRCode.toDataURL(estado.textos.qr || config.qr, {
                margin: 2, width: 720, errorCorrectionLevel: 'M',
                color: { dark: estado.colores.qrDark, light: estado.colores.qrLight },
            }));
        }
        return cacheQr.get(clave);
    };

    const fotoActual = () => (estado.foto === 'subida' ? estado.fotoSubida : config.fotos.find((f) => f.id === estado.foto)?.url);

    const crearExtra = async (e) => {
        const comun = { name: nombreExtra(e), left: e.left, top: e.top, scaleX: e.scaleX ?? 1, scaleY: e.scaleY ?? 1, lockRotation: true };
        if (e.tipo === 'texto') {
            return texto(e.text, { ...comun, editable: true, width: e.width, fontFamily: FUENTE_TEXTO, fontWeight: 600, fontSize: e.fontSize, lineHeight: 1.2, fill: e.fill });
        }
        if (e.tipo === 'imagen') return (await cargarImagen(e.src)).set(comun);
        if (e.tipo === 'circulo') return new Circle({ ...comun, radius: e.radius, fill: e.fill });
        return new Rect({ ...comun, width: e.width, height: e.height, fill: e.fill, padding: e.tipo === 'linea' ? 10 : 0 });
    };

    async function reconstruir() {
        const mia = ++secuencia;
        const f = formato();
        const d = disposicion(f);
        const c = estado.colores;
        const { W, H, m, B } = d;
        const objetos = [];

        // Fondo y foto
        objetos.push(new Rect({ name: 'fondo', left: 0, top: 0, width: W, height: H, fill: c.bg, selectable: false, evented: false }));

        let foto = null;
        const urlFoto = fotoActual();
        const marcoFoto = d.foto;

        // Texto: se crea antes que la foto de "tipográfica" porque la foto va debajo del título.
        const tam = { titulo: B * 0.082, linea: B * 0.031, etiqueta: B * 0.021, url: B * 0.024 };
        const etiqueta = estado.textos.etiqueta
            ? texto(estado.textos.etiqueta.toUpperCase(), { name: 'etiqueta', width: d.areaW, fontFamily: FUENTE_TEXTO, fontWeight: 600, fontSize: tam.etiqueta, charSpacing: 160, fill: c.accent })
            : null;
        const linea1 = estado.textos.linea1
            ? texto(estado.textos.linea1, { name: 'linea1', width: d.areaW, fontFamily: FUENTE_TEXTO, fontWeight: 600, fontSize: tam.linea, lineHeight: 1.25, fill: c.text })
            : null;
        const linea2 = estado.textos.linea2
            ? texto(estado.textos.linea2, { name: 'linea2', width: d.areaW, fontFamily: FUENTE_TEXTO, fontWeight: 500, fontSize: tam.linea, lineHeight: 1.25, fill: c.text, opacity: 0.85 })
            : null;
        const url = estado.textos.url
            ? texto(estado.textos.url, { name: 'url', width: d.areaW, fontFamily: FUENTE_TEXTO, fontWeight: 500, fontSize: tam.url, lineHeight: 1.2, fill: c.text })
            : null;

        // QR
        const q = Math.round(d.horizontal ? H * 0.36 : Math.min(W * 0.22, d.zona.h * 0.34));
        const qrY = H - d.margenInf - q;
        const qrX = W - m - q;
        const qr = await cargarImagen(await urlQr());
        qr.set({ name: 'qr', left: qrX, top: qrY, scaleX: q / qr.width, scaleY: q / qr.height, lockRotation: true });
        if (url) {
            url.set({ width: Math.max(W - 2 * m - q - m * 0.6, W * 0.3) });
            if (d.horizontal) url.set({ width: d.areaW - q - m * 0.6 });
            url.set({ left: d.areaX, top: qrY + q - url.height });
        }

        // Logo
        const lg = logoUrl();
        const anchoLogo = d.horizontal ? W * 0.2 : W * 0.3;
        let logo;
        if (lg.url) {
            logo = await cargarImagen(lg.url);
            const e = Math.min(anchoLogo / logo.width, (H * 0.075) / logo.height);
            logo.set({ name: 'logo', scaleX: e, scaleY: e, lockRotation: true });
            if (lg.modo.startsWith('tinte')) {
                logo.filters = [new filters.BlendColor({ color: lg.modo === 'tinte-blanco' ? '#ffffff' : '#141414', mode: 'tint', alpha: 1 })];
                logo.applyFilters();
            }
        } else if (lg.modo === 'texto') {
            logo = texto(config.nombre, { name: 'logo', width: anchoLogo * 1.6, fontFamily: FUENTE_TITULO, fontWeight: 600, fontSize: B * 0.04, fill: lg.oscuro ? c.text : c.text });
        }

        // Apilado del texto
        let y = d.inicioY;
        const hueco = Math.round(m * 0.3);
        if (logo) {
            logo.set({ left: d.areaX, top: y });
            y += logo.getScaledHeight() + hueco * 1.6;
        }
        if (etiqueta) {
            etiqueta.set({ left: d.areaX, top: y });
            y += etiqueta.height + hueco * 0.6;
        }

        const limite = qrY - hueco * 2;
        let titulo = crearTitulo(tam.titulo, d.areaW);
        const restoAlto = () => (linea1 ? linea1.height + hueco * 0.8 : 0) + (linea2 ? linea2.height + hueco * 0.4 : 0);

        if (estado.plantilla === 'tipografica' && !d.horizontal) {
            // Título arriba; la foto va debajo; después las líneas.
            for (let i = 0; i < 8 && titulo.height > H * 0.26 && titulo.fontSize > tam.titulo * 0.5; i++) titulo = crearTitulo(titulo.fontSize * 0.9, d.areaW);
            titulo.set({ left: d.areaX, top: y });
            y += titulo.height + hueco * 1.4;
            const alto = Math.max(Math.min(limite - y - restoAlto() - hueco, d.areaW * 0.7), H * 0.12);
            if (urlFoto) {
                foto = await cargarImagen(urlFoto);
                contexto = { marco: { x: d.areaX, y, w: d.areaW, h: alto, r: Math.round(m * 0.3) } };
            }
            y += alto + hueco * 1.2;
        } else {
            for (let i = 0; i < 10 && y + titulo.height + restoAlto() > limite && titulo.fontSize > tam.titulo * 0.45; i++) titulo = crearTitulo(titulo.fontSize * 0.92, d.areaW);
            titulo.set({ left: d.areaX, top: y });
            y += titulo.height + hueco * 1.2;
            if (marcoFoto && urlFoto) {
                foto = await cargarImagen(urlFoto);
                contexto = { marco: marcoFoto };
            }
        }
        if (linea1) {
            linea1.set({ left: d.areaX, top: y });
            y += linea1.height + hueco * 0.8;
        }
        if (linea2) linea2.set({ left: d.areaX, top: y });

        if (foto) {
            const r = contexto.marco;
            const e = Math.max(r.w / foto.width, r.h / foto.height);
            foto.set({
                name: 'foto', scaleX: e, scaleY: e,
                left: r.x + (r.w - foto.width * e) / 2, top: r.y + (r.h - foto.height * e) / 2,
                lockRotation: true,
                clipPath: new Rect({ left: r.x, top: r.y, width: r.w, height: r.h, rx: r.r, ry: r.r, absolutePositioned: true }),
            });
            contexto.base = { escala: e, left: foto.left, top: foto.top };
            objetos.push(foto);
        } else {
            contexto = {};
        }

        // Franja/zona de color (en "tipográfica" ya es el fondo)
        if (estado.plantilla !== 'tipografica' || d.horizontal) {
            objetos.push(new Rect({ name: 'zona', left: d.zona.x, top: d.zona.y, width: d.zona.w, height: d.zona.h, fill: c.bg, selectable: false, evented: false }));
        }

        [logo, etiqueta, titulo, linea1, linea2, url, qr].filter(Boolean).forEach((o) => objetos.push(o));

        const extras = (await Promise.all(extrasActuales().map((e) => crearExtra(e).catch(() => null)))).filter(Boolean);
        objetos.push(...extras);

        if (mia !== secuencia) return; // llegó una reconstrucción más reciente

        // Lienzo en blanco: solo quedan el fondo, las piezas marcadas y los elementos añadidos a mano.
        const visibles = objetos.filter((o) => o.name === 'fondo' || esExtra(o) || esVisible(o.name));
        objetos.length = 0;
        objetos.push(...visibles);

        // Posiciones movidas por el usuario
        const guardadas = overridesActuales();
        objetos.forEach((o) => {
            const g = guardadas[o.name];
            if (g) o.set(g);
        });

        canvas.clear();
        canvas.backgroundColor = '#ffffff';
        objetos.forEach((o) => o.setControlsVisibility?.({ mtr: false }));
        canvas.add(...objetos);
        objetos.forEach((o) => o.setCoords());
        pintarGuias(f, d);
        canvas.requestRenderAll();
        sincronizarZoomFoto();
        avisos();
        if (seleccionPendiente) {
            const nuevo = canvas.getObjects().find((o) => o.name === seleccionPendiente);
            seleccionPendiente = null;
            if (nuevo) canvas.setActiveObject(nuevo);
        }
        actualizarSeleccion();
    }

    function pintarGuias(f, d) {
        if (!estado.guias) return;
        const estilo = { selectable: false, evented: false, name: 'guia' };
        if (f.story) {
            // Zonas que tapa la interfaz de Instagram en las stories.
            canvas.add(new Rect({ ...estilo, left: 0, top: 0, width: f.w, height: d.margenSup, fill: 'rgba(2,17,229,0.14)' }));
            canvas.add(new Rect({ ...estilo, left: 0, top: f.h - d.margenInf, width: f.w, height: d.margenInf, fill: 'rgba(2,17,229,0.14)' }));
        }
        // Margen de seguridad (también útil para el corte en imprenta).
        canvas.add(new Rect({ ...estilo, left: d.m, top: d.m, width: f.w - 2 * d.m, height: f.h - 2 * d.m, fill: 'transparent', stroke: 'rgba(2,17,229,0.55)', strokeDashArray: [10, 8], strokeWidth: 2 }));
    }

    // ------------------------------------------------------------------
    // Zoom de pantalla y rejilla
    // ------------------------------------------------------------------
    function ajustarZoom() {
        const f = formato();
        const anchoDisponible = Math.max(marco.clientWidth - 8, 200);
        const altoDisponible = Math.max(window.innerHeight - 360, 320);
        zoom = Math.min(anchoDisponible / f.w, altoDisponible / f.h, 1);
        // El lienzo trabaja siempre en coordenadas lógicas (f.w × f.h); solo se reduce su tamaño en pantalla.
        canvas.setDimensions({ width: f.w, height: f.h });
        canvas.setDimensions({ width: `${Math.round(f.w * zoom)}px`, height: `${Math.round(f.h * zoom)}px` }, { cssOnly: true });
        canvas.requestRenderAll();
        $('[data-medida]').textContent = f.medida;
    }

    // ------------------------------------------------------------------
    // Edición: mover, escalar, imán al centro, registrar posiciones
    // ------------------------------------------------------------------
    canvas.on('object:moving', ({ target }) => {
        const f = formato();
        const centro = target.left + target.getScaledWidth() / 2;
        if (Math.abs(centro - f.w / 2) < 8 / zoom) target.set('left', f.w / 2 - target.getScaledWidth() / 2);
    });
    canvas.on('object:modified', ({ target }) => {
        if (!target?.name) return;
        const extra = especExtra(target);
        if (extra) {
            Object.assign(extra, { left: target.left, top: target.top, scaleX: target.scaleX, scaleY: target.scaleY }, target.type === 'textbox' ? { width: target.width } : {});
        } else {
            overridesActuales()[target.name] = { left: target.left, top: target.top, scaleX: target.scaleX, scaleY: target.scaleY, ...(target.type === 'textbox' ? { width: target.width } : {}) };
        }
        if (target.name === 'foto') sincronizarZoomFoto();
        avisos();
        marcarSinGuardar();
    });
    canvas.on('text:changed', ({ target }) => {
        const extra = especExtra(target);
        if (!extra) return;
        extra.text = target.text;
        marcarSinGuardar();
    });
    ['selection:created', 'selection:updated', 'selection:cleared'].forEach((evento) => canvas.on(evento, () => actualizarSeleccion()));

    // ------------------------------------------------------------------
    // Elementos añadidos a mano y barra del elemento seleccionado
    // ------------------------------------------------------------------
    const idNuevo = () => Math.random().toString(36).slice(2, 8);
    const NOMBRES_BASE = { fondo: 'Fondo', foto: 'Foto', logo: 'Logo', etiqueta: 'Etiqueta', titulo: 'Título', linea1: 'Fecha u horario', linea2: 'Precio / plazas', url: 'Dirección web', qr: 'Código QR' };

    async function anadir(tipo, src = null) {
        const f = formato();
        const c = estado.colores;
        const e = { id: idNuevo(), tipo, scaleX: 1, scaleY: 1, fill: tipo === 'texto' ? c.text : c.accent };
        if (tipo === 'texto') Object.assign(e, { text: 'Nuevo texto', fontSize: Math.round(f.w * 0.05), width: Math.round(f.w * 0.5) });
        if (tipo === 'rect') Object.assign(e, { width: Math.round(f.w * 0.3), height: Math.round(f.w * 0.2) });
        if (tipo === 'linea') Object.assign(e, { width: Math.round(f.w * 0.3), height: Math.max(Math.round(f.w * 0.006), 3) });
        if (tipo === 'circulo') e.radius = Math.round(f.w * 0.1);
        if (tipo === 'imagen') {
            const imagen = await cargarImagen(src);
            Object.assign(e, { src, scaleX: (f.w * 0.4) / imagen.width, scaleY: (f.w * 0.4) / imagen.width });
            e.width = imagen.width;
            e.height = imagen.height;
        }
        const ancho = (e.width ?? e.radius * 2) * e.scaleX;
        const alto = tipo === 'texto' ? e.fontSize * 1.2 : (e.height ?? e.radius * 2) * e.scaleY;
        e.left = Math.round((f.w - ancho) / 2);
        e.top = Math.round((f.h - alto) / 2);
        extrasActuales().push(e);
        seleccionPendiente = nombreExtra(e);
        marcarSinGuardar();
        await reconstruir();
    }

    function actualizarSeleccion() {
        const barra = $('[data-seleccion]');
        const o = canvas.getActiveObject();
        barra.hidden = !o;
        if (!o) return;
        const extra = especExtra(o);
        $('[data-sel-nombre]').textContent = extra ? ETIQUETAS_EXTRA[extra.tipo] : (NOMBRES_BASE[o.name] ?? 'Elemento');
        $$('[data-sel-accion]').forEach((b) => (b.disabled = !extra));
        const color = $('[data-sel="color"]');
        const tam = $('[data-sel="tam"]');
        $('[data-sel-grupo="color"]').hidden = !extra || extra.tipo === 'imagen';
        $('[data-sel-grupo="tam"]').hidden = !extra || extra.tipo !== 'texto';
        if (extra && extra.tipo !== 'imagen') color.value = extra.fill;
        if (extra?.tipo === 'texto') tam.value = String(extra.fontSize);
    }

    const extraSeleccionado = () => {
        const o = canvas.getActiveObject();
        const e = especExtra(o);
        return e ? { o, e } : null;
    };

    function eliminarSeleccion() {
        const s = extraSeleccionado();
        if (!s) return;
        estado.extras[estado.formato] = extrasActuales().filter((e) => e !== s.e);
        canvas.discardActiveObject();
        marcarSinGuardar();
        reconstruir();
    }

    $$('[data-anadir]').forEach((b) => {
        b.addEventListener('click', () => {
            if (b.dataset.anadir === 'imagen') $('[data-f="archivoExtra"]').click();
            else anadir(b.dataset.anadir);
        });
    });
    $('[data-f="archivoExtra"]').addEventListener('change', (ev) => {
        const f = ev.target.files?.[0];
        ev.target.value = '';
        if (f) anadir('imagen', URL.createObjectURL(f));
    });

    $$('[data-sel-accion]').forEach((b) => {
        b.addEventListener('click', () => {
            const s = extraSeleccionado();
            if (!s) return;
            const lista = extrasActuales();
            const accion = b.dataset.selAccion;
            if (accion === 'eliminar') return eliminarSeleccion();
            if (accion === 'duplicar') {
                const copia = { ...s.e, id: idNuevo(), left: s.o.left + 30, top: s.o.top + 30 };
                lista.push(copia);
                seleccionPendiente = nombreExtra(copia);
            } else {
                // El orden del arreglo es el orden de apilado.
                lista.splice(lista.indexOf(s.e), 1);
                if (accion === 'frente') lista.push(s.e);
                else lista.unshift(s.e);
                seleccionPendiente = nombreExtra(s.e);
            }
            marcarSinGuardar();
            reconstruir();
        });
    });
    $('[data-sel="color"]').addEventListener('input', (ev) => {
        const s = extraSeleccionado();
        if (!s) return;
        s.e.fill = ev.target.value;
        s.o.set('fill', s.e.fill);
        canvas.requestRenderAll();
        marcarSinGuardar();
    });
    $('[data-sel="tam"]').addEventListener('input', (ev) => {
        const s = extraSeleccionado();
        if (!s || s.e.tipo !== 'texto') return;
        s.e.fontSize = Number(ev.target.value);
        s.o.set('fontSize', s.e.fontSize);
        s.o.initDimensions();
        s.o.setCoords();
        canvas.requestRenderAll();
        marcarSinGuardar();
    });
    document.addEventListener('keydown', (ev) => {
        if (ev.key !== 'Delete' && ev.key !== 'Backspace') return;
        if (!raiz.isConnected || /^(INPUT|TEXTAREA|SELECT)$/.test(ev.target.tagName) || ev.target.isContentEditable) return;
        const o = canvas.getActiveObject();
        if (o?.isEditing) return;
        if (extraSeleccionado()) {
            ev.preventDefault();
            eliminarSeleccion();
        }
    });

    function sincronizarZoomFoto() {
        const foto = canvas.getObjects().find((o) => o.name === 'foto');
        const control = $('[data-f="fotoZoom"]');
        if (!control) return;
        control.disabled = !foto || !contexto.base;
        if (foto && contexto.base) control.value = String(Math.min(Math.max(foto.scaleX / contexto.base.escala, 1), 3));
    }

    // ------------------------------------------------------------------
    // Avisos dinámicos (calidad de la foto, logo, contraste…)
    // ------------------------------------------------------------------
    const avisosAbiertos = new Set();
    function avisos() {
        const lista = [];
        const f = formato();
        const foto = canvas.getObjects().find((o) => o.name === 'foto');

        if (foto) {
            const natural = foto.getElement().naturalWidth;
            const necesario = Math.round(foto.getScaledWidth() * f.escala);
            if (natural < necesario * 0.85) {
                lista.push(['alto', 'Foto de baja resolución', `La foto es de baja resolución para este formato: tiene ${natural} px de ancho y haría falta ≈ ${necesario} px. Se verá borrosa; usa una foto más grande.`]);
            }
        } else if (!fotoActual() && esVisible('foto')) {
            lista.push(['medio', 'Sin foto', 'Este taller no tiene foto. Elige otra en "Foto" o súbela desde tu equipo.']);
        }

        const lg = logoUrl();
        if (!esVisible('logo')) lg.modo = 'ninguno';
        if (lg.modo === 'texto') lista.push(['medio', 'Todavía no hay logo', 'Todavía no hay logo: se usa el nombre como texto. Sube un PNG transparente en Ajustes de la web → Marca.']);
        if (lg.modo?.startsWith('tinte')) lista.push(['bajo', 'Logo teñido automáticamente', 'No hay versión clara/oscura del logo: se ha teñido automáticamente. Sube las dos versiones en Ajustes de la web → Marca para un resultado más fiel.']);
        if (contraste(estado.colores.qrDark, estado.colores.qrLight) < 4) lista.push(['alto', 'QR con poco contraste', 'El QR tiene poco contraste y puede no leerse. Usa un color oscuro sobre uno claro.']);
        if (contraste(estado.colores.bg, estado.colores.text) < 4.5) lista.push(['medio', 'Texto con poco contraste', 'El color del texto tiene poco contraste con el fondo.']);
        if (f.grande && /Android|iPhone|iPad|Mobile/i.test(navigator.userAgent)) lista.push(['medio', 'Exportación pesada en móvil', 'Estás en un móvil: exportar este formato de imprenta puede ir lento o fallar en móviles antiguos. Mejor desde un ordenador.']);
        if (config.local) lista.push(['bajo', 'QR con dirección local', 'El QR apunta a la dirección local (APP_URL). No se abrirá desde un móvil hasta que la web esté publicada.']);
        if (!config.publicado) lista.push(['medio', 'Contenido en borrador', 'Este contenido está en borrador: la página del QR dará error 404 hasta que lo publiques.']);

        const caja = $('[data-avisos]');
        caja.innerHTML = '';
        lista.forEach(([nivel, titulo, mensaje]) => {
            const li = document.createElement('li');
            const det = document.createElement('details');
            det.className = `tarjeta-nota tarjeta-nota--${nivel}`;
            det.open = avisosAbiertos.has(titulo);
            det.addEventListener('toggle', () => (det.open ? avisosAbiertos.add(titulo) : avisosAbiertos.delete(titulo)));
            const resumen = document.createElement('summary');
            resumen.textContent = titulo;
            const p = document.createElement('p');
            p.textContent = mensaje;
            det.append(resumen, p);
            li.appendChild(det);
            caja.appendChild(li);
        });
        caja.hidden = lista.length === 0;
        $('[data-avisos-titulo]').hidden = lista.length === 0;
        const insignia = $('[data-avisos-n]');
        insignia.hidden = lista.length === 0;
        insignia.textContent = String(lista.length);
        insignia.classList.toggle('tarjeta-insignia--alto', lista.some(([nivel]) => nivel === 'alto'));
        insignia.setAttribute('aria-label', `${lista.length} avisos`);
    }

    // ------------------------------------------------------------------
    // Controles del panel lateral
    // ------------------------------------------------------------------
    let temporizador;
    const pedirReconstruccion = (espera = 220) => {
        clearTimeout(temporizador);
        temporizador = setTimeout(reconstruir, espera);
    };
    const marcarSinGuardar = () => {
        $('[data-estado-guardado]').textContent = 'Cambios sin guardar';
    };

    const selFormato = $('[data-f="formato"]');
    FORMATOS.reduce((grupos, f) => {
        let g = grupos.find((x) => x.label === f.grupo);
        if (!g) {
            g = document.createElement('optgroup');
            g.label = f.grupo;
            grupos.push(g);
            selFormato.appendChild(g);
        }
        g.appendChild(new Option(f.nombre, f.id, false, f.id === estado.formato));
        return grupos;
    }, []);
    selFormato.addEventListener('change', () => {
        estado.formato = selFormato.value;
        ajustarZoom();
        actualizarPlantillas();
        reconstruir();
        marcarSinGuardar();
    });

    const cajaPlantillas = $('[data-plantillas]');
    PLANTILLAS.forEach((p) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'tarjeta-plantilla';
        b.dataset.id = p.id;
        b.innerHTML = `<strong></strong><span></span>`;
        b.querySelector('strong').textContent = p.nombre;
        b.querySelector('span').textContent = p.texto;
        b.addEventListener('click', () => {
            estado.plantilla = p.id;
            actualizarPlantillas();
            reconstruir();
            marcarSinGuardar();
        });
        cajaPlantillas.appendChild(b);
    });
    function actualizarPlantillas() {
        const horizontal = formato().w > formato().h * 1.15;
        $$('.tarjeta-plantilla').forEach((b) => {
            b.setAttribute('aria-pressed', String(b.dataset.id === estado.plantilla));
            b.disabled = horizontal;
        });
        $('[data-plantilla-nota]').hidden = !horizontal;
        actualizarChecklist();
    }

    // Textos
    ['etiqueta', 'titulo', 'linea1', 'linea2', 'url', 'qr'].forEach((clave) => {
        const input = $(`[data-f="${clave}"]`);
        input.value = estado.textos[clave] ?? '';
        input.addEventListener('input', () => {
            estado.textos[clave] = input.value;
            pedirReconstruccion();
            marcarSinGuardar();
        });
    });

    // Colores
    const cajaPaletas = $('[data-paletas]');
    Object.entries(PALETAS).forEach(([id, p]) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'tarjeta-paleta';
        b.title = p.nombre;
        b.setAttribute('aria-label', `Paleta ${p.nombre}`);
        b.style.setProperty('--bg', p.bg);
        b.style.setProperty('--tx', p.text);
        b.style.setProperty('--ac', p.accent);
        b.innerHTML = '<i></i><i></i><i></i>';
        b.addEventListener('click', () => {
            Object.assign(estado.colores, { bg: p.bg, text: p.text, accent: p.accent });
            sincronizarColores();
            reconstruir();
            marcarSinGuardar();
        });
        cajaPaletas.appendChild(b);
    });
    const coloresInputs = ['bg', 'text', 'accent', 'qrDark', 'qrLight'];
    function sincronizarColores() {
        coloresInputs.forEach((k) => {
            $(`[data-f="color-${k}"]`).value = estado.colores[k];
        });
    }
    coloresInputs.forEach((k) => {
        $(`[data-f="color-${k}"]`).addEventListener('input', (e) => {
            estado.colores[k] = e.target.value;
            pedirReconstruccion(120);
            marcarSinGuardar();
        });
    });
    $('[data-accion="marca"]').addEventListener('click', () => {
        Object.assign(estado.colores, PALETAS.crema, { qrDark: '#141414', qrLight: '#FFFFFF' });
        sincronizarColores();
        reconstruir();
        marcarSinGuardar();
    });
    sincronizarColores();

    // Logo
    const selLogo = $('[data-f="logo"]');
    selLogo.value = estado.logo;
    selLogo.addEventListener('change', () => {
        estado.logo = selLogo.value;
        reconstruir();
        marcarSinGuardar();
    });

    // Foto
    const selFoto = $('[data-f="foto"]');
    config.fotos.forEach((f) => selFoto.appendChild(new Option(f.etiqueta, f.id, false, f.id === estado.foto)));
    selFoto.appendChild(new Option('Subir otra desde mi equipo…', 'subida'));
    const archivo = $('[data-f="archivo"]');
    selFoto.addEventListener('change', () => {
        if (selFoto.value === 'subida') {
            archivo.click();
            selFoto.value = estado.foto === 'subida' ? 'subida-activa' : estado.foto ?? '';
            return;
        }
        estado.foto = selFoto.value === 'subida-activa' ? 'subida' : selFoto.value;
        delete overridesActuales().foto;
        reconstruir();
        marcarSinGuardar();
    });
    archivo.addEventListener('change', () => {
        const f = archivo.files?.[0];
        if (!f) return;
        estado.fotoSubida = URL.createObjectURL(f);
        estado.foto = 'subida';
        [...selFoto.options].filter((o) => o.value === 'subida-activa').forEach((o) => o.remove());
        selFoto.add(new Option(`Subida: ${f.name}`, 'subida-activa'), 0);
        selFoto.value = 'subida-activa';
        delete overridesActuales().foto;
        reconstruir();
        marcarSinGuardar();
    });
    $('[data-f="fotoZoom"]').addEventListener('input', (e) => {
        const foto = canvas.getObjects().find((o) => o.name === 'foto');
        if (!foto || !contexto.base) return;
        const r = contexto.marco;
        const s = contexto.base.escala * Number(e.target.value);
        foto.set({ scaleX: s, scaleY: s, left: r.x + r.w / 2 - (foto.width * s) / 2, top: r.y + r.h / 2 - (foto.height * s) / 2 });
        foto.setCoords();
        overridesActuales().foto = { left: foto.left, top: foto.top, scaleX: s, scaleY: s };
        canvas.requestRenderAll();
        avisos();
        marcarSinGuardar();
    });

    // Guías
    $('[data-f="guias"]').addEventListener('change', (e) => {
        estado.guias = e.target.checked;
        reconstruir();
    });

    // Elementos: lienzo en blanco y checklist de piezas
    const listaElementos = $('[data-checklist]');
    ELEMENTOS.forEach(([id, etiqueta]) => {
        const li = document.createElement('li');
        li.dataset.elemento = id;
        const label = document.createElement('label');
        label.className = 'tarjeta-campo tarjeta-campo--check';
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.dataset.check = id;
        input.addEventListener('change', () => {
            const actuales = estado.visibles ?? ELEMENTOS.map(([n]) => n);
            estado.visibles = input.checked ? [...actuales, id] : actuales.filter((n) => n !== id);
            if (input.checked) seleccionPendiente = id;
            actualizarChecklist();
            reconstruir();
            marcarSinGuardar();
        });
        const span = document.createElement('span');
        span.textContent = etiqueta;
        label.append(input, span);
        li.appendChild(label);
        listaElementos.appendChild(li);
    });
    function actualizarChecklist() {
        const d = disposicion(formato());
        $$('[data-check]').forEach((i) => (i.checked = esVisible(i.dataset.check)));
        // En "tipográfica" el fondo ya es el color de la tarjeta: no hay franja aparte.
        $('[data-elemento="zona"]').hidden = estado.plantilla === 'tipografica' && !d.horizontal;
        $('[data-accion="blanco"]').disabled = estado.visibles?.length === 0;
        $('[data-accion="todo"]').disabled = estado.visibles === null;
        $('[data-checklist-estado]').textContent = estado.visibles === null
            ? 'Se muestran todas las piezas.'
            : `${estado.visibles.length} de ${ELEMENTOS.length} piezas en la tarjeta.`;
    }
    $('[data-accion="blanco"]').addEventListener('click', () => {
        estado.visibles = [];
        canvas.discardActiveObject();
        actualizarChecklist();
        reconstruir();
        marcarSinGuardar();
    });
    $('[data-accion="todo"]').addEventListener('click', () => {
        estado.visibles = null;
        actualizarChecklist();
        reconstruir();
        marcarSinGuardar();
    });

    // Reorganizar
    $('[data-accion="reorganizar"]').addEventListener('click', () => {
        delete estado.overrides[claveOverrides()];
        reconstruir();
        marcarSinGuardar();
    });

    // Descargar PNG
    $('[data-accion="descargar"]').addEventListener('click', async () => {
        const boton = $('[data-accion="descargar"]');
        const f = formato();
        boton.disabled = true;
        const guias = canvas.getObjects().filter((o) => o.name === 'guia');
        try {
            canvas.discardActiveObject();
            guias.forEach((g) => (g.visible = false));
            const lienzo = canvas.toCanvasElement(f.escala);
            const blob = await new Promise((resolver) => lienzo.toBlob(resolver, 'image/png'));
            if (!blob) throw new Error('El navegador no pudo crear la imagen (¿formato demasiado grande?).');
            const enlace = document.createElement('a');
            enlace.href = URL.createObjectURL(blob);
            enlace.download = `${config.archivo}-${f.id}.png`;
            enlace.click();
            setTimeout(() => URL.revokeObjectURL(enlace.href), 4000);
        } catch (error) {
            window.alert(error.message || 'No se pudo generar la imagen.');
        } finally {
            guias.forEach((g) => (g.visible = true));
            ajustarZoom();
            boton.disabled = false;
        }
    });

    // Guardar composición
    $('[data-accion="guardar"]').addEventListener('click', async () => {
        const boton = $('[data-accion="guardar"]');
        boton.disabled = true;
        try {
            await guardar({
                formato: estado.formato,
                plantilla: estado.plantilla,
                textos: estado.textos,
                colores: estado.colores,
                logo: estado.logo,
                foto: estado.foto === 'subida' ? config.fotos[0]?.id ?? null : estado.foto,
                overrides: estado.overrides,
                visibles: estado.visibles,
                // Las imágenes añadidas viven solo en este navegador (enlace temporal): no se guardan.
                extras: Object.fromEntries(Object.entries(estado.extras).map(([k, v]) => [k, v.filter((e) => e.tipo !== 'imagen')])),
            });
            $('[data-estado-guardado]').textContent = 'Guardado';
        } finally {
            boton.disabled = false;
        }
    });

    window.addEventListener('resize', ajustarZoom);
    if (window.ResizeObserver) new ResizeObserver(ajustarZoom).observe(marco);

    // ------------------------------------------------------------------
    // Arranque: esperar a las tipografías antes de medir el texto
    // ------------------------------------------------------------------
    Promise.all([
        document.fonts.load(`400 40px ${FUENTE_TITULO}`),
        document.fonts.load(`italic 400 40px ${FUENTE_TITULO}`),
        document.fonts.load(`600 40px ${FUENTE_TEXTO}`),
        document.fonts.load(`500 40px ${FUENTE_TEXTO}`),
    ])
        .catch(() => {})
        .then(() => {
            estado.guias = false;
            actualizarPlantillas();
            ajustarZoom();
            return reconstruir();
        })
        .then(() => {
            $('[data-cargando]')?.setAttribute('hidden', '');
        });
}

window.iniciarTarjetas = iniciarTarjetas;
