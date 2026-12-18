{!! view_render_event('bagisto.shop.categories.view.subcategories.before') !!}

<v-subcategories>
    <nav
        class="mt-5 flex gap-2.5 overflow-x-auto pb-1.5 [scrollbar-width:none] max-md:-mx-4 max-md:px-4"
        aria-label="@lang('shop::app.categories.view.subcategories')"
    >
        <a
            href="{{ $subcategoryParent->url }}"
            @class([
                'flex h-11 shrink-0 items-center gap-2.5 rounded-full border py-0 pr-4 pl-1 text-sm font-medium whitespace-nowrap transition max-md:h-10 rtl:pr-1 rtl:pl-4',
                'border-navyBlue bg-navyBlue text-white' => $subcategoryParent->id == $category->id,
                'border-zinc-200 bg-white text-zinc-800 hover:border-navyBlue hover:shadow-[0_2px_8px_rgba(6,12,59,0.1)]' => $subcategoryParent->id != $category->id,
            ])
            @if ($subcategoryParent->id == $category->id)
                aria-current="page"
            @endif
        >
            <span
                @class([
                    'flex h-9 w-9 shrink-0 items-center justify-center rounded-full max-md:h-8 max-md:w-8',
                    'bg-white/15 text-white' => $subcategoryParent->id == $category->id,
                    'bg-[#EEF1FA] text-navyBlue' => $subcategoryParent->id != $category->id,
                ])
                aria-hidden="true"
            >
                <svg
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <rect x="4" y="4" width="6" height="6" rx="1" />
                    <rect x="14" y="4" width="6" height="6" rx="1" />
                    <rect x="4" y="14" width="6" height="6" rx="1" />
                    <rect x="14" y="14" width="6" height="6" rx="1" />
                </svg>
            </span>

            @lang('shop::app.categories.view.all')
        </a>

        @foreach ($subcategories as $subcategory)
            <a
                href="{{ $subcategory->url }}"
                @class([
                    'flex h-11 shrink-0 items-center gap-2.5 rounded-full border py-0 pr-4 pl-1 text-sm font-medium whitespace-nowrap transition max-md:h-10 rtl:pr-1 rtl:pl-4',
                    'border-navyBlue bg-navyBlue text-white' => $subcategory->id == $category->id,
                    'border-zinc-200 bg-white text-zinc-800 hover:border-navyBlue hover:shadow-[0_2px_8px_rgba(6,12,59,0.1)]' => $subcategory->id != $category->id,
                ])
                @if ($subcategory->id == $category->id)
                    aria-current="page"
                @endif
            >
                <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#F5F3EE] max-md:h-8 max-md:w-8">
                    @if ($subcategory->logo_url)
                        <img
                            class="h-[80%] w-[80%] object-contain"
                            src="{{ $subcategory->logo_url }}"
                            alt=""
                            width="36"
                            height="36"
                            loading="lazy"
                        >
                    @else
                        <span
                            class="text-sm font-semibold text-[#8A7F6A]"
                            aria-hidden="true"
                        >
                            {{ mb_substr($subcategory->name, 0, 1) }}
                        </span>
                    @endif
                </span>

                {{ $subcategory->name }}
            </a>
        @endforeach
    </nav>
</v-subcategories>

{!! view_render_event('bagisto.shop.categories.view.subcategories.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-subcategories-template"
    >
        <div class="relative">
            <div ref="scroller">
                <slot></slot>
            </div>

            <button
                type="button"
                class="absolute top-0 flex h-11 w-11 items-center justify-center rounded-full border border-zinc-200 bg-white shadow-[0_2px_8px_rgba(6,12,59,0.12)] max-md:hidden ltr:left-0 rtl:right-0"
                aria-label="@lang('shop::app.components.carousel.previous')"
                v-if="canScrollStart"
                @click="scroll(-1)"
            >
                <span class="icon-arrow-left text-2xl rtl:icon-arrow-right"></span>
            </button>

            <button
                type="button"
                class="absolute top-0 flex h-11 w-11 items-center justify-center rounded-full border border-zinc-200 bg-white shadow-[0_2px_8px_rgba(6,12,59,0.12)] max-md:hidden ltr:right-0 rtl:left-0"
                aria-label="@lang('shop::app.components.carousel.next')"
                v-if="canScrollEnd"
                @click="scroll(1)"
            >
                <span class="icon-arrow-right text-2xl rtl:icon-arrow-left"></span>
            </button>
        </div>
    </script>

    <script type="module">
        app.component('v-subcategories', {
            template: '#v-subcategories-template',

            data() {
                return {
                    canScrollStart: false,
                    canScrollEnd: false,
                };
            },

            mounted() {
                this.revealCurrent();

                this.updateArrows();

                this.track()?.addEventListener('scroll', this.updateArrows, { passive: true });

                window.addEventListener('resize', this.updateArrows);
            },

            beforeUnmount() {
                this.track()?.removeEventListener('scroll', this.updateArrows);

                window.removeEventListener('resize', this.updateArrows);
            },

            methods: {
                /**
                 * The element that scrolls the links sideways.
                 */
                track() {
                    return this.$refs.scroller.firstElementChild;
                },

                /**
                 * Bring the link of the current category into view when the list starts scrolled past it.
                 */
                revealCurrent() {
                    const track = this.track();

                    const current = track?.querySelector('[aria-current="page"]');

                    if (! current) {
                        return;
                    }

                    track.scrollLeft += current.getBoundingClientRect().left - track.getBoundingClientRect().left - (track.clientWidth - current.offsetWidth) / 2;
                },

                /**
                 * Show an arrow on each side the list can still scroll towards.
                 */
                updateArrows() {
                    const track = this.track();

                    if (! track) {
                        return;
                    }

                    const scrolled = Math.abs(track.scrollLeft);

                    this.canScrollStart = scrolled > 1;

                    this.canScrollEnd = scrolled + track.clientWidth < track.scrollWidth - 1;
                },

                /**
                 * Scroll the list most of its width towards the end, or the start for a negative direction.
                 */
                scroll(direction) {
                    const track = this.track();

                    const rtl = getComputedStyle(track).direction === 'rtl';

                    track.scrollBy({
                        left: direction * (rtl ? -1 : 1) * track.clientWidth * 0.8,
                        behavior: 'smooth',
                    });
                },
            },
        });
    </script>
@endPushOnce
