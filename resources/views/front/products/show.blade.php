@extends('front.layout')

@section('title', $product->name)

@section(
    'meta_description',
    $product->short_desc
        ?: \Illuminate\Support\Str::limit(
            strip_tags(
                $product->description
                    ?: 'Industrial product details, specifications, features, and sourcing inquiry support.'
            ),
            155
        )
)

@section(
    'meta_image',
    $product->cover_image
        ? asset('storage/'.$product->cover_image)
        : asset('assets/images/og-image.jpg')
)

@section('canonical', route('products.show', $product->slug))

@section('content')

@php
    $gallery = $product->images;

    $initial = $product->cover_image
        ? asset('storage/' . $product->cover_image)
        : (
            $gallery->first()
                ? asset('storage/' . $gallery->first()->path)
                : asset('assets/images/products/default.jpg')
        );

    $thumbs = [];

    if ($product->cover_image) {
        $thumbs[] = asset('storage/' . $product->cover_image);
    }

    foreach ($gallery as $img) {
        $thumbs[] = asset('storage/' . $img->path);
    }

    if (count($thumbs) === 0) {
        $thumbs = [
            asset('assets/images/products/default.jpg')
        ];
    }

    $rawDetail = $product->rawMaterialDetail;

    $parameters = $rawDetail?->parameters ?? [];
    $keyProperties = $rawDetail?->key_properties ?? [];
    $applications = $rawDetail?->applications ?? [];

    $specifications = $rawDetail?->specifications ?? [];
    $specificationColumns = $specifications['columns'] ?? [];
    $specificationRows = $specifications['rows'] ?? [];
@endphp


