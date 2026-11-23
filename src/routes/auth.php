<?php
//Hasta la pagina 24 del manual este recurso solo se usa para PRUEBAS de la clase Security y la conexion.
//(El login con getLogin() se construye despues de la pagina 24)
use App\config\Security;
use App\db\connectionDB;
//echo "Hemos llegado al recurso AUTH";

echo json_encode(Security::secretKey());
echo json_encode(Security::createPassword("hola"));


//validando contraseñas
$pass = Security::createPassword("hola");
if (Security::validatePassword("hola", $pass)) {
    echo json_encode("Contraseña correcta");
} else {
    echo json_encode("Contraseña incorrecta");
}


//probando el jwt
//echo Security::createTokenJwt(Security::secretKey(),["hola"]);
echo (json_encode(Security::createTokenJwt(Security::secretKey(),["hola"])));


//probando la conexion a la BD (revisar src/logs/php-error.log -> "Conexión exitosa")
connectionDB::getConnection();
