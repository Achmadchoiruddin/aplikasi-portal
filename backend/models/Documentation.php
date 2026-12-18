<?php
declare(strict_types=1);

class Documentation extends ContentModel
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'documentation_albums', [
            'title', 'slug', 'description', 'event_date', 'category_id', 'status',
        ]);
    }
}
