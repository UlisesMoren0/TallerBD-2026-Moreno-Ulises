<?php
// Copia este archivo como config.php y cambia los datos por los de tu servidor.
// config.php está en .gitignore, así que la contraseña real nunca se sube.

define('DB_HOST', 'localhost');
define('DB_PUERTO', 3306);
define('DB_NOMBRE', 'db_inventario');
define('DB_USUARIO', 'usuario_de_la_base');
define('DB_PASSWORD', 'contraseña_de_la_base');

// true mientras desarrollas; false en el servidor de la evaluación
define('MOSTRAR_ERRORES', true);
