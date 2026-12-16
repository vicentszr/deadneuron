<?php
// Copia este archivo como config.php (que no se sube a GitHub) y cambia la clave.
// Es la clave con la que el agente de Node.js se identifica ante api/agente.php.
// Debe ser larga y aleatoria; por ejemplo, la salida de:
//   php -r "echo bin2hex(random_bytes(32));"
define('AGENTE_API_KEY', 'cambia-esta-clave');
