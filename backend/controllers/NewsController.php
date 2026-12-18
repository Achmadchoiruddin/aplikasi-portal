<?php
declare(strict_types=1);

class NewsController extends ContentController
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, new News($pdo), 'news', [
            'title' => 'required', 'summary' => 'text', 'content' => 'required', 'status' => 'text',
            'category_id' => 'int',
            'published_at' => 'text',
        ], 'thumbnail', 'news');
    }
}
