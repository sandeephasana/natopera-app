<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Help Center Phase 2 — group FAQ entries under a category.
 *
 * PURELY ADDITIVE. The Phase 2 service contract specifies getFaq($categoryId),
 * but Phase 1's nato_help_faq had no category link, which would have left that
 * parameter a no-op. Nullable, because an FAQ genuinely may be general and
 * belong under no category; ON DELETE SET NULL so removing a category demotes
 * its FAQs to general rather than destroying them.
 */
class AddHelpFaqCategory extends Migration
{
    public function up()
    {
        $this->forge->addColumn('nato_help_faq', [
            'category_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'answer',
            ],
        ]);

        $this->db->query('ALTER TABLE nato_help_faq
            ADD CONSTRAINT fk_help_faq_category
            FOREIGN KEY (category_id) REFERENCES nato_help_categories(id) ON DELETE SET NULL');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE nato_help_faq DROP FOREIGN KEY fk_help_faq_category');
        $this->forge->dropColumn('nato_help_faq', 'category_id');
    }
}
