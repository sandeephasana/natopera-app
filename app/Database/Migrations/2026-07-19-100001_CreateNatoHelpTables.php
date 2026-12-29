<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Help Center — in-app user guide (V1.1).
 *
 * SCOPE: documentation only. Nothing here touches business data.
 *
 * Deliberately NOT tenant-scoped. Help content is product documentation
 * authored once by the super admin and shown identically to every school, so a
 * tenant_id would only invite divergent copies of the same guide. Visibility is
 * controlled by `roles` instead — a CSV matched with FIND_IN_SET() — which is
 * enough for the six fixed roles and avoids a junction table per entity.
 *
 * `nato_help_tour_seen` is the one per-user table: the first-login tour must be
 * remembered per person, and NATOPERA's people live across three identity
 * tables (nato_users, nato_students, nato_parent_accounts). It therefore keys on
 * (user_type, user_id) rather than carrying a foreign key to any one of them.
 */
class CreateNatoHelpTables extends Migration
{
    public function up()
    {
        // ── Categories ───────────────────────────────────────────────────
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // RemixIcon name, e.g. "ri-graduation-cap-line".
            'icon'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            // CSV of roles that may see this, e.g. "school_admin,teacher".
            'roles'       => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['is_active', 'sort_order']);
        $this->forge->createTable('nato_help_categories', true, $this->opts());

        // ── Screenshots ──────────────────────────────────────────────────
        // Created before articles/steps so their FKs can reference it.
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Path relative to FCPATH, e.g. "uploads/help/create-student-1.png".
            'file_path'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'alt_text'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Optional callout box drawn over the image, stored as percentages so
            // it survives responsive scaling. Null = no highlight.
            'highlight_x' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'highlight_y' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'highlight_w' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'highlight_h' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'uploaded_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('nato_help_screenshots', true, $this->opts());

        // ── Articles (also workflow containers) ──────────────────────────
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'category_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 200],
            // Shown in search results and category listings.
            'summary'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // "article" renders body only; "workflow" also renders its steps.
            'kind'        => ['type' => 'ENUM', 'constraint' => ['article', 'workflow'], 'default' => 'article'],
            'body'        => ['type' => 'TEXT', 'null' => true],
            // Screen this documents, e.g. "admin.students.index". When set, the
            // (?) icon on that page opens this article in the slide-over.
            'page_key'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'when_to_use' => ['type' => 'TEXT', 'null' => true],
            'tips'        => ['type' => 'TEXT', 'null' => true],
            'mistakes'    => ['type' => 'TEXT', 'null' => true],
            // CSV of related article slugs.
            'related'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'roles'       => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'screenshot_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'view_count'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('page_key');
        $this->forge->addKey(['category_id', 'sort_order']);
        $this->forge->addForeignKey('category_id', 'nato_help_categories', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('screenshot_id', 'nato_help_screenshots', 'id', '', 'SET NULL');
        $this->forge->createTable('nato_help_articles', true, $this->opts());

        // ── Workflow steps ───────────────────────────────────────────────
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'article_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'step_no'       => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'title'         => ['type' => 'VARCHAR', 'constraint' => 200],
            'body'          => ['type' => 'TEXT', 'null' => true],
            'screenshot_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['article_id', 'step_no']);
        $this->forge->addForeignKey('article_id', 'nato_help_articles', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('screenshot_id', 'nato_help_screenshots', 'id', '', 'SET NULL');
        $this->forge->createTable('nato_help_steps', true, $this->opts());

        // ── FAQ ──────────────────────────────────────────────────────────
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'question'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'answer'     => ['type' => 'TEXT'],
            // Free-text keywords to widen search hits beyond the question text.
            'tags'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'roles'      => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['is_active', 'sort_order']);
        $this->forge->createTable('nato_help_faq', true, $this->opts());

        // ── Tour completion (per user, across all identity tables) ───────
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            // "user" (nato_users), "student", or "parent" — no FK, because the
            // referent differs per row.
            'user_type'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // Allows more tours later without a schema change.
            'tour_key'     => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'first_login'],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            // Distinguishes "finished the tour" from "dismissed it"; both stop
            // the tour reappearing, but only one means they actually saw it.
            'skipped'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_type', 'user_id', 'tour_key']);
        $this->forge->createTable('nato_help_tour_seen', true, $this->opts());
    }

    public function down()
    {
        // Reverse creation order so foreign keys drop cleanly.
        $this->forge->dropTable('nato_help_tour_seen', true);
        $this->forge->dropTable('nato_help_faq', true);
        $this->forge->dropTable('nato_help_steps', true);
        $this->forge->dropTable('nato_help_articles', true);
        $this->forge->dropTable('nato_help_screenshots', true);
        $this->forge->dropTable('nato_help_categories', true);
    }

    /** Match the collation used across the rest of the nato_ schema. */
    private function opts(): array
    {
        return ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];
    }
}
