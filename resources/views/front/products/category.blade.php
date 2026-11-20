@extends('front.layout')

@section('title', $category->name)

@section(
    'meta_description',
    $category->description
        ?: 'Explore ' . $category->name . ' industrial products, subcategories, and sourcing solutions.'
)

@section(
    'meta_image',
    $category->image
        ? asset('storage/'.$category->image)
        : asset('assets/images/og-image.jpg')
)

@section('canonical', route('products.category', $category->slug))

@section('content')

{{-- =========================================================
     CATEGORY HERO
========================================================= --}}
<section class="bg-white">
    <div class="container-max py-20 lg:py-24">
        <nav data-reveal class="text-sm font-semibold text-slate-500">
            <a
                class="hover:text-slate-900"
                href="{{ route('home') }}"
            >
                Home
            </a>

            <span class="mx-2">/</span>

            <a
                class="hover:text-slate-900"
                href="{{ route('products.index') }}"
            >
                Products
            </a>

            @foreach ($breadcrumbs as $crumb)
                <span class="mx-2">/</span>

                <a
                    class="hover:text-slate-900"
                    href="{{ route('products.category', $crumb->slug) }}"
                >
                    {{ $crumb->name }}
                </a>
            @endforeach
        </nav>

        <div class="mt-6 max-w-4xl">
            <h1
                data-reveal
                class="text-4xl font-black leading-tight tracking-[-0.04em] text-slate-950 md:text-6xl"
            >
                {{ $category->name }}
            </h1>

            <p
                data-reveal
                class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600"
            >
                {{
                    $category->description
                        ?: 'Browse subcategories and products, then submit your inquiry with technical details.'
                }}
            </p>
        </div>
    </div>
</section>


