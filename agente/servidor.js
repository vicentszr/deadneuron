// Servidor básico con el módulo http de Node.js (sin Express).
// Muestra en JSON el resultado de la última ejecución del agente.
//
//   node servidor.js   y abrir http://localhost:3000/estado

import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';

const PUERTO = Number(process.env.PUERTO || 3000);

const servidor = createServer(async (peticion, respuesta) => {
    const enviar = (codigo, datos) => {
        respuesta.writeHead(codigo, { 'Content-Type': 'application/json; charset=utf-8' });
        respuesta.end(JSON.stringify(datos, null, 2));
    };

    if (peticion.method !== 'GET') {
        return enviar(405, { error: 'Solo se admite GET.' });
    }
    if (peticion.url === '/' || peticion.url === '/estado') {
        try {
            const estado = JSON.parse(await readFile(new URL('./estado.json', import.meta.url), 'utf8'));
            return enviar(200, { agente: 'deadneuronML', ultimaEjecucion: estado });
        } catch {
            return enviar(200, { agente: 'deadneuronML', ultimaEjecucion: null, aviso: 'El agente todavía no se ha ejecutado.' });
        }
    }
    return enviar(404, { error: 'Ruta no encontrada.' });
});

servidor.listen(PUERTO, () => {
    console.log(`Estado del agente en http://localhost:${PUERTO}/estado`);
});
