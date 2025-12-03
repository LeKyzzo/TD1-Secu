<?php
class Upload
{
    private string $uploadDirectory = __DIR__ . '/../uploads/';
    private array $allowedExtensions = ['pdf'];
    private array $allowedMimeTypes = ['application/pdf'];

    public function upload(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_FILES['cv']) || empty($_POST['lastname']) || empty($_POST['firstname'])) {
            $_SESSION['message'] = 'Merci de remplir tous les champs';
            return false;
        }

        $file = $_FILES['cv'];

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['message'] = 'Une erreur est survenue lors de l\'upload';
            return false;
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            $_SESSION['message'] = 'Le fichier n\'a pas pu être vérifié';
            return false;
        }

        if (filesize($file['tmp_name']) > 1_000_000) {
            $_SESSION['message'] = 'Le fichier est trop volumineux (1Mo max)';
            return false;
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedExtensions, true)) {
            $_SESSION['message'] = 'Le fichier doit être un PDF';
            return false;
        }

        $mime = mime_content_type($file['tmp_name']);
        if ($mime === false || !in_array($mime, $this->allowedMimeTypes, true)) {
            $_SESSION['message'] = 'Le fichier doit être un PDF';
            return false;
        }

        $lastname = preg_replace('/[^a-z]/i', '', $_POST['lastname']);
        $firstname = preg_replace('/[^a-z]/i', '', $_POST['firstname']);
        $uniqId = bin2hex(random_bytes(8));
        $filename = sprintf('cv_%s_%s_%s.%s', $lastname, $firstname, $uniqId, $extension);

        if (!is_dir($this->uploadDirectory) && !mkdir($this->uploadDirectory, 0750, true)) {
            $_SESSION['message'] = 'Le dossier d\'upload est indisponible';
            return false;
        }

        $destination = $this->uploadDirectory . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $_SESSION['message'] = 'Erreur lors de l\'upload';
            return false;
        }

        return true;
    }
}
