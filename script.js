// script.js: se carga en todas las páginas. Cada bloque comprueba
// primero que los elementos que usa existen en la página actual.

// 1. Saludo de bienvenida (portada)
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

// 2. Modo claro y oscuro
const botonTema = document.getElementById('tema');
if (botonTema) {
    botonTema.addEventListener('click', () => {
        document.body.classList.toggle('claro');
        const esClaro = document.body.classList.contains('claro');
        botonTema.textContent = esClaro ? 'Modo oscuro' : 'Modo claro';
    });
}

// 2b. Menú plegable en el móvil
const botonMenu = document.getElementById('menu');
if (botonMenu) {
    botonMenu.addEventListener('click', () => {
        const cabecera = botonMenu.closest('.cabecera');
        const abierta = cabecera.classList.toggle('abierta');
        botonMenu.setAttribute('aria-expanded', abierta ? 'true' : 'false');
    });
}

// 3. Buscador de hilos (filtra las tarjetas de la portada)
const buscador = document.getElementById('buscador');
if (buscador) {
    const tarjetas = document.querySelectorAll('#agente .tarjeta');
    const sinResultados = document.getElementById('sin-resultados');
    buscador.addEventListener('input', () => {
        const texto = buscador.value.trim().toLowerCase();
        let visibles = 0;
        tarjetas.forEach((tarjeta) => {
            const coincide = tarjeta.textContent.toLowerCase().includes(texto);
            tarjeta.hidden = !coincide;
            if (coincide) visibles++;
        });
        sinResultados.hidden = visibles > 0;
    });
}

// 4. Confirmar antes de borrar
document.querySelectorAll('form[data-confirmar]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (!confirm(form.dataset.confirmar)) {
            e.preventDefault();
        }
    });
});

// 5. Validación del formulario de nuevo hilo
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
