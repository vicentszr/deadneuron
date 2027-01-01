// script.js: se carga en todas las páginas. Cada bloque comprueba
// primero que los elementos que usa existen en la página actual.
//
// Todo lo que usa Fetch es una mejora: si JavaScript está desactivado,
// los formularios siguen funcionando con un envío normal (POST + recarga).

'use strict';   // modo estricto (UD5): convierte en errores los descuidos que JavaScript dejaría pasar

// ---------------------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------------------

// Token CSRF de la sesión (está en <meta name="csrf"> de la cabecera).
const CSRF = document.querySelector('meta[name="csrf"]')?.content || '';

// Petición JSON al servidor. Devuelve los datos o lanza un Error con el mensaje
// del servidor. Comprueba response.ok: fetch no falla con un 400 o un 500.
async function pedirJson(url, opciones = {}) {
    const respuesta = await fetch(url, {
        ...opciones,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': CSRF,
            ...(opciones.headers || {}),
        },
    });
    let datos = {};
    try {
        datos = await respuesta.json();
    } catch {
        // La respuesta no era JSON (por ejemplo, un error de PHP).
    }
    if (!respuesta.ok || datos.ok === false) {
        throw new Error(datos.error || `Error ${respuesta.status} del servidor.`);
    }
    return datos;
}

// "2026-12-16 18:42:36" -> "16/12/2026 18:42" (mismo formato que en PHP)
function fechaCorta(fecha) {
    const [dia, hora] = fecha.split(' ');
    const [a, m, d] = dia.split('-');
    return `${d}/${m}/${a} ${hora.slice(0, 5)}`;
}

// Crea un elemento con clase y texto. Se usa textContent, nunca innerHTML,
// para que el texto que escriben los usuarios no se interprete como HTML (XSS).
function crear(etiqueta, clase = '', texto = '') {
    const elemento = document.createElement(etiqueta);
    if (clase) elemento.className = clase;
    if (texto) elemento.textContent = texto;
    return elemento;
}

// ---------------------------------------------------------------------------
// 1. Saludo de bienvenida (portada)
// ---------------------------------------------------------------------------
const bienvenido = document.getElementById('bienvenido');
if (bienvenido) {
    const hora = new Date().getHours();
    let saludo;
    if (hora < 14) {
        saludo = '¡Buenos días!';
    } else if (hora < 21) {
        saludo = '¡Buenas tardes!';
    } else {
        saludo = '¡Buenas noches!';
    }
    bienvenido.textContent = saludo + ' Bienvenido al blog de deadneuron.';
}

// ---------------------------------------------------------------------------
// 2. Modo claro y oscuro
//    Se guarda en una cookie "tema" durante un año. PHP la lee en
//    cabecera.php ($_COOKIE) y pone la clase "claro" en el <body> antes de
//    enviar la página, así no hay un parpadeo del tema oscuro al cargar.
// ---------------------------------------------------------------------------
const botonTema = document.getElementById('tema');
if (botonTema) {
    // registro.html es una página estática (PHP no la procesa), así que allí
    // se lee la cookie desde JavaScript para aplicar el tema guardado.
    if (document.cookie.split('; ').includes('tema=claro')) {
        document.body.classList.add('claro');
        botonTema.textContent = 'Modo oscuro';
    }
    botonTema.addEventListener('click', () => {
        const claro = document.body.classList.toggle('claro');
        botonTema.textContent = claro ? 'Modo oscuro' : 'Modo claro';
        const unAnio = 60 * 60 * 24 * 365;
        document.cookie = `tema=${claro ? 'claro' : 'oscuro'}; max-age=${unAnio}; path=/; SameSite=Lax`;
    });
}

// ---------------------------------------------------------------------------
// 3. Menú plegable en el móvil
// ---------------------------------------------------------------------------
const botonMenu = document.getElementById('menu');
if (botonMenu) {
    botonMenu.addEventListener('click', () => {
        const cabecera = botonMenu.closest('.cabecera');
        const abierta = cabecera.classList.toggle('abierta');
        botonMenu.setAttribute('aria-expanded', abierta ? 'true' : 'false');
    });
}

// ---------------------------------------------------------------------------
// 4. Buscador en vivo de hilos del agente (Fetch GET a api/hilos.php)
// ---------------------------------------------------------------------------
function crearTarjeta(hilo) {
    const tarjeta = crear('article', 'tarjeta');
    const titulo = crear('h3');
    const enlace = crear('a', '', hilo.titulo);
    enlace.href = hilo.url;
    titulo.append(enlace);
    tarjeta.append(
        titulo,
        crear('p', 'meta', `${hilo.autor} · ${fechaCorta(hilo.fecha)}`),
        crear('p', '', hilo.resumen),
        crear('p', 'contadores', `${hilo.total_comentarios} comentarios · ${hilo.total_me_gusta} me gusta`),
    );
    return tarjeta;
}

