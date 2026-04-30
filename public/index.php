<?php

declare(strict_types=1);

/**
 * Maya — Front controller
 *
 * Toutes les requêtes HTTP passent par ce fichier.
 * php -S localhost:8000 -t public    (développement)
 */

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/Router.php';
require_once dirname(__DIR__) . '/src/Auth.php';

// Autoloader minimaliste (structure src/controllers/ et src/)
spl_autoload_register(function (string $class): void {
    // Maya\Controllers\FooController → src/controllers/FooController.php
    // Maya\FooClass               → src/FooClass.php
    $prefix = 'Maya\\';
    if (!str_starts_with($class, $prefix)) return;

    $rel = substr($class, strlen($prefix));         // "Controllers\FooController" or "Services\AIService"
    $rel = str_replace('\\', '/', $rel);            // "Controllers/FooController"
    // Normalise to lowercase directory name
    $rel = preg_replace_callback('/^([A-Z][a-z]+)\//', function ($m) {
        return strtolower($m[1]) . '/';
    }, $rel);

    $file = dirname(__DIR__) . '/src/' . $rel . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// Start session early so views can read flash messages
Maya\Auth::start();

// ---------------------------------------------------------------------------
// Serve static files when running with php -S (built-in server passthrough)
// ---------------------------------------------------------------------------
if (PHP_SAPI === 'cli-server') {
    $uri = $_SERVER['REQUEST_URI'];
    $path = __DIR__ . parse_url($uri, PHP_URL_PATH);
    if (is_file($path)) {
        return false; // serve the file directly
    }
}

// ---------------------------------------------------------------------------
// Routes
// ---------------------------------------------------------------------------
$router = new Maya\Router();

// Auth
$router->get('/register',  'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->get('/login',     'AuthController@showLogin');
$router->post('/login',    'AuthController@login');
$router->post('/logout',   'AuthController@logout');

// Dashboard
$router->get('/',          'DashboardController@index');
$router->get('/dashboard', 'DashboardController@index');

// Longitudinal progress
$router->get('/progress/students/:id', 'DashboardController@student');
$router->get('/progress/groups/:id',   'DashboardController@group');

// Bulletins
$router->get('/bulletins/:id',              'BulletinController@show');
$router->post('/bulletins/:id/generate',    'BulletinController@generate');

// Groups
$router->get('/groups',                                      'GroupController@index');
$router->get('/groups/create',                               'GroupController@showCreate');
$router->post('/groups',                                     'GroupController@create');
$router->get('/groups/:id',                                  'GroupController@show');
$router->post('/groups/:id/students',                        'GroupController@addStudent');
$router->post('/groups/:id/students/bulk',                   'GroupController@addStudentsBulk');
$router->post('/groups/:id/students/:student_id/remove',     'GroupController@removeStudent');
$router->post('/groups/:id/archive',                         'GroupController@archive');

// Assignments
$router->get('/assignments',          'AssignmentController@index');
$router->get('/assignments/create',   'AssignmentController@showCreate');
$router->post('/assignments',         'AssignmentController@create');
$router->get('/assignments/:id',           'AssignmentController@show');
$router->get('/assignments/:id/qr-print', 'AssignmentController@qrPrint');
$router->post('/assignments/:id/archive', 'AssignmentController@archive');

// QR codes
$router->get('/qr/:id', 'QRController@show');

// Corrections
$router->get('/corrections/create',              'CorrectionController@showCreate');
$router->post('/corrections',                    'CorrectionController@create');
$router->get('/corrections/:id',                 'CorrectionController@show');
$router->post('/corrections/:id/publish',        'CorrectionController@publish');
$router->post('/corrections/:id/reply',          'CorrectionController@replyComment');

// Audio API
$router->post('/api/corrections/:id/upload',                         'AudioApiController@upload');
$router->post('/api/corrections/:id/analyze',                        'AudioApiController@analyze');
$router->post('/api/corrections/:id/transcription',                  'AudioApiController@saveTranscription');
$router->get('/api/corrections/:id/progress',                        'AudioApiController@progress');
$router->delete('/api/corrections/:id/segments/:segmentId',          'AudioApiController@deleteSegment');

// Public student page (no auth)
$router->get('/s',        'StudentPageController@home');
$router->get('/s/:code',  'StudentPageController@show');
$router->post('/s/:code/feedback',    'StudentPageController@submitFeedback');
$router->post('/s/:code/listen',      'StudentPageController@trackListen');

// 404 fallback
$router->setNotFound('ErrorController@notFound');

// ---------------------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------------------
$router->dispatch();