@if ($isRawMaterialsCatalog ?? false)

    {{-- =====================================================
         RAW MATERIALS CATALOG
    ====================================================== --}}
    <section class="section relative overflow-hidden bg-slate-50">
        <div
            class="absolute -right-32 top-24 h-96 w-96 rounded-full bg-[#015ea4]/8 blur-3xl"
            data-parallax="80"
        ></div>

        <div
            class="absolute -left-32 bottom-20 h-96 w-96 rounded-full bg-[#711726]/6 blur-3xl"
            data-parallax="60"
        ></div>

        <div class="container-max relative">

            {{-- Section Heading --}}
            <div data-reveal class="max-w-3xl">
                <div class="section-kicker">
                    RAW MATERIAL CATALOG
                </div>

                <h2 class="mt-3 section-title">
                    Explore materials by application
                </h2>

                <p class="mt-4 max-w-2xl leading-relaxed text-slate-600">
                    Browse available raw materials by application or search
                    directly by item name, product name, or chemical name.
                </p>
            </div>


            {{-- Search --}}
            <form
                data-reveal
                method="GET"
                action="{{ route('products.category', $category->slug) }}"
                class="mt-10 rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-xl shadow-slate-900/5"
            >
                @if ($selectedApplication)
                    <input
                        type="hidden"
                        name="application"
                        value="{{ $selectedApplication->slug }}"
                    >
                @endif

                <div class="flex flex-col gap-3 md:flex-row">
                    <div class="relative flex-1">
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            class="field h-14 pr-12"
                            placeholder="Search by item name, product name, or chemical name..."
                            autocomplete="off"
                        >

                        <div
                            class="pointer-events-none absolute right-5 top-1/2 -translate-y-1/2 text-slate-400"
                            aria-hidden="true"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m21 21-4.35-4.35m1.35-5.65a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"
                                />
                            </svg>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary min-h-14 px-7"
                    >
                        Search Materials
                    </button>

                    @if ($search !== '')
                        <a
                            href="{{ route('products.category', array_filter([
                                'slug' => $category->slug,
                                'application' => $selectedApplication?->slug,
                            ])) }}"
                            class="btn btn-outline min-h-14 px-7"
                        >
                            Clear Search
                        </a>
                    @endif
                </div>
            </form>


            {{-- Catalog Layout --}}
            <div class="mt-8 grid gap-7 lg:grid-cols-12">

                {{-- =========================================
                     APPLICATION FILTERS
                ========================================== --}}
                <aside class="lg:col-span-4 xl:col-span-3">
                    <div
                        data-reveal
                        class="overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-xl shadow-slate-900/5 lg:sticky lg:top-28"
                    >
                        <div class="border-b border-slate-200 px-5 py-5">
                            <div class="text-xs font-black uppercase tracking-[0.2em] text-[#015ea4]">
                                Applications
                            </div>

                            <h3 class="mt-2 text-lg font-black text-slate-950">
                                Filter materials
                            </h3>
                        </div>

                        <nav class="p-3">

                            {{-- All Materials --}}
                            <a
                                href="{{ route('products.category', array_filter([
                                    'slug' => $category->slug,
                                    'q' => $search !== '' ? $search : null,
                                ])) }}"
                                class="group flex items-center justify-between gap-4 rounded-2xl px-4 py-3.5 text-sm font-black transition
                                {{ !$selectedApplication
                                    ? 'bg-[#015ea4] text-white shadow-lg shadow-[#015ea4]/20'
                                    : 'text-slate-700 hover:bg-[#015ea4]/7 hover:text-[#015ea4]'
                                }}"
                            >
                                <span>All Materials</span>

                                <span
                                    class="{{ !$selectedApplication ? 'text-white' : 'text-slate-300 group-hover:text-[#015ea4]' }}"
                                >
                                    →
                                </span>
                            </a>

                            {{-- Dynamic Applications --}}
                            @foreach ($subcategories as $sub)
                                <a
                                    href="{{ route('products.category', array_filter([
                                        'slug' => $category->slug,
                                        'application' => $sub->slug,
                                        'q' => $search !== '' ? $search : null,
                                    ])) }}"
                                    class="group mt-1 flex items-center justify-between gap-4 rounded-2xl px-4 py-3.5 text-sm font-black transition
                                    {{ $selectedApplication?->id === $sub->id
                                        ? 'bg-[#015ea4] text-white shadow-lg shadow-[#015ea4]/20'
                                        : 'text-slate-700 hover:bg-[#015ea4]/7 hover:text-[#015ea4]'
                                    }}"
                                >
                                    <span class="leading-snug">
                                        {{ $sub->name }}
                                    </span>

                                    <span
                                        class="{{ $selectedApplication?->id === $sub->id
                                            ? 'text-white'
                                            : 'text-slate-300 group-hover:text-[#015ea4]'
                                        }}"
                                    >
                                        →
                                    </span>
                                </a>
                            @endforeach

                            @if ($subcategories->isEmpty())
                                <div class="px-4 py-5 text-sm leading-relaxed text-slate-500">
                                    No raw material applications are available yet.
                                </div>
                            @endif
                        </nav>
                    </div>
                </aside>


                {{-- =========================================
                     RAW MATERIAL PRODUCTS
                ========================================== --}}
                <div class="lg:col-span-8 xl:col-span-9">

                    <div
                        data-reveal
                        class="overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-xl shadow-slate-900/5"
                    >
                        {{-- Table Header / Context --}}
                        <div
                            class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <div class="text-xs font-black uppercase tracking-[0.18em] text-[#015ea4]">
                                    {{
                                        $selectedApplication
                                            ? 'Selected Application'
                                            : 'Raw Materials'
                                    }}
                                </div>

                                <h3 class="mt-2 text-xl font-black text-slate-950">
                                    {{
                                        $selectedApplication
                                            ? $selectedApplication->name
                                            : 'All Materials'
                                    }}
                                </h3>

                                @if ($selectedApplication?->description)
                                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-500">
                                        {{ $selectedApplication->description }}
                                    </p>
                                @endif
                            </div>

                            <div
                                class="inline-flex w-fit rounded-full bg-slate-100 px-4 py-2 text-xs font-black text-slate-600"
                            >
                                {{ $products->total() }}
                                {{ \Illuminate\Support\Str::plural('material', $products->total()) }}
                            </div>
                        </div>


                        {{-- Desktop Table --}}
                        <div class="hidden overflow-x-auto md:block">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="bg-slate-50 text-left">
                                        <th
                                            class="w-[25%] px-6 py-4 text-xs font-black uppercase tracking-[0.12em] text-slate-500"
                                        >
                                            Item Name
                                        </th>

                                        <th
                                            class="px-6 py-4 text-xs font-black uppercase tracking-[0.12em] text-slate-500"
                                        >
                                            Product Name
                                        </th>

                                        <th
                                            class="w-[150px] px-6 py-4 text-right text-xs font-black uppercase tracking-[0.12em] text-slate-500"
                                        >
                                            Details
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($products as $product)
                                        @php
                                            $rawDetail = $product->rawMaterialDetail;
                                        @endphp

                                        <tr
                                            class="group transition duration-200 hover:bg-[#015ea4]/[0.035]"
                                        >
                                            <td class="px-6 py-5 align-middle">
                                                <div
                                                    class="inline-flex rounded-xl bg-[#015ea4]/8 px-3 py-2 text-sm font-black text-[#015ea4]"
                                                >
                                                    {{
                                                        $rawDetail?->item_name
                                                            ?: '—'
                                                    }}
                                                </div>
                                            </td>

                                            <td class="px-6 py-5 align-middle">
                                                <a
                                                    href="{{ route('products.show', $product->slug) }}"
                                                    class="block"
                                                >
                                                    <div
                                                        class="font-black text-slate-950 transition group-hover:text-[#015ea4]"
                                                    >
                                                        {{ $product->name }}
                                                    </div>

                                                    @if (
                                                        $rawDetail?->chemical_name &&
                                                        $rawDetail->chemical_name !== $product->name
                                                    )
                                                        <div
                                                            class="mt-1.5 text-sm leading-relaxed text-slate-500"
                                                        >
                                                            {{ $rawDetail->chemical_name }}
                                                        </div>
                                                    @elseif ($product->short_desc)
                                                        <div
                                                            class="mt-1.5 line-clamp-1 text-sm leading-relaxed text-slate-500"
                                                        >
                                                            {{ $product->short_desc }}
                                                        </div>
                                                    @endif
                                                </a>
                                            </td>

                                            <td class="px-6 py-5 text-right align-middle">
                                                <a
                                                    href="{{ route('products.show', $product->slug) }}"
                                                    class="inline-flex items-center gap-2 rounded-xl border border-[#015ea4]/15 bg-white px-4 py-2.5 text-sm font-black text-[#015ea4] transition duration-200 hover:border-[#015ea4] hover:bg-[#015ea4] hover:text-white"
                                                >
                                                    View
                                                    <span>→</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td
                                                colspan="3"
                                                class="px-8 py-16 text-center"
                                            >
                                                <div class="mx-auto max-w-md">
                                                    <div
                                                        class="text-lg font-black text-slate-950"
                                                    >
                                                        No materials found
                                                    </div>

                                                    <p
                                                        class="mt-2 text-sm leading-relaxed text-slate-500"
                                                    >
                                                        Try another application or adjust your search terms.
                                                    </p>

                                                    @if (
                                                        $selectedApplication ||
                                                        $search !== ''
                                                    )
                                                        <a
                                                            href="{{ route('products.category', $category->slug) }}"
                                                            class="btn btn-outline mt-5"
                                                        >
                                                            View All Materials
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>


                        {{-- Mobile List --}}
                        <div class="divide-y divide-slate-100 md:hidden">
                            @forelse ($products as $product)
                                @php
                                    $rawDetail = $product->rawMaterialDetail;
                                @endphp

                                <a
                                    href="{{ route('products.show', $product->slug) }}"
                                    class="group block p-5 transition hover:bg-[#015ea4]/[0.035]"
                                >
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            @if ($rawDetail?->item_name)
                                                <div
                                                    class="inline-flex rounded-lg bg-[#015ea4]/8 px-2.5 py-1 text-xs font-black text-[#015ea4]"
                                                >
                                                    {{ $rawDetail->item_name }}
                                                </div>
                                            @endif

                                            <div
                                                class="mt-3 font-black leading-snug text-slate-950 transition group-hover:text-[#015ea4]"
                                            >
                                                {{ $product->name }}
                                            </div>

                                            @if (
                                                $rawDetail?->chemical_name &&
                                                $rawDetail->chemical_name !== $product->name
                                            )
                                                <div
                                                    class="mt-1.5 text-sm leading-relaxed text-slate-500"
                                                >
                                                    {{ $rawDetail->chemical_name }}
                                                </div>
                                            @endif
                                        </div>

                                        <div
                                            class="mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-[#015ea4] transition group-hover:border-[#015ea4] group-hover:bg-[#015ea4] group-hover:text-white"
                                        >
                                            →
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="px-6 py-14 text-center">
                                    <div class="font-black text-slate-950">
                                        No materials found
                                    </div>

                                    <p class="mt-2 text-sm text-slate-500">
                                        Try another application or adjust your search.
                                    </p>
                                </div>
                            @endforelse
                        </div>


                        {{-- Pagination --}}
                        @if ($products->hasPages())
                            <div class="border-t border-slate-200 px-6 py-5">
                                {{ $products->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>


            {{-- Contact CTA --}}
            <div
                data-reveal
                class="mt-12 relative overflow-hidden rounded-[2rem] border border-white/10 bg-slate-950 p-8 text-white shadow-2xl shadow-slate-900/20"
            >
                <div
                    class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-[#015ea4]/35 blur-3xl"
                ></div>

                <div
                    class="absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-[#711726]/28 blur-3xl"
                ></div>

                <div class="relative grid gap-6 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-8">
                        <div
                            class="text-sm font-black uppercase tracking-[0.22em] text-white/60"
                        >
                            Raw material sourcing
                        </div>

                        <p class="mt-3 max-w-2xl text-white/75">
                            Share your required material, application, specification,
                            quantity, and destination for sourcing support.
                        </p>
                    </div>

                    <div class="lg:col-span-4 lg:text-right">
                        <a
                            href="{{ route('contact') }}"
                            class="btn bg-white text-[#015ea4] hover:bg-[#015ea4] hover:text-white"
                        >
                            Contact Sales
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

@else

    {{-- =====================================================
         STANDARD CATEGORY LAYOUT
         Existing behavior remains unchanged
    ====================================================== --}}
    <section class="section relative overflow-hidden bg-slate-50">
        <div
            class="absolute -right-32 top-24 h-96 w-96 rounded-full bg-[#015ea4]/8 blur-3xl"
            data-parallax="80"
        ></div>

        <div
            class="absolute -left-32 bottom-20 h-96 w-96 rounded-full bg-[#711726]/6 blur-3xl"
            data-parallax="60"
        ></div>

        <div class="container-max relative">

            @if ($subcategories->count())
                <div>
                    <div data-reveal class="section-kicker">
                        SUBCATEGORIES
                    </div>

                    <h2 data-reveal class="mt-3 section-title">
                        Refine your selection
                    </h2>

                    <div class="mt-8 grid items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($subcategories as $sub)
                            <a
                                data-reveal
                                href="{{ route('products.category', $sub->slug) }}"
                                class="group magnetic-card relative flex h-full flex-col overflow-hidden rounded-[1.7rem] border border-slate-200 bg-white shadow-lg shadow-slate-900/5 transition-all duration-500 hover:-translate-y-3 hover:scale-[1.02] hover:border-[#015ea4]/35 hover:shadow-2xl hover:shadow-[#015ea4]/15"
                                data-mouse-depth="4"
                            >
                                <div class="relative overflow-hidden">
                                    @if ($sub->image)
                                        <img
                                            class="h-52 w-full object-cover transition duration-700 group-hover:scale-110"
                                            src="{{ asset('storage/'.$sub->image) }}"
                                            alt="{{ $sub->name }}"
                                            data-parallax="30"
                                        >
                                    @else
                                        <div class="h-52 bg-gradient-to-br from-[#015ea4]/80 to-slate-950"></div>
                                    @endif

                                    <div
                                        class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-transparent transition duration-500 group-hover:from-[#015ea4]/85 group-hover:via-[#015ea4]/25"
                                    ></div>
                                </div>

                                <div class="flex flex-1 flex-col p-6">
                                    <h3
                                        class="text-lg font-black leading-snug text-slate-950 transition duration-300 group-hover:text-[#015ea4]"
                                    >
                                        {{ $sub->name }}
                                    </h3>

                                    <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-slate-600">
                                        {{
                                            $sub->description
                                                ?: 'Explore related product groups, technical options, and sourcing support under this subcategory.'
                                        }}
                                    </p>

                                    <div class="mt-auto pt-6 text-sm font-black text-[#015ea4]">
                                        Open subcategory →
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <div class="my-14 border-t border-slate-200"></div>
                </div>
            @endif


            <div>
                <div data-reveal class="section-kicker">
                    PRODUCTS
                </div>

                <h2 data-reveal class="mt-3 section-title">
                    Available products
                </h2>

                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($products as $product)
                        <a
                            data-reveal
                            href="{{ route('products.show', $product->slug) }}"
                            class="group magnetic-card relative flex h-full flex-col overflow-hidden rounded-[1.7rem] border border-slate-200 bg-white shadow-lg shadow-slate-900/5 transition-all duration-500 hover:-translate-y-3 hover:scale-[1.02] hover:border-[#015ea4]/35 hover:shadow-2xl hover:shadow-[#015ea4]/15"
                            data-mouse-depth="4"
                        >
                            <div class="relative overflow-hidden">
                                <img
                                    class="h-56 w-full object-cover transition duration-700 group-hover:scale-110"
                                    src="{{ $product->cover_image
                                        ? asset('storage/'.$product->cover_image)
                                        : asset('assets/images/products/default.jpg')
                                    }}"
                                    alt="{{ $product->name }}"
                                >

                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent opacity-70 transition duration-500 group-hover:opacity-90"
                                ></div>
                            </div>

                            <div class="flex flex-1 flex-col p-6">
                                <h3
                                    class="text-lg font-black text-slate-950 transition duration-300 group-hover:text-[#015ea4]"
                                >
                                    {{ $product->name }}
                                </h3>

                                @if ($product->short_desc)
                                    <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-slate-600">
                                        {{ $product->short_desc }}
                                    </p>
                                @endif

                                <div class="mt-auto pt-6 text-sm font-black text-[#015ea4]">
                                    View details →
                                </div>
                            </div>
                        </a>
                    @empty
                        <div
                            data-reveal
                            class="col-span-full rounded-[2rem] border border-slate-200 bg-white p-10 text-center text-slate-500 shadow-lg"
                        >
                            No products available yet.
                        </div>
                    @endforelse
                </div>

                <div data-reveal class="mt-10">
                    {{ $products->links() }}
                </div>
            </div>


            <div
                data-reveal
                class="mt-14 relative overflow-hidden rounded-[2rem] border border-white/10 bg-slate-950 p-8 text-white shadow-2xl shadow-slate-900/20"
            >
                <div
                    class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-[#015ea4]/35 blur-3xl"
                ></div>

                <div
                    class="absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-[#711726]/28 blur-3xl"
                ></div>

                <div class="relative grid gap-6 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-8">
                        <div
                            class="text-sm font-black uppercase tracking-[0.22em] text-white/60"
                        >
                            Need help?
                        </div>

                        <p class="mt-3 text-white/75">
                            Share your technical requirements and timeline.
                            We will guide you to the right solution.
                        </p>
                    </div>

                    <div class="lg:col-span-4 lg:text-right">
                        <a
                            href="{{ route('contact') }}"
                            class="btn bg-white text-[#015ea4] hover:bg-[#015ea4] hover:text-white"
                        >
                            Contact Sales
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endif


@push('schema')
<script type="application/ld+json">
{
    "@@context": "https://schema.org"
    "@type": "CollectionPage",
    "name": @json($category->name),
    "description": @json(
        $category->description
            ?: 'Industrial products and solutions in ' . $category->name
    ),
    "url": @json(route('products.category', $category->slug))
}
</script>
@endpush

@endsection