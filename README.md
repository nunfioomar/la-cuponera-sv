# La Cuponera SV — Proyecto de Cátedra (LIS941)

Sistema web de gestión y venta de cupones promocionales desarrollado en **PHP** y **MySQL** para la materia Lenguajes Interpretados en el Servidor (Universidad Don Bosco).

## Requisitos del entorno
* XAMPP (Apache + PHP 8.x + MySQL/MariaDB)
* Navegador web moderno

## Instrucciones de instalación local
1. Clonar o copiar esta carpeta dentro del directorio `C:\xampp\htdocs\cuponera\`.
2. Iniciar los servicios **Apache** y **MySQL** desde el Panel de Control de XAMPP.
3. Ingresar a `http://localhost/phpmyadmin/`, crear una base de datos llamada `cuponera_db` e importar el archivo `cuponera_db.sql` incluido en la raíz de este repositorio.
4. Verificar las credenciales de conexión en `config/db.php` (por defecto: servidor `localhost`, usuario `root`, contraseña vacía).
5. Abrir el sistema en el navegador mediante `http://localhost/cuponera/index.php`.

## Credenciales de prueba
* **Administrador:** `admin` / `admin123`
* **Empresa ofertante:** `cafesv` / `123456`