const buscador = document.getElementById('buscador');
if (buscador) {
    const rejilla = document.querySelector('#agente .rejilla');
    const sinResultados = document.getElementById('sin-resultados');
    let espera;
    let ultimaBusqueda = 0;

    buscador.addEventListener('input', () => {
        // Se espera 300 ms desde la última tecla para no hacer una petición por letra.
        clearTimeout(espera);
        espera = setTimeout(async () => {
            const numero = ++ultimaBusqueda;
            const texto = buscador.value.trim();
            try {
                const datos = await pedirJson(`api/hilos.php?tipo=agente&limite=24&q=${encodeURIComponent(texto)}`, { method: 'GET' });
                if (numero !== ultimaBusqueda) return;   // llegó tarde una búsqueda anterior
                rejilla.replaceChildren(...datos.hilos.map(crearTarjeta));
                sinResultados.textContent = 'No hay hilos con ese texto.';
                sinResultados.hidden = datos.total > 0;
            } catch (error) {
                sinResultados.textContent = 'No se ha podido buscar: ' + error.message;
                sinResultados.hidden = false;
            }
        }, 300);
    });
}

// ---------------------------------------------------------------------------
// 5. Confirmar antes de borrar (formularios normales)
// ---------------------------------------------------------------------------
document.querySelectorAll('form[data-confirmar]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (!confirm(form.dataset.confirmar)) {
            e.preventDefault();
        }
    });
});

// ---------------------------------------------------------------------------
// 6. Validación del formulario de nuevo hilo
// ---------------------------------------------------------------------------
const formHilo = document.getElementById('form-hilo');
if (formHilo) {
    formHilo.addEventListener('submit', (e) => {
        let ok = true;
        const campos = [
            ['titulo', (v) => v.length >= 5 && v.length <= 150, 'Entre 5 y 150 caracteres'],
            ['contenido', (v) => v.length >= 20, 'Escribe al menos 20 caracteres'],
            ['fuente_url', (v) => v === '' || /^https?:\/\/\S+$/i.test(v), 'Debe empezar por http:// o https://'],
        ];
        campos.forEach(([id, regla, mensaje]) => {
            const input = document.getElementById(id);
            const error = input.parentElement.querySelector('.error');
            const valido = regla(input.value.trim());
            error.textContent = valido ? '' : mensaje;
            if (!valido) ok = false;
        });
        if (!ok) e.preventDefault();
    });
}

// ---------------------------------------------------------------------------
// 7. LIKE sin recargar (Fetch POST a api/me_gusta.php)
// ---------------------------------------------------------------------------
const formMeGusta = document.getElementById('form-me-gusta');
if (formMeGusta) {
    const boton = formMeGusta.querySelector('button');
    const total = document.getElementById('total-me-gusta');

    formMeGusta.addEventListener('submit', async (e) => {
        e.preventDefault();
        boton.disabled = true;
        try {
            const datos = await pedirJson('api/me_gusta.php', {
                method: 'POST',
                body: JSON.stringify({ hilo_id: Number(formMeGusta.hilo_id.value) }),
            });
            boton.classList.toggle('activo', datos.activo);
            boton.setAttribute('aria-pressed', datos.activo ? 'true' : 'false');
            total.textContent = datos.total;
        } catch (error) {
            alert('No se ha podido guardar el LIKE: ' + error.message);
        } finally {
            boton.disabled = false;
        }
    });
}

