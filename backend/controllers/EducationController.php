<?php
declare(strict_types=1);

class EducationController extends ContentController
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, new Education($pdo), 'education', [
            'title' => 'required', 'summary' => 'text', 'content' => 'required', 'source_reference' => 'text',
            'category_id' => 'int', 'status' => 'text', 'published_at' => 'text',
        ], 'thumbnail', 'education');
    }
}
