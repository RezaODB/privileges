<?php

use App\Enums\BlockKind;
use App\Models\Chapter;
use App\Models\Section;
use App\Models\Slide;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('gives every chapter, sub-chapter and block an anchor', function () {
    $section = Section::factory()->create(['slug' => 'cadre-theorique']);
    $chapter = Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Conclusion']);
    $child = Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Suite', 'parent_id' => $chapter->id]);
    $block = Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Podcast', 'open' => true, 'body' => '']);

    $this->get(route('pro.show', $section))
        ->assertOk()
        ->assertSee('id="chapitre-'.$chapter->id.'"', escape: false)
        ->assertSee('id="chapitre-'.$child->id.'"', escape: false)
        ->assertSee('id="chapitre-'.$block->id.'"', escape: false);
});

it('unfolds an accordion marked as expanded when the page loads', function () {
    $section = Section::factory()->create(['slug' => 'about']);
    Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Barbara Iweins', 'expanded' => true]);
    Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Dossier', 'expanded' => false]);

    $content = $this->get(route('pro.show', $section))->assertOk()->getContent();

    expect(substr_count($content, 'open: true'))->toBe(1);
    expect(substr_count($content, 'open: false'))->toBe(1);
});

it('lets an admin mark a chapter as expanded', function () {
    $admin = makeChapterAdmin();
    $chapter = Chapter::factory()->for(Section::factory())->create(['lang' => 'fr', 'title' => 'Barbara Iweins']);

    $this->actingAs($admin)
        ->patch(route('chapters.update', $chapter), ['expanded' => '1'])
        ->assertRedirect();

    expect($chapter->fresh()->expanded)->toBeTrue();
});

it('sets the text of a carousel block beside the carousel', function () {
    $section = Section::factory()->create(['slug' => 'preface']);
    Slide::factory()->for($section)->create(['lang' => 'fr', 'order' => 1]);
    Chapter::factory()->for($section)->create([
        'lang' => 'fr',
        'title' => 'L’essentiel',
        'kind' => BlockKind::Slides,
        'open' => true,
        'body' => '<p><img src="/storage/uploads/editor/a.png" alt=""></p>',
    ]);

    $content = $this->get(route('pro.show', $section))->assertOk()->getContent();

    expect($content)->toContain('md:grid-cols-2 gap-8 items-start');
    expect(strpos($content, 'aspect-ratio'))->toBeLessThan(strpos($content, 'uploads/editor/a.png'));
});

it('lists chapters in the admin with a link to copy for each', function () {
    $section = Section::factory()->create(['slug' => 'cadre-theorique']);
    $first = Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Un']);
    Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Deux']);
    Chapter::factory()->for($section)->create(['lang' => 'fr', 'title' => 'Sous', 'parent_id' => $first->id]);

    $this->actingAs(makeChapterAdmin())
        ->get(route('sections.chapters.index', $section))
        ->assertOk()
        ->assertSee('cadre-theorique?lang=fr#chapitre-'.$first->id, escape: false);
});
