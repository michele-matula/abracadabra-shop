<?php

use Webkul\Category\Models\Category;

use function Pest\Laravel\get;

/**
 * Create a category translated in the current locale under the given parent, the channel root by default.
 */
function subcategoryStripCategory(?Category $parent = null, array $attributes = []): Category
{
    return Category::factory()
        ->hasTranslations(['locale' => core()->getCurrentLocale()->code])
        ->create([
            'parent_id' => $parent?->id ?? core()->getCurrentChannel()->root_category_id,
            ...$attributes,
        ]);
}

/**
 * Render the storefront page of the given category.
 */
function subcategoryStripPage(Category $category): string
{
    return get($category->fresh()->url)
        ->assertOk()
        ->getContent();
}

/**
 * The href attribute of a storefront link to the given category.
 */
function subcategoryStripCurrentLink(Category $category): string
{
    return 'href="'.$category->fresh()->url.'"';
}

// ============================================================================
// Category Heading
// ============================================================================

it('should show the category name as the page heading', function () {
    $category = subcategoryStripCategory();

    $content = subcategoryStripPage($category);

    expect($content)->toMatch('/<h1[^>]*>\s*'.preg_quote(e($category->fresh()->name), '/').'\s*<\/h1>/');
});

it('should trail a subcategory breadcrumb through its parent category', function () {
    $parent = subcategoryStripCategory();

    $child = subcategoryStripCategory($parent);

    $content = subcategoryStripPage($child);

    expect($content)->toContain('href="'.$parent->fresh()->url.'"')
        ->and(strpos($content, e($parent->fresh()->name)))->toBeLessThan(strpos($content, '<h1'));
});

// ============================================================================
// Subcategory Links
// ============================================================================

it('should list the visible children of a category and mark the parent link as current', function () {
    $parent = subcategoryStripCategory();

    $visible = subcategoryStripCategory($parent);

    $hidden = subcategoryStripCategory($parent, ['status' => 0]);

    $content = subcategoryStripPage($parent);

    expect($content)->toContain('<v-subcategories>')
        ->and($content)->toContain(subcategoryStripCurrentLink($visible))
        ->and($content)->not->toContain(subcategoryStripCurrentLink($hidden))
        ->and($content)->toMatch('/'.preg_quote(subcategoryStripCurrentLink($parent), '/').'[^>]*aria-current="page"/');
});

it('should list the siblings of a subcategory and mark the subcategory as current', function () {
    $parent = subcategoryStripCategory();

    $current = subcategoryStripCategory($parent);

    $sibling = subcategoryStripCategory($parent);

    $content = subcategoryStripPage($current);

    expect($content)->toContain(subcategoryStripCurrentLink($sibling))
        ->and($content)->toMatch('/'.preg_quote(subcategoryStripCurrentLink($current), '/').'[^>]*aria-current="page"/')
        ->and($content)->not->toMatch('/'.preg_quote(subcategoryStripCurrentLink($sibling), '/').'[^>]*aria-current="page"/');
});

it('should list no subcategories for a top level category without children', function () {
    subcategoryStripCategory();

    $content = subcategoryStripPage(subcategoryStripCategory());

    expect($content)->not->toContain('<v-subcategories>');
});
