<?php

namespace Atusan\Bootstrap;

use Atusan\Autoloader\Autoloader;
use Atusan\Errors\ErrorsController as Errors;
use Atusan\FileSystem\FileSystem;
use Atusan\Http\Request\Request;
use Atusan\Kernel\Kernel;

class Bootstrap
{
  /**
   * App
   * Inicializa la aplicación.
   * @return void
   */
  static public function app() : void
  { 
    /*
    |--------------------------------------------------------------------------
    | Constantes de directorios
    |--------------------------------------------------------------------------
    */
    if (!defined('APP_DIRECTORY')) {
      define('DS', DIRECTORY_SEPARATOR);
    }
    if (!defined('APP_ROOT')) {
      define('APP_ROOT', FileSystem::findRoot(__DIR__));
    }
    if (!defined('APP_CORE')) {
      define('APP_CORE', dirname(__DIR__, 2));
    }

    /*
    |--------------------------------------------------------------------------
    | Cargar variables de entorno (.env)
    |--------------------------------------------------------------------------
    */
    FileSystem::dotEnv(APP_ROOT);

    if (!defined('APP_ENV')) {
      define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
    }
    if (!defined('APP_DEBUG')) {
      define('APP_DEBUG', filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL));
    }

    // define ubicación de Aplicación
    if (!defined('APP_NAME')) {
      define('APP_NAME', $_ENV['APP_NAME']);
    }
    if (!defined('APP_DIRECTORY')) {
      define('APP_DIRECTORY', APP_ROOT . DS . $_ENV['APPS_DIRECTORY'] . DS . APP_NAME);
    }
    /*
    |--------------------------------------------------------------------------
    | Tipo de Contenido solicitado
    | Determina el tipo de respuesta esperado.
    |--------------------------------------------------------------------------
    */
    $accept          = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType     = $_SERVER['CONTENT_TYPE'] ?? '';
    $requestedWith   = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    $isJson =
        stripos($accept, 'application/json') !== false
        || stripos($contentType, 'application/json') !== false
        || strcasecmp($requestedWith, 'XMLHttpRequest') === 0;

    if (!defined('CONTENT_TYPE_REQUESTED')) {
      define(
          'CONTENT_TYPE_REQUESTED', $isJson ? 'JSON' : 'HTML'
      );
    }
    /*
    |--------------------------------------------------------------------------
    | Manejo de errores
    |--------------------------------------------------------------------------
    */
    error_reporting(E_ALL);
    ini_set('display_errors', APP_DEBUG ? '1' : '0');

    // Registro de manejo de errores
    Errors::register();
    /*
    |--------------------------------------------------------------------------
    | Integración de App
    |--------------------------------------------------------------------------
    */
    // Registro de autocarga de las clases de la App
    $loader = Autoloader::init(APP_DIRECTORY);
    $loader->addNamespace('App', APP_DIRECTORY);
    
    // Zona horaria
    date_default_timezone_set(\App\Config\Config::$time_zone);

    // Variables de entorno de la App
    FileSystem::dotEnv(APP_DIRECTORY);
    // v3.0.21 
    Kernel::execute(Request::capture());
  }

  /**
   * Consola
   * Inicializa la aplicación en modo consola.
   * @param string $raiz
   * @return void
   */
  public static function consola(string $raiz): void
  {
    if (PHP_SAPI !== 'cli') {
      throw new \LogicException(
        'Este arranque requiere PHP CLI.'
      );
    }

    if (defined('APP_DIRECTORY')) {
      throw new \LogicException(
        'La aplicación ya fue inicializada.'
      );
    }

    $raiz = realpath($raiz);

    if ($raiz === false
        || !is_file($raiz . DIRECTORY_SEPARATOR . 'composer.json')) {
      throw new \RuntimeException(
        'La raíz del proyecto no es válida.'
      );
    }

    define('DS', DIRECTORY_SEPARATOR);
    define('APP_ROOT', $raiz);
    define('APP_CORE', dirname(__DIR__, 2));

    FileSystem::dotEnv(APP_ROOT);

    $nombre = trim((string) ($_ENV['APP_NAME'] ?? ''));
    $directorio = trim((string) ($_ENV['APPS_DIRECTORY'] ?? ''));

    if ($nombre === '' || $directorio === '') {
      throw new \RuntimeException(
        'Configura APP_NAME y APPS_DIRECTORY en el entorno del proyecto.'
      );
    }

    define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');

    define(
      'APP_DEBUG',
      filter_var(
        $_ENV['APP_DEBUG'] ?? false,
        FILTER_VALIDATE_BOOL
      )
    );

    define('APP_NAME', $nombre);

    define(
      'APP_DIRECTORY',
      APP_ROOT . DS . $directorio . DS . APP_NAME
    );

    if (!is_dir(APP_DIRECTORY)) {
      throw new \RuntimeException(
        'El directorio configurado para la aplicación no existe.'
      );
    }

    define('CONTENT_TYPE_REQUESTED', 'CLI');

    $loader = Autoloader::init(APP_DIRECTORY);
    $loader->addNamespace('App', APP_DIRECTORY);

    date_default_timezone_set(\App\Config\Config::$time_zone);

    FileSystem::dotEnv(APP_DIRECTORY);
  }
}
