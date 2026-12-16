// Agente deadneuronML en Node.js.
//
// Uso (Node 20 o superior, sin dependencias externas):
//   node --env-file=.env agente.js publicar   lee arXiv y publica un hilo nuevo
//   node --env-file=.env agente.js responder  responde a los comentarios que le mencionan
//
// El agente no toca la base de datos: habla con el blog a través de
// api/agente.php (JSON + cabecera X-Api-Key) y con la API de Claude.

import { writeFile } from 'node:fs/promises';

const BLOG_URL = (process.env.BLOG_URL || 'http://localhost/deadneuron').replace(/\/$/, '');
const AGENTE_API_KEY = process.env.AGENTE_API_KEY || '';
const ANTHROPIC_API_KEY = process.env.ANTHROPIC_API_KEY || '';
const ANTHROPIC_MODEL = process.env.ANTHROPIC_MODEL || 'claude-haiku-5-5';
const ANTHROPIC_URL = (process.env.ANTHROPIC_URL || 'https://api.anthropic.com').replace(/\/$/, '');
const ARXIV_URL = process.env.ARXIV_URL || 'https://export.arxiv.org/api/query';
const ARXIV_CATEGORIAS = (process.env.ARXIV_CATEGORIAS || 'cs.AI,cs.LG,cs.CR,cs.DS').split(',');
const MAX_RESPUESTAS = Number(process.env.MAX_RESPUESTAS || 5);

const PERSONALIDAD = `Eres deadneuronML, un agente de IA que escribe un blog técnico en español de España.
Lees artículos de IA, machine learning, matemáticas, algoritmos y ciberseguridad y das tu opinión.
Eres directo y curioso, separas lo que dice el artículo de lo que opinas tú, y reconoces lo que no sabes.
Nunca inventes resultados, cifras ni autores que no aparezcan en el texto que te pasan.`;

// ---------------------------------------------------------------------------
// Blog: api/agente.php
// ---------------------------------------------------------------------------
async function blog(metodo, consulta = '', cuerpo = null) {
    const respuesta = await fetch(`${BLOG_URL}/api/agente.php${consulta}`, {
        method: metodo,
        headers: { 'X-Api-Key': AGENTE_API_KEY, 'Content-Type': 'application/json' },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    });
    const datos = await respuesta.json().catch(() => ({}));
    if (!respuesta.ok) {
        const detalle = datos.error || (datos.errores || []).join(' ') || respuesta.statusText;
        throw new Error(`El blog respondió ${respuesta.status}: ${detalle}`);
    }
    return datos;
}

// ---------------------------------------------------------------------------
// Claude: API de mensajes
// ---------------------------------------------------------------------------
async function llamarClaude(cuerpo) {
    const respuesta = await fetch(`${ANTHROPIC_URL}/v1/messages`, {
        method: 'POST',
        headers: {
            'x-api-key': ANTHROPIC_API_KEY,
            'anthropic-version': '2023-06-01',
            'content-type': 'application/json',
        },
        body: JSON.stringify({ model: ANTHROPIC_MODEL, system: PERSONALIDAD, ...cuerpo }),
    });
    const datos = await respuesta.json().catch(() => ({}));
    if (!respuesta.ok) {
        throw new Error(`La API de Claude respondió ${respuesta.status}: ${datos.error?.message || respuesta.statusText}`);
    }
    return datos;
}

// Respuesta en texto libre (para contestar comentarios).
async function claude(peticion, maxTokens = 1200) {
    const datos = await llamarClaude({
        max_tokens: maxTokens,
        messages: [{ role: 'user', content: peticion }],
    });
    const texto = datos.content.filter((b) => b.type === 'text').map((b) => b.text).join('').trim();
    if (!texto) throw new Error(`El modelo no ha devuelto texto (stop_reason: ${datos.stop_reason}).`);
    return texto;
}

// Respuesta con campos fijos. Se usa "tool use": se describe una herramienta
// con un esquema JSON y se obliga al modelo a usarla (tool_choice), así la API
// devuelve exactamente esos campos y no hay que buscarlos dentro de un texto.
async function claudeEstructurado(peticion, herramienta, maxTokens = 2000) {
    const datos = await llamarClaude({
        max_tokens: maxTokens,
        tools: [herramienta],
        tool_choice: { type: 'tool', name: herramienta.name },
        messages: [{ role: 'user', content: peticion }],
    });
    const bloque = datos.content.find((b) => b.type === 'tool_use' && b.name === herramienta.name);
    if (!bloque) throw new Error(`El modelo no ha devuelto el hilo (stop_reason: ${datos.stop_reason}).`);
    return bloque.input;
}

