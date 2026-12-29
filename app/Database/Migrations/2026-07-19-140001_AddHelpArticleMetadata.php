<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Help Center Phase 2 — article lifecycle + metadata.
 *
 * PURELY ADDITIVE. No existing column is altered, renamed or dropped, so the
 * Phase 1 schema is preserved as frozen; this only appends columns that the
 * Phase 2 requirements (publication status, versioning, difficulty, reading
 * time, authorship) have no home for otherwise.
 *
 * `status` defaults to 'published' rather than 'draft': the column is being
 * added to a table whose existing rows were authored before the concept
 * existed, and defaulting them to draft would silently hide content. New rows
 * created through the CRUD set the status explicitly.
 *
 * `is_active` is deliberately retained alongside `status`. It stays the cheap
 * on/off switch (a temporarily hidden article), while `status` describes where
 * the article sits in its editorial lifecycle. Both are ANDed when reading.
 */
class AddHelpArticleMetadata extends Migration
{
    public function up()
    {
        $this->forge->addColumn('nato_help_articles', [
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'published', 'archived'],
                'default'    => 'published',
                'after'      => 'kind',
            ],
            // Free-text rather than numeric: authors write "1.0", "2.1a".
            'version' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'default'    => '1.0',
                'after'      => 'status',
            ],
            'difficulty' => [
                'type'       => 'ENUM',
                'constraint' => ['easy', 'medium', 'advanced'],
                'default'    => 'easy',
                'after'      => 'version',
            ],
            // Null means "compute from body word count on read".
            'reading_minutes' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'difficulty',
            ],
            // Author. No FK: nato_users rows may be removed, and losing the
            // article because its author left would be worse than a dangling id.
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'reading_minutes',
            ],
            // Search keywords, separate from `tags` on FAQ rows.
            'keywords' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'created_by',
            ],
        ]);

        // Reading path is always "published + active, ordered" — this index
        // covers it so the common listing avoids a filesort.
        $this->db->query('CREATE INDEX idx_help_articles_status
            ON nato_help_articles (status, is_active, sort_order)');
    }

    public function down()
    {
        $this->db->query('DROP INDEX idx_help_articles_status ON nato_help_articles');
        $this->forge->dropColumn('nato_help_articles', [
            'status', 'version', 'difficulty', 'reading_minutes', 'created_by', 'keywords',
        ]);
    }
}
