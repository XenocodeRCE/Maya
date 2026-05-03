<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Services\FolioService;

/**
 * FolioController — Teacher-facing folio management + student-readable folio view.
 */
class FolioController
{
    private FolioService $service;

    public function __construct()
    {
        $this->service = new FolioService();
    }

    // ------------------------------------------------------------------
    // Teacher: list all folios
    // ------------------------------------------------------------------
    public function index(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $folios    = $this->service->allForTeacher($teacherId);
        $pageTitle = 'Fiches de remédiation';
        require __DIR__ . '/../views/folios/index.php';
    }

    // ------------------------------------------------------------------
    // Anyone authenticated or via direct link: view a single folio
    // ------------------------------------------------------------------
    public function show(array $params): void
    {
        $folioId = $params['id'] ?? '';
        // Accept access without teacher auth (students view via direct link)
        $folio = $this->service->find($folioId);
        if (!$folio) {
            http_response_code(404);
            $pageTitle = 'Fiche introuvable';
            require __DIR__ . '/../views/errors/404.php';
            return;
        }
        $pageTitle = htmlspecialchars($folio['title']);
        require __DIR__ . '/../views/folios/show.php';
    }

    // ------------------------------------------------------------------
    // Teacher: create personal folio
    // ------------------------------------------------------------------
    public function showCreate(array $params): void
    {
        Auth::requireTeacher();
        $pageTitle = 'Nouvelle fiche de remédiation';
        require __DIR__ . '/../views/folios/create.php';
    }

    public function store(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $title     = trim($_POST['title'] ?? '');
        $content   = trim($_POST['content'] ?? '');
        $keywords  = array_values(array_filter(array_map(
            'trim',
            explode(',', $_POST['keywords'] ?? '')
        )));

        if ($title === '' || $content === '') {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Titre et contenu sont requis.'];
            header('Location: /folios/create');
            exit;
        }

        $id = $this->service->create($teacherId, $title, $content, $keywords);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Fiche créée.'];
        header('Location: /folios/' . rawurlencode($id));
        exit;
    }

    // ------------------------------------------------------------------
    // Teacher: edit personal folio
    // ------------------------------------------------------------------
    public function showEdit(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $folio     = $this->service->find($params['id'], $teacherId);
        if (!$folio || $folio['teacher_id'] === null) {
            // Cannot edit global folios
            http_response_code(403);
            $pageTitle = 'Non autorisé';
            require __DIR__ . '/../views/errors/403.php';
            return;
        }
        $pageTitle = 'Modifier la fiche';
        require __DIR__ . '/../views/folios/edit.php';
    }

    public function update(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $folioId   = $params['id'];
        $title     = trim($_POST['title'] ?? '');
        $content   = trim($_POST['content'] ?? '');
        $keywords  = array_values(array_filter(array_map(
            'trim',
            explode(',', $_POST['keywords'] ?? '')
        )));

        if ($title === '' || $content === '') {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Titre et contenu sont requis.'];
            header('Location: /folios/' . rawurlencode($folioId) . '/edit');
            exit;
        }

        $ok = $this->service->update($folioId, $teacherId, $title, $content, $keywords);
        if (!$ok) {
            http_response_code(403);
            $pageTitle = 'Non autorisé';
            require __DIR__ . '/../views/errors/403.php';
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Fiche mise à jour.'];
        header('Location: /folios/' . rawurlencode($folioId));
        exit;
    }

    // ------------------------------------------------------------------
    // Teacher: delete personal folio
    // ------------------------------------------------------------------
    public function delete(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $folioId   = $params['id'];

        $ok = $this->service->delete($folioId, $teacherId);
        if (!$ok) {
            http_response_code(403);
            $pageTitle = 'Non autorisé';
            require __DIR__ . '/../views/errors/403.php';
            return;
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Fiche supprimée.'];
        header('Location: /folios');
        exit;
    }
}