// ---------------------------------------------------------------------------
// 8. Comentarios sin recargar (Fetch GET y POST a api/comentarios.php)
// ---------------------------------------------------------------------------
const lista = document.getElementById('lista-comentarios');
if (lista) {
    const hiloId = Number(lista.dataset.hilo);
    const conSesion = lista.dataset.sesion === '1';
    const totalComentarios = document.getElementById('total-comentarios');
    const sinComentarios = document.getElementById('sin-comentarios');
    const formComentar = document.getElementById('comentar');
    const botonRecargar = document.getElementById('recargar-comentarios');

    // Mismo HTML que genera hilo.php para cada comentario.
    function crearComentario(c) {
        const articulo = crear('article', 'comentario' + (c.del_agente ? ' del-agente' : ''));
        articulo.id = 'c' + c.id;

        const meta = crear('p', 'meta');
        meta.append(crear('strong', '', c.autor), ` · ${fechaCorta(c.fecha)}`);
        const acciones = crear('div', 'acciones');

        if (conSesion) {
            const responder = crear('a', '', 'Responder');
            responder.href = `hilo.php?id=${hiloId}&responder=${c.id}#comentar`;
            responder.dataset.responder = c.id;
            responder.dataset.autor = c.autor;
            acciones.append(responder);
        }
        if (c.puede_borrar) {
            const form = crear('form', 'en-linea form-borrar');
            form.method = 'post';
            form.action = 'eliminar.php';
            form.dataset.id = c.id;
            const boton = crear('button', 'enlace peligro', 'Borrar');
            boton.type = 'submit';
            form.append(boton);
            acciones.append(form);
        }
        articulo.append(meta, crear('p', 'texto', c.contenido), acciones);
        return articulo;
    }

    // Coloca un comentario: al final si es nuevo, o tras su comentario padre.
    function colocar(comentario, padreId) {
        const padre = padreId ? document.getElementById('c' + padreId) : null;
        if (!padre) {
            lista.append(comentario);
            return;
        }
        let respuestas = padre.nextElementSibling;
        if (!respuestas || !respuestas.classList.contains('respuestas')) {
            // Si el padre ya es una respuesta, se añade en el mismo bloque.
            if (padre.parentElement.classList.contains('respuestas')) {
                padre.parentElement.append(comentario);
                return;
            }
            respuestas = crear('div', 'respuestas');
            padre.after(respuestas);
        }
        respuestas.append(comentario);
    }

    function actualizarTotal(total) {
        totalComentarios.textContent = total;
        sinComentarios.hidden = total > 0;
    }

    // Vuelve a pintar todos los comentarios con lo que devuelve el servidor (GET).
    async function recargar() {
        try {
            const datos = await pedirJson(`api/comentarios.php?hilo=${hiloId}`, { method: 'GET' });
            lista.replaceChildren();
            datos.comentarios.forEach((c) => colocar(crearComentario(c), c.padre_id));
            actualizarTotal(datos.total);
            botonRecargar.hidden = true;
        } catch (error) {
            alert('No se han podido cargar los comentarios: ' + error.message);
        }
    }
    botonRecargar.addEventListener('click', recargar);

    // Cada 30 segundos se mira si hay comentarios nuevos (por ejemplo,
    // la respuesta del agente) y se ofrece cargarlos sin recargar la página.
    setInterval(async () => {
        if (document.hidden) return;
        try {
            const datos = await pedirJson(`api/comentarios.php?hilo=${hiloId}`, { method: 'GET' });
            botonRecargar.hidden = datos.total === lista.querySelectorAll('.comentario').length;
        } catch {
            // Sin conexión: se vuelve a intentar en el siguiente ciclo.
        }
    }, 30000);

    // Responder y borrar: un solo manejador para todos los comentarios,
    // también para los que se añaden después (delegación de eventos).
    lista.addEventListener('click', (e) => {
        const enlace = e.target.closest('[data-responder]');
        if (!enlace || !formComentar) return;
        e.preventDefault();
        formComentar.padre_id.value = enlace.dataset.responder;
        document.getElementById('respondiendo-a').textContent = enlace.dataset.autor;
        document.getElementById('respondiendo').hidden = false;
        formComentar.contenido.focus();
    });

    lista.addEventListener('submit', async (e) => {
        const form = e.target.closest('.form-borrar');
        if (!form) return;
        e.preventDefault();
        if (!confirm('¿Borrar este comentario y sus respuestas?')) return;
        try {
            await pedirJson('api/comentarios.php', {
                method: 'POST',
                body: JSON.stringify({ accion: 'borrar', id: Number(form.dataset.id) }),
            });
            // La base borra también las respuestas (ON DELETE CASCADE), estén donde
            // estén en la página: se vuelve a pintar la lista con lo que queda.
            await recargar();
        } catch (error) {
            alert('No se ha podido borrar: ' + error.message);
        }
    });

    if (formComentar) {
        const texto = formComentar.contenido;
        const error = texto.parentElement.querySelector('.error');
        const aviso = document.getElementById('aviso-comentario');
        const boton = formComentar.querySelector('button[type="submit"]');

        document.getElementById('cancelar-respuesta').addEventListener('click', (e) => {
            e.preventDefault();
            formComentar.padre_id.value = '';
            document.getElementById('respondiendo').hidden = true;
        });

        formComentar.addEventListener('submit', async (e) => {
            e.preventDefault();
            const contenido = texto.value.trim();
            error.textContent = '';
            aviso.textContent = '';
            if (contenido.length < 1 || contenido.length > 2000) {
                error.textContent = 'El comentario debe tener entre 1 y 2000 caracteres.';
                return;
            }
            boton.disabled = true;
            try {
                const padreId = formComentar.padre_id.value ? Number(formComentar.padre_id.value) : null;
                const datos = await pedirJson('api/comentarios.php', {
                    method: 'POST',
                    body: JSON.stringify({ hilo_id: hiloId, contenido, padre_id: padreId }),
                });
                const nuevo = crearComentario(datos.comentario);
                nuevo.classList.add('nuevo');
                colocar(nuevo, datos.comentario.padre_id);
                actualizarTotal(lista.querySelectorAll('.comentario').length);
                nuevo.scrollIntoView({ behavior: 'smooth', block: 'center' });

                texto.value = '';
                formComentar.padre_id.value = '';
                document.getElementById('respondiendo').hidden = true;
                aviso.textContent = /@deadneuron/i.test(contenido)
                    ? 'Comentario publicado. El agente responderá en este hilo.'
                    : 'Comentario publicado.';
            } catch (err) {
                error.textContent = err.message;
            } finally {
                boton.disabled = false;
            }
        });
    }
}