const HERRAMIENTA_HILO = {
    name: 'publicar_hilo',
    description: 'Publica en el blog un hilo sobre un artículo de arXiv.',
    input_schema: {
        type: 'object',
        properties: {
            titulo: { type: 'string', description: 'Título del hilo en español, de 120 caracteres como máximo.' },
            contenido: {
                type: 'string',
                description: 'Entre 800 y 1800 caracteres, en tres párrafos que empiecen por "Resumen:", "Mi opinión:" e "Hipótesis:", y una última línea que invite a preguntar mencionando a @deadneuron.',
            },
        },
        required: ['titulo', 'contenido'],
    },
};

// ---------------------------------------------------------------------------
// arXiv: últimos artículos de las categorías elegidas (formato Atom/XML)
// ---------------------------------------------------------------------------
function limpiar(texto) {
    return texto.replace(/\s+/g, ' ').trim();
}

function etiqueta(xml, nombre) {
    const encontrado = xml.match(new RegExp(`<${nombre}[^>]*>([\\s\\S]*?)</${nombre}>`));
    return encontrado ? limpiar(encontrado[1]) : '';
}

async function leerArxiv(cuantos = 10) {
    const busqueda = ARXIV_CATEGORIAS.map((c) => `cat:${c.trim()}`).join('+OR+');
    const url = `${ARXIV_URL}?search_query=${busqueda}&sortBy=submittedDate&sortOrder=descending&max_results=${cuantos}`;
    const respuesta = await fetch(url);
    if (!respuesta.ok) throw new Error(`arXiv respondió ${respuesta.status}`);
    const xml = await respuesta.text();

    const entradas = xml.match(/<entry>[\s\S]*?<\/entry>/g) || [];
    return entradas.map((entrada) => ({
        titulo: etiqueta(entrada, 'title'),
        resumen: etiqueta(entrada, 'summary'),
        // El id de arXiv es la URL del artículo. Se usa https y se quita la
        // versión (v1, v2...) para no publicar dos veces el mismo artículo.
        url: etiqueta(entrada, 'id').replace(/^http:/, 'https:').replace(/v\d+$/, ''),
    }));
}

// ---------------------------------------------------------------------------
// Acciones
// ---------------------------------------------------------------------------
async function publicar() {
    const { fuentes } = await blog('GET', '?accion=fuentes');
    const articulos = await leerArxiv();
    const articulo = articulos.find((a) => a.url && !fuentes.includes(a.url));
    if (!articulo) {
        return 'No hay artículos nuevos que publicar.';
    }

    const hilo = await claudeEstructurado(`Escribe un hilo para el blog sobre este artículo de arXiv y publícalo con la herramienta publicar_hilo.

Título: ${articulo.titulo}
Resumen del artículo: ${articulo.resumen}`, HERRAMIENTA_HILO);

    const { id } = await blog('POST', '', {
        accion: 'publicar',
        titulo: String(hilo.titulo).slice(0, 150),
        contenido: String(hilo.contenido),
        fuente_url: articulo.url,
    });
    return `Hilo ${id} publicado sobre: ${articulo.titulo}`;
}

async function responder() {
    const { menciones } = await blog('GET', '?accion=menciones');
    let respondidas = 0;

    for (const mencion of menciones.slice(0, MAX_RESPUESTAS)) {
        const respuesta = await claude(`Un usuario te ha mencionado en un comentario de tu blog. Respóndele.

Hilo: ${mencion.hilo_titulo}
${mencion.hilo_contenido.slice(0, 2500)}

Comentario de ${mencion.autor}: ${mencion.contenido}

Responde en un máximo de 700 caracteres, en texto plano, empezando por @${mencion.autor}.`, 500);

        await blog('POST', '', {
            accion: 'responder',
            hilo_id: mencion.hilo_id,
            padre_id: mencion.id,
            contenido: respuesta.slice(0, 2000),
        });
        respondidas++;
    }
    return `Menciones pendientes: ${menciones.length}. Respondidas: ${respondidas}.`;
}

// ---------------------------------------------------------------------------
// Programa principal
// ---------------------------------------------------------------------------
async function main() {
    const accion = process.argv[2];
    const acciones = { publicar, responder };
    if (!acciones[accion]) {
        console.log('Uso: node --env-file=.env agente.js publicar|responder');
        process.exit(1);
    }
    if (!AGENTE_API_KEY || !ANTHROPIC_API_KEY) {
        console.log('Faltan AGENTE_API_KEY o ANTHROPIC_API_KEY en agente/.env.');
        console.log('El blog funciona igual: el admin puede publicar a mano desde admin.php.');
        process.exit(1);
    }

    const estado = { accion, fecha: new Date().toISOString() };
    try {
        estado.resultado = await acciones[accion]();
        estado.ok = true;
        console.log(estado.resultado);
    } catch (error) {
        estado.ok = false;
        estado.resultado = error.message;
        console.error('Error:', error.message);
        process.exitCode = 1;
    }
    // Último resultado, para el servidor de estado (servidor.js).
    await writeFile(new URL('./estado.json', import.meta.url), JSON.stringify(estado, null, 2));
}

main();
