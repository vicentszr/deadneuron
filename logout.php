<?php
require 'includes/inicio.php';

Sesion::salir();
header('Location: index.php');
exit;