@if ($isRawMaterial)

    {{-- =====================================================
         RAW MATERIAL PRODUCT PAGE
    ====================================================== --}}

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-white">
        <div class="absolute inset-0">
            <div class="absolute -right-32 top-10 h-96 w-96 rounded-full bg-[#015ea4]/8 blur-3xl"></div>
            <div class="absolute -left-32 bottom-0 h-80 w-80 rounded-full bg-[#711726]/5 blur-3xl"></div>
        </div>

        <div class="container-max relative py-16 lg:py-20">
            <nav
                data-reveal
                class="flex flex-wrap items-center gap-y-2 text-sm font-semibold text-slate-500"
            >
                <a
                    class="transition hover:text-slate-900"
                    href="{{ route('home') }}"
                >
                    Home
                </a>

                <span class="mx-2">/</span>

                <a
                    class="transition hover:text-slate-900"
                    href="{{ route('products.index') }}"
                >
                    Products
                </a>

                @foreach ($breadcrumbs as $crumb)
                    <span class="mx-2">/</span>

                    <a
                        class="transition hover:text-slate-900"
                        href="{{ route('products.category', $crumb->slug) }}"
                    >
                        {{ $crumb->name }}
                    </a>
                @endforeach

                <span class="mx-2">/</span>

                <span class="text-slate-900">
                    {{ $product->name }}
                </span>
            </nav>

            <div class="mt-8 grid gap-10 lg:grid-cols-12 lg:items-start">

                {{-- Product Image --}}
                <div
                    class="lg:col-span-5"
                    x-data="{ active: '{{ $initial }}' }"
                >
                    <div
                        data-reveal
                        class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white p-3 shadow-2xl shadow-slate-900/10"
                    >
                        <img
                            :src="active"
                            class="h-[420px] w-full rounded-[1.5rem] object-cover"
                            alt="{{ $product->name }}"
                        >
                    </div>

                    @if (count($thumbs) > 1)
                        <div
                            data-reveal
                            class="mt-4 grid grid-cols-4 gap-3"
                        >
                            @foreach ($thumbs as $src)
                                <button
                                    type="button"
                                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-1 transition duration-300 hover:-translate-y-1 hover:border-[#015ea4]/40 hover:shadow-lg"
                                    @click="active = '{{ $src }}'"
                                >
                                    <img
                                        src="{{ $src }}"
                                        class="h-20 w-full rounded-xl object-cover"
                                        alt="{{ $product->name }} thumbnail"
                                    >
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>


                {{-- Product Identity --}}
                <div class="lg:col-span-7">
                    <div
                        data-reveal
                        class="rounded-[2rem] border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 lg:p-9"
                    >
                        <div class="section-kicker">
                            RAW MATERIAL
                        </div>

                        @if ($rawDetail?->item_name)
                            <div
                                class="mt-5 inline-flex rounded-xl bg-[#015ea4]/8 px-3.5 py-2 text-sm font-black text-[#015ea4]"
                            >
                                {{ $rawDetail->item_name }}
                            </div>
                        @endif

                        <h1
                            class="mt-5 text-4xl font-black leading-tight tracking-[-0.04em] text-slate-950 md:text-5xl"
                        >
                            {{ $product->name }}
                        </h1>

                        @if ($product->short_desc)
                            <p class="mt-5 max-w-2xl text-lg leading-relaxed text-slate-600">
                                {{ $product->short_desc }}
                            </p>
                        @endif


                        {{-- Chemical Information --}}
                        @if (
                            $rawDetail?->chemical_name ||
                            $rawDetail?->molecular_weight ||
                            $rawDetail?->molecular_formula ||
                            $rawDetail?->einecs
                        )
                            <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200">
                                @if ($rawDetail?->chemical_name)
                                    <div class="grid gap-2 border-b border-slate-100 px-5 py-4 sm:grid-cols-12">
                                        <div class="text-sm font-black text-slate-500 sm:col-span-4">
                                            Chemical Name
                                        </div>

                                        <div class="text-sm font-bold text-slate-900 sm:col-span-8">
                                            {{ $rawDetail->chemical_name }}
                                        </div>
                                    </div>
                                @endif

                                @if ($rawDetail?->molecular_weight)
                                    <div class="grid gap-2 border-b border-slate-100 px-5 py-4 sm:grid-cols-12">
                                        <div class="text-sm font-black text-slate-500 sm:col-span-4">
                                            Molecular Weight
                                        </div>

                                        <div class="text-sm font-bold text-slate-900 sm:col-span-8">
                                            {{ $rawDetail->molecular_weight }}
                                        </div>
                                    </div>
                                @endif

                                @if ($rawDetail?->molecular_formula)
                                    <div class="grid gap-2 border-b border-slate-100 px-5 py-4 sm:grid-cols-12">
                                        <div class="text-sm font-black text-slate-500 sm:col-span-4">
                                            Molecular Formula
                                        </div>

                                        <div class="break-words text-sm font-bold text-slate-900 sm:col-span-8">
                                            {{ $rawDetail->molecular_formula }}
                                        </div>
                                    </div>
                                @endif

                                @if ($rawDetail?->einecs)
                                    <div class="grid gap-2 px-5 py-4 sm:grid-cols-12">
                                        <div class="text-sm font-black text-slate-500 sm:col-span-4">
                                            EINECS
                                        </div>

                                        <div class="text-sm font-bold text-slate-900 sm:col-span-8">
                                            {{ $rawDetail->einecs }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif


                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a
                                href="#inquiry"
                                class="btn btn-primary"
                            >
                                Request Consultation
                            </a>

                            <a
                                href="{{ route(
                                    'products.category',
                                    [
                                        'slug' => 'raw-materials',
                                        'application' => $product->category?->slug,
                                    ]
                                ) }}"
                                class="btn btn-outline"
                            >
                                Back to Materials
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    {{-- Main Detail Content --}}
    <section class="section relative overflow-hidden bg-slate-50">
        <div
            class="absolute -right-32 top-24 h-96 w-96 rounded-full bg-[#015ea4]/8 blur-3xl"
        ></div>

        <div
            class="absolute -left-32 bottom-20 h-96 w-96 rounded-full bg-[#711726]/6 blur-3xl"
        ></div>

        <div class="container-max relative">
            <div class="grid gap-8 lg:grid-cols-12">

                {{-- Main Technical Content --}}
                <div class="space-y-8 lg:col-span-8">

                    {{-- Overview --}}
                    <section
                        data-reveal
                        class="rounded-[2rem] border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 lg:p-8"
                    >
                        <div class="section-kicker">
                            PRODUCT OVERVIEW
                        </div>

                        <h2 class="mt-3 text-2xl font-black text-slate-950">
                            Product Description
                        </h2>

                        <div class="mt-5 whitespace-pre-line leading-relaxed text-slate-600">
                            {{
                                $product->description
                                    ?: 'Product information is available upon request. Contact our team for application guidance and sourcing support.'
                            }}
                        </div>
                    </section>


                    {{-- Product Parameters --}}
                    @if (count($parameters))
                        <section
                            data-reveal
                            class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl shadow-slate-900/5"
                        >
                            <div class="border-b border-slate-200 px-7 py-6">
                                <div class="section-kicker">
                                    PRODUCT PARAMETERS
                                </div>

                                <h2 class="mt-3 text-2xl font-black text-slate-950">
                                    General Parameters
                                </h2>
                            </div>

                            <div class="divide-y divide-slate-100">
                                @foreach ($parameters as $parameter)
                                    @if (
                                        filled($parameter['name'] ?? null) ||
                                        filled($parameter['value'] ?? null)
                                    )
                                        <div class="grid gap-2 px-7 py-4 sm:grid-cols-12">
                                            <div class="text-sm font-black text-slate-600 sm:col-span-5">
                                                {{ $parameter['name'] ?? '—' }}
                                            </div>

                                            <div class="text-sm font-semibold text-slate-900 sm:col-span-7">
                                                {{ $parameter['value'] ?? '—' }}
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endif


                    {{-- Key Properties --}}
                    @if (count($keyProperties))
                        <section
                            data-reveal
                            class="rounded-[2rem] border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 lg:p-8"
                        >
                            <div class="section-kicker">
                                KEY PROPERTIES
                            </div>

                            <h2 class="mt-3 text-2xl font-black text-slate-950">
                                Product Characteristics
                            </h2>

                            <div class="mt-6 grid gap-3">
                                @foreach ($keyProperties as $property)
                                    @if (filled($property))
                                        <div class="flex gap-3 rounded-2xl bg-slate-50 p-4">
                                            <span
                                                class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-[#015ea4]"
                                            ></span>

                                            <span class="text-sm leading-relaxed text-slate-700">
                                                {{ $property }}
                                            </span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endif


                    {{-- Technical Specifications --}}
                    @if (
                        count($specificationColumns) ||
                        count($specificationRows)
                    )
                        <section
                            data-reveal
                            class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl shadow-slate-900/5"
                        >
                            <div class="border-b border-slate-200 px-7 py-6">
                                <div class="section-kicker">
                                    TECHNICAL SPECIFICATIONS
                                </div>

                                <h2 class="mt-3 text-2xl font-black text-slate-950">
                                    Specification Data
                                </h2>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th
                                                class="min-w-[190px] px-6 py-4 text-left font-black text-slate-600"
                                            >
                                                Specification
                                            </th>

                                            @foreach ($specificationColumns as $column)
                                                <th
                                                    class="min-w-[150px] px-6 py-4 text-left font-black text-slate-600"
                                                >
                                                    {{ $column ?: '—' }}
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($specificationRows as $row)
                                            <tr class="transition hover:bg-slate-50/70">
                                                <td class="px-6 py-4 font-black text-slate-800">
                                                    {{ $row['label'] ?? '—' }}
                                                </td>

                                                @foreach ($specificationColumns as $columnIndex => $column)
                                                    <td class="px-6 py-4 text-slate-600">
                                                        {{
                                                            $row['values'][$columnIndex]
                                                                ?? '—'
                                                        }}
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif


                    {{-- Applications --}}
                    @if (count($applications))
                        <section
                            data-reveal
                            class="rounded-[2rem] border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 lg:p-8"
                        >
                            <div class="section-kicker">
                                APPLICATIONS
                            </div>

                            <h2 class="mt-3 text-2xl font-black text-slate-950">
                                Typical Uses
                            </h2>

                            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                                @foreach ($applications as $application)
                                    @if (filled($application))
                                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                                            <div class="flex gap-3">
                                                <div
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#015ea4]/10 text-sm font-black text-[#015ea4]"
                                                >
                                                    ✓
                                                </div>

                                                <div class="pt-1 text-sm font-semibold leading-relaxed text-slate-700">
                                                    {{ $application }}
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- Storage & Handling --}}
                    @if ($rawDetail?->storage_handling)
                        <section
                            data-reveal
                            class="rounded-[2rem] border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 lg:p-8"
                        >
                            <div class="section-kicker">
                                STORAGE & HANDLING
                            </div>

                            <h2 class="mt-3 text-2xl font-black text-slate-950">
                                Handling Guidance
                            </h2>

                            <div class="mt-5 whitespace-pre-line leading-relaxed text-slate-600">
                                {{ $rawDetail->storage_handling }}
                            </div>
                        </section>
                    @endif
                </div>


                {{-- Right Sidebar --}}
                <div class="space-y-6 lg:col-span-4">

                    {{-- Inquiry --}}
                    <div
                        id="inquiry"
                        data-reveal
                        class="rounded-[2rem] border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 lg:sticky lg:top-28"
                    >
                        <div class="section-kicker">
                            PRODUCT INQUIRY
                        </div>

                        <h2 class="mt-3 text-2xl font-black leading-tight text-slate-950">
                            Request product information.
                        </h2>

                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Share your required specification, quantity,
                            application, and delivery destination.
                        </p>

                        <form
                            class="mt-7 grid gap-4"
                            method="POST"
                            action="{{ route('inquiry.product', $product->slug) }}"
                        >
                            @csrf

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Name
                                </label>

                                <input
                                    name="name"
                                    value="{{ old('name') }}"
                                    class="field mt-1"
                                    required
                                >

                                @error('name')
                                    <div class="mt-1 text-sm text-[#711726]">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Email
                                </label>

                                <input
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    class="field mt-1"
                                    required
                                >

                                @error('email')
                                    <div class="mt-1 text-sm text-[#711726]">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Phone
                                </label>

                                <input
                                    name="phone"
                                    value="{{ old('phone') }}"
                                    class="field mt-1"
                                >

                                @error('phone')
                                    <div class="mt-1 text-sm text-[#711726]">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Company
                                </label>

                                <input
                                    name="company"
                                    value="{{ old('company') }}"
                                    class="field mt-1"
                                >

                                @error('company')
                                    <div class="mt-1 text-sm text-[#711726]">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Subject
                                </label>

                                <input
                                    name="subject"
                                    value="{{ old(
                                        'subject',
                                        'Raw material inquiry: ' . $product->name
                                    ) }}"
                                    class="field mt-1"
                                >

                                @error('subject')
                                    <div class="mt-1 text-sm text-[#711726]">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Message
                                </label>

                                <textarea
                                    name="message"
                                    rows="6"
                                    class="field mt-1"
                                    required
                                >{{ old('message') }}</textarea>

                                @error('message')
                                    <div class="mt-1 text-sm text-[#711726]">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <button
                                class="btn btn-primary mt-1 w-full"
                                type="submit"
                            >
                                Submit Inquiry
                            </button>
                        </form>
                    </div>
                </div>
            </div>


            {{-- Related Materials --}}
            @if ($relatedProducts->count())
                <section
                    data-reveal
                    class="mt-14"
                >
                    <div class="section-kicker">
                        RELATED MATERIALS
                    </div>

                    <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <h2 class="section-title">
                            Related products
                        </h2>

                        <a
                            href="{{ route(
                                'products.category',
                                [
                                    'slug' => 'raw-materials',
                                    'application' => $product->category?->slug,
                                ]
                            ) }}"
                            class="text-sm font-black text-[#015ea4]"
                        >
                            View all →
                        </a>
                    </div>

                    <div class="mt-7 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($relatedProducts as $related)
                            <a
                                href="{{ route('products.show', $related->slug) }}"
                                class="group rounded-[1.6rem] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5 transition duration-300 hover:-translate-y-1 hover:border-[#015ea4]/30 hover:shadow-xl"
                            >
                                @if ($related->rawMaterialDetail?->item_name)
                                    <div class="text-xs font-black uppercase tracking-[0.15em] text-[#015ea4]">
                                        {{ $related->rawMaterialDetail->item_name }}
                                    </div>
                                @endif

                                <h3
                                    class="mt-3 text-lg font-black leading-snug text-slate-950 transition group-hover:text-[#015ea4]"
                                >
                                    {{ $related->name }}
                                </h3>

                                @if ($related->rawMaterialDetail?->chemical_name)
                                    <p class="mt-2 text-sm leading-relaxed text-slate-500">
                                        {{ $related->rawMaterialDetail->chemical_name }}
                                    </p>
                                @endif

                                <div class="mt-5 text-sm font-black text-[#015ea4]">
                                    View details →
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </section>


