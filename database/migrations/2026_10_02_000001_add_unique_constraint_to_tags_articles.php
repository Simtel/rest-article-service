<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop exact duplicates kept from the pre-constraint era
        DB::statement('DELETE t1 FROM tags_articles t1
            INNER JOIN tags_articles t2
            WHERE t1.id > t2.id
              AND t1.article_id = t2.article_id
              AND t1.tag_id = t2.tag_id');

        Schema::table('tags_articles', static function (Blueprint $table): void {
            $table->unique(['article_id', 'tag_id'], 'tags_articles_article_tag_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tags_articles', static function (Blueprint $table): void {
            $table->dropUnique('tags_articles_article_tag_unique');
        });
    }
};
