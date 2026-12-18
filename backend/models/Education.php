<?php
declare(strict_types=1);

class Education extends ContentModel
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'education', [
            'category_id', 'title', 'slug', 'thumbnail', 'summary', 'content',
            'source_reference', 'author_id', 'status', 'published_at',
        ]);
    }
}
