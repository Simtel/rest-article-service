<?php

use App\Dto\ArticleFilterDto;
use App\Models\Article;
use App\Models\Tag;
use App\Repositories\ArticleRepository;
use App\Services\Validation\ArticleValidationService;
use App\Services\Validation\TagValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegressionTest extends TestCase
{
    public function testDuplicateArticleNameIs422(): void
    {
        $repo = new ArticleRepository();
        $article = $repo->createWithTags('dup-name');

        $v = $this->app->make(ArticleValidationService::class);
        try {
            $v->validateCreate(new Request(['name' => 'dup-name']));
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors());
        }

        // ignore self on update
        $result = $v->validateUpdate(new Request(['name' => 'dup-name']), $article->id);
        $this->assertSame('dup-name', $result['name']);
    }

    public function testDuplicateTagNameIs422(): void
    {
        Tag::create(['name' => 'dup-tag']);
        $vt = $this->app->make(TagValidationService::class);
        try {
            $vt->validateCreate(new Request(['name' => 'dup-tag']));
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors());
        }
    }

    public function testLikeWildcardEscaped(): void
    {
        Article::create(['name' => '1000 things']);
        $dto = new ArticleFilterDto();
        $dto->setName('100%');
        $this->assertCount(0, (new ArticleRepository())->findByFilter($dto));
    }

    public function testPivotUniqueAndSyncDedup(): void
    {
        $idx = DB::select("SHOW INDEX FROM tags_articles WHERE Key_name = 'tags_articles_article_tag_unique'");
        $this->assertCount(2, $idx);

        $a = (new ArticleRepository())->createWithTags('sync-test', [['name' => 't1'], ['name' => 't1'], ['name' => 't2']]);
        $this->assertCount(2, $a->tags);
        $this->assertSame(2, DB::table('tags_articles')->where('article_id', $a->id)->count());
    }

    public function testLimitRespectedAndCapped(): void
    {
        for ($i = 0; $i < 5; $i++) {
            Article::create(['name' => "limit-test-$i"]);
        }
        $d = new ArticleFilterDto();
        $d->setLimit(2);
        $this->assertCount(2, (new ArticleRepository())->findByFilter($d));

        $d2 = new ArticleFilterDto();
        $d2->setLimit(10000);
        $this->assertSame(1000, $d2->getLimit());
    }

    public function testUpdateNullKeepsTagsEmptyDetaches(): void
    {
        $repo = new ArticleRepository();
        $a = $repo->createWithTags('keep-tags', [['name' => 'keepme']]);
        $u = $repo->updateWithTags($a->id, 'keep-tags-renamed', null);
        $this->assertCount(1, $u->tags);
        $u2 = $repo->updateWithTags($a->id, 'keep-tags-renamed', []);
        $this->assertCount(0, $u2->tags);
    }
}
