<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Help CMS (V1.1 Phase 5) — revision history + two content columns.
 *
 * PURELY ADDITIVE. Nothing existing is altered or dropped.
 *
 * Three Phase 5 requirements have no home in the current schema:
 *   • "Version History / Restore Previous Version" — needs a revisions table.
 *   • "Featured" articles — needs a flag on nato_help_articles.
 *   • Screenshot "Screen" — needs a column on nato_help_screenshots.
 *
 * A revision stores the whole article row as JSON rather than a column-level
 * diff. Help articles are small and edited rarely, so whole-row snapshots make
 * restore a single write and keep the differ trivial; a column-level schema
 * would have to be migrated every time the article table gains a field.
 */
class CreateNatoHelpRevisions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'article_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // Monotonic per article, assigned at save time.
            'revision'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            // Whole-row snapshot of nato_help_articles at the moment of saving.
            'snapshot'   => ['type' => 'LONGTEXT'],
            // Status the article held in this revision, denormalised so the
            // history list can be rendered without decoding every snapshot.
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['article_id', 'revision']);
        // Revisions die with their article: history for a deleted article is
        // unreachable anyway, and orphans would accumulate silently.
        $this->forge->addForeignKey('article_id', 'nato_help_articles', 'id', '', 'CASCADE');
        $this->forge->createTable('nato_help_revisions', true, [
            'ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci',
        ]);

        $this->forge->addColumn('nato_help_articles', [
            'featured' => [
                'type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'sort_order',
            ],
        ]);

        $this->forge->addColumn('nato_help_screenshots', [
            // Which screen the capture is of, e.g. "admin.students".
            'screen' => [
                'type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'alt_text',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('nato_help_screenshots', 'screen');
        $this->forge->dropColumn('nato_help_articles', 'featured');
        $this->forge->dropTable('nato_help_revisions', true);
    }
}
