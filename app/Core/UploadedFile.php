<?php

namespace App\Core;

/** One uploaded file. */
class UploadedFile
{
    public function __construct(
        public string $tmpPath,
        public string $originalName,
        public string $clientMime,
        public int $error,
        public int $size,
        /** Tests create files that were not uploaded through HTTP. */
        public bool $test = false,
    ) {}

    public function isValid(): bool
    {
        return $this->error === UPLOAD_ERR_OK && ($this->test || is_uploaded_file($this->tmpPath));
    }

    public function path(): string
    {
        return $this->tmpPath;
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->originalName, PATHINFO_EXTENSION));
    }

    /** MIME type detected from the file contents (not the browser's claim). */
    public function mimeType(): string
    {
        if (! is_file($this->tmpPath)) {
            return '';
        }

        return (string) (new \finfo(FILEINFO_MIME_TYPE))->file($this->tmpPath);
    }

    public function contents(): string
    {
        return (string) file_get_contents($this->tmpPath);
    }

    /** Why PHP could not receive the file, in plain words. */
    public function errorMessage(): string
    {
        return match ($this->error) {
            UPLOAD_ERR_INI_SIZE => 'The file is larger than the server allows (upload_max_filesize = '.ini_get('upload_max_filesize').'). Raise upload_max_filesize in php.ini.',
            UPLOAD_ERR_FORM_SIZE => 'The file is larger than the form allows.',
            UPLOAD_ERR_PARTIAL => 'The file was only partly uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary folder for uploads (upload_tmp_dir in php.ini).',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the upload to disk.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload.',
            default => 'The file failed to upload.',
        };
    }
}
