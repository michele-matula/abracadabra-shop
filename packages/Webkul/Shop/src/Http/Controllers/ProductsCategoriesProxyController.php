<?php

namespace Webkul\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Webkul\Category\Contracts\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Marketing\Repositories\URLRewriteRepository;
use Webkul\Product\Enums\SearchContextEnum;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Theme\Repositories\SectionRepository;

class ProductsCategoriesProxyController extends Controller
{
    /**
     * The status of an enabled theme section.
     */
    const STATUS = 1;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CategoryRepository $categoryRepository,
        protected ProductRepository $productRepository,
        protected SectionRepository $sectionRepository,
        protected URLRewriteRepository $urlRewriteRepository
    ) {}

    /**
     * Show the category or product a storefront slug names, redirecting a nested category path or a rewritten url, and
     * answer not found otherwise, a path that is no slug and an admin or reserved path included.
     *
     * @return View|RedirectResponse
     */
    public function index(Request $request)
    {
        if (
            is_admin_request($request)
            || $this->isReservedPath($request)
        ) {
            abort(404);
        }

        $slugOrURLKey = urldecode(trim($request->getPathInfo(), '/'));

        if (! $this->isSlug($slugOrURLKey)) {
            abort(404);
        }

        $category = $this->categoryRepository->findBySlug($slugOrURLKey);

        if ($category) {
            if (! $category->isAvailableInChannel()) {
                abort(404);
            }

            return view('shop::categories.view', [
                'category' => $category,
                ...$this->subcategoryNavigation($category),
                'params' => [
                    'sort' => $request->query('sort'),
                    'limit' => $request->query('limit'),
                    'mode' => $request->query('mode'),
                ],
            ]);
        }

        $product = $this->productRepository
            ->setSearchContext(SearchContextEnum::STOREFRONT)
            ->findBySlug($slugOrURLKey);

        if ($product) {
            if (
                ! $product->url_key
                || ! $product->visible_individually
                || ! $product->status
                || ! $product->isAvailableInChannel()
            ) {
                abort(404);
            }

            $productURLRewrite = $this->urlRewriteRepository->findOneWhere([
                'entity_type' => 'product',
                'request_path' => $slugOrURLKey,
                'locale' => app()->getLocale(),
            ]);

            if ($productURLRewrite) {
                return redirect()->to($productURLRewrite->target_path, $productURLRewrite->redirect_type);
            }

            return view('shop::products.view', compact('product'));
        }

        if (str_contains($slugOrURLKey, '/')) {
            $trimmedSlug = last(explode('/', $slugOrURLKey));

            $category = $this->categoryRepository->findBySlug($trimmedSlug);

            if ($category?->isAvailableInChannel()) {
                return redirect()->to($trimmedSlug, 301);
            }
        }

        $urlRewrite = $this->urlRewriteRepository->findOneWhere([
            'request_path' => $slugOrURLKey,
            'locale' => app()->getLocale(),
        ]);

        if ($urlRewrite) {
            return redirect()->to($urlRewrite->target_path, $urlRewrite->redirect_type);
        }

        abort(404);
    }

    /**
     * Pick the category whose visible children the page lists as quick links: the category itself, or its parent when
     * it has none, so a subcategory lists its siblings. A child of the channel root has no siblings to list.
     */
    protected function subcategoryNavigation(Category $category): array
    {
        $children = $this->linkableChildren($category);

        if ($children->isNotEmpty()) {
            return ['subcategoryParent' => $category, 'subcategories' => $children];
        }

        $parent = $category->parent_id != core()->getCurrentChannel()->root_category_id
            ? $this->categoryRepository->find($category->parent_id)
            : null;

        if (
            ! $parent?->status
            || ! is_string($parent->url)
        ) {
            return ['subcategoryParent' => null, 'subcategories' => collect()];
        }

        return ['subcategoryParent' => $parent, 'subcategories' => $this->linkableChildren($parent)];
    }

    /**
     * The visible children of a category that have a storefront url in the current locale.
     */
    protected function linkableChildren(Category $category): Collection
    {
        return $this->categoryRepository
            ->getVisibleCategoryTree($category->id)
            ->filter(fn ($child) => is_string($child->url))
            ->values();
    }

    /**
     * Whether a path is a slug of letters, digits and marks in any script, such as English, Chinese, Japanese or
     * Arabic, joined by dashes and underscores, its segments separated by slashes.
     */
    protected function isSlug(string $path): bool
    {
        return (bool) preg_match('/^([\p{L}\p{N}\p{M}\x{0900}-\x{097F}\x{0590}-\x{05FF}\x{0600}-\x{06FF}\x{0400}-\x{04FF}_-]+\/?)+$/u', $path);
    }

    /**
     * Whether a path sits under a prefix the storefront's own routes use, where a miss is a malformed request, not a slug.
     */
    protected function isReservedPath(Request $request): bool
    {
        return $request->is('api/*', 'booking-slots/*');
    }
}