@else

    {{-- =====================================================
         STANDARD PRODUCT PAGE
         Existing products keep the original design
    ====================================================== --}}

    <section class="relative overflow-hidden bg-white">
        <div class="absolute inset-0">
            <img
                class="h-full w-full object-cover opacity-40"
                src="{{ $product->cover_image
                    ? asset('storage/'.$product->cover_image)
                    : asset('assets/images/products/default.jpg')
                }}"
                alt="{{ $product->name }}"
                data-parallax="70"
            >

            <div class="absolute inset-0 bg-gradient-to-r from-[#061421]/95 via-[#015ea4]/65 to-transparent"></div>
        </div>

        <div class="relative container-max py-20 lg:py-24">
            <nav
                data-reveal
                class="text-sm font-semibold text-white/80"
            >
                <a
                    class="transition hover:text-white"
                    href="{{ route('home') }}"
                >
                    Home
                </a>

                <span class="mx-2">/</span>

                <a
                    class="transition hover:text-white"
                    href="{{ route('products.index') }}"
                >
                    Products
                </a>

                @foreach ($breadcrumbs as $crumb)
                    <span class="mx-2">/</span>

                    <a
                        class="transition hover:text-white"
                        href="{{ route('products.category', $crumb->slug) }}"
                    >
                        {{ $crumb->name }}
                    </a>
                @endforeach

                <span class="mx-2">/</span>

                <span class="text-white">
                    {{ $product->name }}
                </span>
            </nav>

            <div class="mt-6 max-w-3xl">
                <h1
                    data-reveal
                    class="mt-6 text-4xl font-black leading-tight tracking-[-0.04em] text-white md:text-6xl"
                >
                    {{ $product->name }}
                </h1>

                <p
                    data-reveal
                    class="mt-5 max-w-2xl text-lg leading-relaxed text-white/80"
                >
                    {{
                        $product->short_desc
                            ?: 'Review product details, available features, and submit an inquiry for specifications, pricing, and delivery coordination.'
                    }}
                </p>

                <div
                    data-reveal
                    class="mt-8 flex flex-col gap-4 sm:flex-row"
                >
                    <a
                        href="#inquiry"
                        class="btn bg-white text-[#015ea4] hover:bg-[#015ea4] hover:text-white"
                    >
                        Start Inquiry
                    </a>

                    @if ($product->brochure_pdf)
                        <a
                            class="btn btn-outline"
                            href="{{ asset('storage/' . $product->brochure_pdf) }}"
                            target="_blank"
                            rel="noopener"
                        >
                            Download Brochure
                        </a>
                    @else
                        <a
                            class="btn btn-outline"
                            href="{{ route('contact') }}"
                        >
                            Request Brochure
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>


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
            <div class="grid gap-10 lg:grid-cols-12">

                {{-- Gallery --}}
                <div
                    class="lg:col-span-6"
                    x-data="{ active: '{{ $initial }}' }"
                >
                    <div
                        data-reveal
                        class="magnetic-card overflow-hidden rounded-[2rem] border border-slate-200 bg-white p-3 shadow-2xl shadow-slate-900/10"
                        data-mouse-depth="5"
                    >
                        <img
                            :src="active"
                            class="h-[430px] w-full rounded-[1.5rem] object-cover"
                            alt="{{ $product->name }}"
                        >
                    </div>

                    <div
                        data-reveal
                        class="mt-4 grid grid-cols-4 gap-3"
                    >
                        @foreach ($thumbs as $src)
                            <button
                                type="button"
                                class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-1 transition duration-300 hover:-translate-y-1 hover:border-[#015ea4]/40 hover:shadow-lg"
                                @click="active = '{{ $src }}'"
                            >
                                <img
                                    src="{{ $src }}"
                                    class="h-20 w-full rounded-xl object-cover"
                                    alt="Thumbnail"
                                >
                            </button>
                        @endforeach
                    </div>

                    <div
                        data-reveal
                        class="mt-6 rounded-[2rem] border border-slate-200 bg-white p-7 shadow-lg shadow-slate-900/5"
                    >
                        <div class="section-kicker">
                            DOCUMENTATION SUPPORT
                        </div>

                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Upon request, we can support available datasheets,
                            packing details, lead-time guidance, compatibility notes,
                            and delivery coordination.
                        </p>
                    </div>
                </div>


                {{-- Overview --}}
                <div class="lg:col-span-6">
                    <div
                        data-reveal
                        class="rounded-[2rem] border border-slate-200 bg-white p-8 shadow-xl shadow-slate-900/5"
                    >
                        <div class="section-kicker">
                            OVERVIEW
                        </div>

                        <div class="mt-5 whitespace-pre-line leading-relaxed text-slate-600">
                            {{
                                $product->description
                                    ?: 'This product page provides a structured overview for professional inquiries.'
                            }}
                        </div>

                        <div class="mt-8 border-t border-slate-200 pt-7">
                            <div class="section-kicker">
                                KEY FEATURES
                            </div>

                            <ul class="mt-5 grid gap-3 text-sm text-slate-700">
                                @forelse ($product->features as $feature)
                                    <li class="flex gap-3 rounded-2xl bg-slate-50 p-4">
                                        <span
                                            class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-black"
                                        ></span>

                                        <span>
                                            {{ $feature->text }}
                                        </span>
                                    </li>
                                @empty
                                    <li class="flex gap-3 rounded-2xl bg-slate-50 p-4">
                                        <span
                                            class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-[#711726]"
                                        ></span>

                                        <span>
                                            Provide your requirements and we will confirm specifications,
                                            compatibility, and deliverables.
                                        </span>
                                    </li>
                                @endforelse
                            </ul>
                        </div>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            @if ($product->brochure_pdf)
                                <a
                                    class="btn btn-primary"
                                    href="{{ asset('storage/' . $product->brochure_pdf) }}"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Download Brochure
                                </a>
                            @else
                                <a
                                    class="btn btn-primary"
                                    href="{{ route('contact') }}"
                                >
                                    Request Brochure
                                </a>
                            @endif

                            <a
                                class="btn btn-outline"
                                href="#inquiry"
                            >
                                Start Inquiry
                            </a>
                        </div>
                    </div>


                    {{-- Inquiry --}}
                    <div
                        id="inquiry"
                        data-reveal
                        class="mt-8 rounded-[2rem] border border-slate-200 bg-white p-8 shadow-xl shadow-slate-900/5"
                    >
                        <div class="section-kicker">
                            PRODUCT INQUIRY
                        </div>

                        <h2 class="mt-3 text-2xl font-black text-slate-950">
                            Request specifications and commercial terms.
                        </h2>

                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Include required standards, capacity, utilities,
                            quantity, and delivery destination to help us respond accurately.
                        </p>

                        <form
                            class="mt-8 grid gap-4"
                            method="POST"
                            action="{{ route('inquiry.product', $product->slug) }}"
                        >
                            @csrf

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="text-sm font-bold text-slate-800">
                                        Name
                                    </label>

                                    <input
                                        name="name"
                                        value="{{ old('name') }}"
                                        class="field mt-1"
                                        required
                                    >

                                    @error('name')
                                        <div class="mt-1 text-sm text-[#711726]">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-bold text-slate-800">
                                        Email
                                    </label>

                                    <input
                                        name="email"
                                        type="email"
                                        value="{{ old('email') }}"
                                        class="field mt-1"
                                        required
                                    >

                                    @error('email')
                                        <div class="mt-1 text-sm text-[#711726]">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="text-sm font-bold text-slate-800">
                                        Phone
                                    </label>

                                    <input
                                        name="phone"
                                        value="{{ old('phone') }}"
                                        class="field mt-1"
                                    >
                                </div>

                                <div>
                                    <label class="text-sm font-bold text-slate-800">
                                        Company
                                    </label>

                                    <input
                                        name="company"
                                        value="{{ old('company') }}"
                                        class="field mt-1"
                                    >
                                </div>
                            </div>

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Subject
                                </label>

                                <input
                                    name="subject"
                                    value="{{ old(
                                        'subject',
                                        'Product inquiry: ' . $product->name
                                    ) }}"
                                    class="field mt-1"
                                >
                            </div>

                            <div>
                                <label class="text-sm font-bold text-slate-800">
                                    Message
                                </label>

                                <textarea
                                    name="message"
                                    rows="6"
                                    class="field mt-1"
                                    required
                                >{{ old('message') }}</textarea>
                            </div>

                            <div class="pt-2">
                                <button
                                    class="btn btn-primary w-full sm:w-auto"
                                    type="submit"
                                >
                                    Submit Inquiry
                                </button>
                            </div>
                        </form>
                    </div>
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
                            Not exactly what you need?
                        </div>

                        <p class="mt-3 text-white/75">
                            Send photos, drawings, capacity, standards, and target delivery date.
                            We will help clarify the suitable product direction.
                        </p>
                    </div>

                    <div class="lg:col-span-4 lg:text-right">
                        <a
                            href="{{ route('contact') }}"
                            class="btn bg-white text-[#015ea4] hover:bg-[#015ea4] hover:text-white"
                        >
                            Ask for Sourcing Support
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
    "@type": "Product",
    "name": @json($product->name),
    "description": @json(
        $product->short_desc
            ?: \Illuminate\Support\Str::limit(
                strip_tags(
                    $product->description
                        ?: 'Industrial product available for sourcing inquiry.'
                ),
                180
            )
    ),
    "image": @json(
        $product->cover_image
            ? asset('storage/'.$product->cover_image)
            : asset('assets/images/products/default.jpg')
    ),
    "url": @json(route('products.show', $product->slug)),
    "brand": {
        "@type": "Brand",
        "name": @json($settings['company_name'] ?? 'NINGBO PASAFEITE')
    }
}
</script>
@endpush

@endsection