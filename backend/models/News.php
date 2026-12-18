<?php
declare(strict_types=1);

class News extends ContentModel
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'news', [
            'category_id', 'title', 'slug', 'thumbnail', 'summary', 'content', 'author_id', 'status', 'published_at',
        ]);
    }
}
