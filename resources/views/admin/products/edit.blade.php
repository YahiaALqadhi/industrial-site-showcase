@extends('admin.layout')

@section('title', 'Edit Product')
@section('page_title', 'Edit Product')
@section('page_subtitle', 'Update product details, media, gallery, and technical information')

@section('content')
@php
    $detail = $product->rawMaterialDetail;

    $savedRawMaterial = $detail ? [
        'item_name' => $detail->item_name,
        'chemical_name' => $detail->chemical_name,
        'molecular_weight' => $detail->molecular_weight,
        'molecular_formula' => $detail->molecular_formula,
        'einecs' => $detail->einecs,
        'parameters' => $detail->parameters ?? [],
        'key_properties' => $detail->key_properties ?? [],
        'specifications' => $detail->specifications ?? [],
        'applications' => $detail->applications ?? [],
        'storage_handling' => $detail->storage_handling,
    ] : [];

    $initialRawMaterial = old('raw_material', $savedRawMaterial);
@endphp

<form
    method="POST"
    action="{{ route('admin.products.update', $product) }}"
    enctype="multipart/form-data"
    class="grid gap-6 lg:grid-cols-12"
    x-data="productEditForm(
        @js($rawMaterialCategoryIds),
        @js(old('category_id', $product->category_id)),
        @js(old('features', $product->features->pluck('text')->values()->all())),
        @js($initialRawMaterial)
    )"
>
    @csrf
    @method('PUT')

    <div class="space-y-6 lg:col-span-8">

        {{-- Core Information --}}
        <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <div class="border-b border-slate-200 px-6 py-5">
                <div class="section-kicker">Product Details</div>

                <h2 class="mt-2 text-xl font-black text-slate-950">
                    Core information
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Update product identity, category, descriptions, and visibility.
                </p>
            </div>

            <div class="grid gap-5 p-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="text-sm font-black text-slate-800">
                        Name
                    </label>

                    <input
                        class="field mt-2"
                        name="name"
                        value="{{ old('name', $product->name) }}"
                        required
                    >

                    <x-input-error
                        :messages="$errors->get('name')"
                        class="mt-2 text-sm text-[#711726]"
                    />
                </div>

                <div>
                    <label class="text-sm font-black text-slate-800">
                        Category
                    </label>

                    <select
                        class="field mt-2"
                        name="category_id"
                        x-model="categoryId"
                        required
                    >
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">
                                @if ($cat->parent)
                                    {{ $cat->parent->name }} → {{ $cat->name }}
                                @else
                                    {{ $cat->name }}
                                @endif
                            </option>
                        @endforeach
                    </select>

                    <x-input-error
                        :messages="$errors->get('category_id')"
                        class="mt-2 text-sm text-[#711726]"
                    />
                </div>

                <div>
                    <label class="text-sm font-black text-slate-800">
                        Slug
                    </label>

                    <input
                        class="field mt-2"
                        name="slug"
                        value="{{ old('slug', $product->slug) }}"
                    >

                    <x-input-error
                        :messages="$errors->get('slug')"
                        class="mt-2 text-sm text-[#711726]"
                    />
                </div>

                <div class="md:col-span-2">
                    <label class="text-sm font-black text-slate-800">
                        Short description
                    </label>

                    <input
                        class="field mt-2"
                        name="short_desc"
                        value="{{ old('short_desc', $product->short_desc) }}"
                    >

                    <x-input-error
                        :messages="$errors->get('short_desc')"
                        class="mt-2 text-sm text-[#711726]"
                    />
                </div>

                <div class="md:col-span-2">
                    <label class="text-sm font-black text-slate-800">
                        Full description
                    </label>

                    <textarea
                        class="field mt-2"
                        name="description"
                        rows="7"
                        data-lenis-prevent
                    >{{ old('description', $product->description) }}</textarea>

                    <x-input-error
                        :messages="$errors->get('description')"
                        class="mt-2 text-sm text-[#711726]"
                    />
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <input
                        id="is_active"
                        type="checkbox"
                        name="is_active"
                        value="1"
                        class="h-5 w-5 rounded border-slate-300 text-[#015ea4] focus:ring-[#015ea4]"
                        @checked(old('is_active', $product->is_active))
                    >

                    <label
                        for="is_active"
                        class="text-sm font-black text-slate-800"
                    >
                        Active product
                    </label>
                </div>
            </div>
        </div>

        {{-- Raw Material Details --}}
        <div
            x-show="isRawMaterial"
            class="overflow-hidden rounded-[2rem] border border-[#015ea4]/20 bg-white shadow-xl shadow-slate-900/5"
        >
            <div class="border-b border-slate-200 bg-[#015ea4]/5 px-6 py-5">
                <div class="section-kicker">
                    Raw Material Details
                </div>

                <h2 class="mt-2 text-xl font-black text-slate-950">
                    Chemical and technical information
                </h2>

                <p class="mt-1 text-sm leading-relaxed text-slate-500">
                    These fields are used only for products within the Raw Materials section.
                </p>
            </div>

            {{-- Basic Information --}}
            <div class="border-b border-slate-200 p-6">
                <h3 class="text-base font-black text-slate-950">
                    Basic information
                </h3>

                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-black text-slate-800">
                            Item Name
                        </label>

                        <input
                            class="field mt-2"
                            name="raw_material[item_name]"
                            x-model="rawMaterial.item_name"
                            placeholder="e.g. APG"
                        >

                        <x-input-error
                            :messages="$errors->get('raw_material.item_name')"
                            class="mt-2 text-sm text-[#711726]"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-black text-slate-800">
                            Chemical Name
                        </label>

                        <input
                            class="field mt-2"
                            name="raw_material[chemical_name]"
                            x-model="rawMaterial.chemical_name"
                            placeholder="e.g. Alkyl Poly Glucosides"
                        >

                        <x-input-error
                            :messages="$errors->get('raw_material.chemical_name')"
                            class="mt-2 text-sm text-[#711726]"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-black text-slate-800">
                            Molecular Weight
                            <span class="font-medium text-slate-400">
                                (optional)
                            </span>
                        </label>

                        <input
                            class="field mt-2"
                            name="raw_material[molecular_weight]"
                            x-model="rawMaterial.molecular_weight"
                        >
                    </div>

                    <div>
                        <label class="text-sm font-black text-slate-800">
                            Molecular Formula
                            <span class="font-medium text-slate-400">
                                (optional)
                            </span>
                        </label>

                        <input
                            class="field mt-2"
                            name="raw_material[molecular_formula]"
                            x-model="rawMaterial.molecular_formula"
                        >
                    </div>

                    <div>
                        <label class="text-sm font-black text-slate-800">
                            EINECS
                            <span class="font-medium text-slate-400">
                                (optional)
                            </span>
                        </label>

                        <input
                            class="field mt-2"
                            name="raw_material[einecs]"
                            x-model="rawMaterial.einecs"
                        >
                    </div>
                </div>
            </div>

            {{-- Product Parameters --}}
            <div class="border-b border-slate-200 p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-950">
                            Product Parameters
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Add flexible parameter and value pairs.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="btn btn-outline"
                        @click="addParameter()"
                    >
                        Add Parameter
                    </button>
                </div>

                <div class="mt-5 grid gap-3">
                    <template
                        x-for="(row, index) in rawMaterial.parameters"
                        :key="row.id"
                    >
                        <div class="grid gap-3 md:grid-cols-12">
                            <div class="md:col-span-5">
                                <input
                                    class="field"
                                    :name="`raw_material[parameters][${index}][name]`"
                                    x-model="row.name"
                                    placeholder="Parameter name"
                                >
                            </div>

                            <div class="md:col-span-6">
                                <input
                                    class="field"
                                    :name="`raw_material[parameters][${index}][value]`"
                                    x-model="row.value"
                                    placeholder="Value"
                                >
                            </div>

                            <div class="md:col-span-1">
                                <button
                                    type="button"
                                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[#711726]/10 font-black text-[#711726] transition hover:bg-[#711726] hover:text-white"
                                    @click="removeParameter(index)"
                                >
                                    ×
                                </button>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="rawMaterial.parameters.length === 0"
                        class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500"
                    >
                        No product parameters added yet.
                    </div>
                </div>
            </div>

            {{-- Key Properties --}}
            <div class="border-b border-slate-200 p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-950">
                            Key Properties
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Add important characteristics of the raw material.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="btn btn-outline"
                        @click="addKeyProperty()"
                    >
                        Add Property
                    </button>
                </div>

                <div class="mt-5 grid gap-3">
                    <template
                        x-for="(row, index) in rawMaterial.key_properties"
                        :key="row.id"
                    >
                        <div class="grid gap-3 md:grid-cols-12">
                            <div class="md:col-span-11">
                                <input
                                    class="field"
                                    :name="`raw_material[key_properties][${index}]`"
                                    x-model="row.text"
                                    placeholder="Property"
                                >
                            </div>

                            <div class="md:col-span-1">
                                <button
                                    type="button"
                                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[#711726]/10 font-black text-[#711726] transition hover:bg-[#711726] hover:text-white"
                                    @click="removeKeyProperty(index)"
                                >
                                    ×
                                </button>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="rawMaterial.key_properties.length === 0"
                        class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500"
                    >
                        No key properties added yet.
                    </div>
                </div>
            </div>

            {{-- Technical Specifications --}}
            <div class="border-b border-slate-200 p-6">
                <h3 class="text-base font-black text-slate-950">
                    Technical Specifications
                </h3>

                <p class="mt-1 text-sm leading-relaxed text-slate-500">
                    Build a flexible specification table using product variants as columns and specification items as rows.
                </p>

                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="text-sm font-black text-slate-800">
                                Specification columns
                            </div>

                            <p class="mt-1 text-xs text-slate-500">
                                Example: APG0810, APG1214
                            </p>
                        </div>

                        <button
                            type="button"
                            class="btn btn-outline"
                            @click="addSpecificationColumn()"
                        >
                            Add Column
                        </button>
                    </div>

                    <div class="mt-4 grid gap-3">
                        <template
                            x-for="(column, index) in rawMaterial.specifications.columns"
                            :key="column.id"
                        >
                            <div class="flex gap-3">
                                <input
                                    class="field"
                                    :name="`raw_material[specifications][columns][${index}]`"
                                    x-model="column.text"
                                    placeholder="Column / variant name"
                                >

                                <button
                                    type="button"
                                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#711726]/10 font-black text-[#711726] transition hover:bg-[#711726] hover:text-white"
                                    @click="removeSpecificationColumn(index)"
                                >
                                    ×
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="text-sm font-black text-slate-800">
                                Specification rows
                            </div>

                            <p class="mt-1 text-xs text-slate-500">
                                Example: Appearance, Active Matter, pH Value
                            </p>
                        </div>

                        <button
                            type="button"
                            class="btn btn-outline"
                            @click="addSpecificationRow()"
                        >
                            Add Row
                        </button>
                    </div>

                    <div class="mt-4 grid gap-4">
                        <template
                            x-for="(row, rowIndex) in rawMaterial.specifications.rows"
                            :key="row.id"
                        >
                            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                <div class="flex gap-3">
                                    <input
                                        class="field"
                                        :name="`raw_material[specifications][rows][${rowIndex}][label]`"
                                        x-model="row.label"
                                        placeholder="Specification name"
                                    >

                                    <button
                                        type="button"
                                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#711726]/10 font-black text-[#711726] transition hover:bg-[#711726] hover:text-white"
                                        @click="removeSpecificationRow(rowIndex)"
                                    >
                                        ×
                                    </button>
                                </div>

                                <div
                                    class="mt-3 grid gap-3"
                                    x-show="rawMaterial.specifications.columns.length > 0"
                                >
                                    <template
                                        x-for="(column, columnIndex) in rawMaterial.specifications.columns"
                                        :key="column.id"
                                    >
                                        <div>
                                            <label
                                                class="mb-1 block text-xs font-black text-slate-500"
                                                x-text="column.text || `Column ${columnIndex + 1}`"
                                            ></label>

                                            <input
                                                class="field"
                                                :name="`raw_material[specifications][rows][${rowIndex}][values][${columnIndex}]`"
                                                x-model="row.values[columnIndex]"
                                                placeholder="Value"
                                            >
                                        </div>
                                    </template>
                                </div>

                                <div
                                    x-show="rawMaterial.specifications.columns.length === 0"
                                    class="mt-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-500"
                                >
                                    Add at least one specification column first.
                                </div>
                            </div>
                        </template>

                        <div
                            x-show="rawMaterial.specifications.rows.length === 0"
                            class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500"
                        >
                            No specification rows added yet.
                        </div>
                    </div>
                </div>
            </div>

            {{-- Applications --}}
            <div class="border-b border-slate-200 p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-950">
                            Applications
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Add the main uses and formulation applications.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="btn btn-outline"
                        @click="addApplication()"
                    >
                        Add Application
                    </button>
                </div>

                <div class="mt-5 grid gap-3">
                    <template
                        x-for="(row, index) in rawMaterial.applications"
                        :key="row.id"
                    >
                        <div class="grid gap-3 md:grid-cols-12">
                            <div class="md:col-span-11">
                                <input
                                    class="field"
                                    :name="`raw_material[applications][${index}]`"
                                    x-model="row.text"
                                    placeholder="Application"
                                >
                            </div>

                            <div class="md:col-span-1">
                                <button
                                    type="button"
                                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[#711726]/10 font-black text-[#711726] transition hover:bg-[#711726] hover:text-white"
                                    @click="removeApplication(index)"
                                >
                                    ×
                                </button>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="rawMaterial.applications.length === 0"
                        class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500"
                    >
                        No applications added yet.
                    </div>
                </div>
            </div>

            {{-- Storage & Handling --}}
            <div class="p-6">
                <label class="text-sm font-black text-slate-800">
                    Storage & Handling
                </label>

                <textarea
                    class="field mt-2"
                    name="raw_material[storage_handling]"
                    x-model="rawMaterial.storage_handling"
                    rows="5"
                    data-lenis-prevent
                    placeholder="Storage conditions, handling guidance, packaging precautions, or other relevant notes."
                ></textarea>
            </div>
        </div>

        {{-- Existing Feature Lines --}}
        <template x-if="!isRawMaterial">
        <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-5">
                <div>
                    <div class="section-kicker">Technical Features</div>

                    <h2 class="mt-2 text-xl font-black text-slate-950">
                        Feature lines
                    </h2>
                </div>

                <button
                    type="button"
                    class="btn btn-outline"
                    @click="addFeature()"
                >
                    Add feature
                </button>
            </div>

            <div class="p-6">
                <div class="grid gap-3">
                    <template
                        x-for="(row, i) in features"
                        :key="row.id"
                    >
                        <div class="grid items-center gap-3 md:grid-cols-12">
                            <div class="md:col-span-11">
                                <input
                                    class="field"
                                    :name="`features[${i}]`"
                                    x-model="row.text"
                                >
                            </div>

                            <div class="md:col-span-1 md:text-right">
                                <button
                                    type="button"
                                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[#711726]/10 text-lg font-black text-[#711726] transition hover:bg-[#711726] hover:text-white"
                                    @click="removeFeature(i)"
                                >
                                    ×
                                </button>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="features.length === 0"
                        class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-600"
                    >
                        No features added yet.
                    </div>
                </div>
            </div>
        </div>
        </template>
    </div>

    {{-- Right Column --}}
    <div class="space-y-6 lg:col-span-4">
        <div class="sticky top-24 space-y-6">

            {{-- Cover Image --}}
            <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5">
                <div class="section-kicker">
                    Cover Image
                </div>

                <div class="mt-5 overflow-hidden rounded-3xl border border-slate-200 bg-slate-50">
                    <template x-if="coverPreview">
                        <img
                            :src="coverPreview"
                            class="h-56 w-full object-cover"
                            alt="Cover preview"
                        >
                    </template>

                    <div x-show="!coverPreview">
                        @if ($product->cover_image)
                            <img
                                src="{{ asset('storage/'.$product->cover_image) }}"
                                class="h-56 w-full object-cover"
                                alt="{{ $product->name }}"
                            >
                        @else
                            <div class="flex h-56 items-center justify-center text-sm text-slate-400">
                                No cover uploaded
                            </div>
                        @endif
                    </div>
                </div>

                <input
                    class="field mt-5"
                    type="file"
                    name="cover_image"
                    accept="image/*"
                    @change="coverPreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                >

                <x-input-error
                    :messages="$errors->get('cover_image')"
                    class="mt-2 text-sm text-[#711726]"
                />
            </div>

            {{-- Brochure --}}
            <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5">
                <div class="section-kicker">
                    Brochure PDF
                </div>

                <input
                    class="field mt-5"
                    type="file"
                    name="brochure_pdf"
                    accept="application/pdf"
                >

                <x-input-error
                    :messages="$errors->get('brochure_pdf')"
                    class="mt-2 text-sm text-[#711726]"
                />

                @if ($product->brochure_pdf)
                    <a
                        href="{{ asset('storage/'.$product->brochure_pdf) }}"
                        target="_blank"
                        rel="noopener"
                        class="mt-4 inline-flex text-sm font-black text-[#015ea4]"
                    >
                        View current brochure →
                    </a>
                @else
                    <p class="mt-4 text-sm text-slate-500">
                        No brochure uploaded.
                    </p>
                @endif
            </div>

            {{-- Gallery --}}
            <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5">
                <div class="section-kicker">
                    Gallery
                </div>

                <input
                    class="field mt-5"
                    type="file"
                    name="gallery_images[]"
                    accept="image/*"
                    multiple
                    @change="setGalleryPreviews($event)"
                >

                <x-input-error
                    :messages="$errors->get('gallery_images')"
                    class="mt-2 text-sm text-[#711726]"
                />

                <x-input-error
                    :messages="$errors->get('gallery_images.*')"
                    class="mt-2 text-sm text-[#711726]"
                />

                <template x-if="galleryPreviews.length">
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <template
                            x-for="(img, idx) in galleryPreviews"
                            :key="idx"
                        >
                            <img
                                :src="img"
                                class="h-24 w-full rounded-2xl border border-slate-200 object-cover"
                                alt="Gallery preview"
                            >
                        </template>
                    </div>
                </template>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    @forelse ($product->images as $img)
                        <label class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                            <img
                                class="h-24 w-full object-cover"
                                src="{{ asset('storage/'.$img->path) }}"
                                alt="Gallery"
                            >

                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 to-transparent"></div>

                            <div class="absolute left-2 top-2">
                                <input
                                    type="checkbox"
                                    name="delete_gallery[]"
                                    value="{{ $img->id }}"
                                    class="h-5 w-5 rounded border-white text-[#711726] focus:ring-[#711726]"
                                >
                            </div>

                            <div class="absolute bottom-2 left-2 text-xs font-black text-white">
                                Mark delete
                            </div>
                        </label>
                    @empty
                        <div class="col-span-2 rounded-2xl bg-slate-50 p-4 text-sm text-slate-500">
                            No gallery images uploaded.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Actions --}}
            <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5">
                <div class="section-kicker">
                    Actions
                </div>

                <div class="mt-5 grid gap-3">
                    <button
                        class="btn btn-primary w-full"
                        type="submit"
                    >
                        Save Changes
                    </button>

                    <a
                        href="{{ route('admin.products.index') }}"
                        class="btn btn-outline w-full"
                    >
                        Back
                    </a>

                    <button
                        type="submit"
                        form="deleteProductForm"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-[#711726]/10 px-5 py-3 text-sm font-black text-[#711726] transition hover:bg-[#711726] hover:text-white"
                        onclick="return confirm('Delete this product?');"
                    >
                        Delete Product
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<form
    id="deleteProductForm"
    method="POST"
    action="{{ route('admin.products.destroy', $product) }}"
    class="hidden"
>
    @csrf
    @method('DELETE')
</form>

<script>
    function productEditForm(
        rawMaterialCategoryIds,
        initialCategoryId,
        initialFeatures,
        initialRawMaterial
    ) {
        const makeId = () => Date.now() + Math.random();

        const raw = initialRawMaterial || {};
        const specifications = raw.specifications || {};

        return {
            coverPreview: null,
            galleryPreviews: [],

            categoryId: initialCategoryId
                ? String(initialCategoryId)
                : '',

            rawMaterialCategoryIds: (rawMaterialCategoryIds || [])
                .map((id) => Number(id)),

            features: (initialFeatures || []).map((text) => ({
                id: makeId(),
                text: text || '',
            })),

            rawMaterial: {
                item_name: raw.item_name || '',
                chemical_name: raw.chemical_name || '',
                molecular_weight: raw.molecular_weight || '',
                molecular_formula: raw.molecular_formula || '',
                einecs: raw.einecs || '',
                storage_handling: raw.storage_handling || '',

                parameters: (raw.parameters || []).map((row) => ({
                    id: makeId(),
                    name: row?.name || '',
                    value: row?.value || '',
                })),

                key_properties: (raw.key_properties || []).map((text) => ({
                    id: makeId(),
                    text: text || '',
                })),

                applications: (raw.applications || []).map((text) => ({
                    id: makeId(),
                    text: text || '',
                })),

                specifications: {
                    columns: (specifications.columns || []).map((text) => ({
                        id: makeId(),
                        text: text || '',
                    })),

                    rows: (specifications.rows || []).map((row) => ({
                        id: makeId(),
                        label: row?.label || '',
                        values: Array.isArray(row?.values)
                            ? [...row.values]
                            : [],
                    })),
                },
            },

            get isRawMaterial() {
                return this.rawMaterialCategoryIds.includes(
                    Number(this.categoryId)
                );
            },

            addFeature() {
                this.features.push({
                    id: makeId(),
                    text: '',
                });
            },

            removeFeature(index) {
                this.features.splice(index, 1);
            },

            addParameter() {
                this.rawMaterial.parameters.push({
                    id: makeId(),
                    name: '',
                    value: '',
                });
            },

            removeParameter(index) {
                this.rawMaterial.parameters.splice(index, 1);
            },

            addKeyProperty() {
                this.rawMaterial.key_properties.push({
                    id: makeId(),
                    text: '',
                });
            },

            removeKeyProperty(index) {
                this.rawMaterial.key_properties.splice(index, 1);
            },

            addApplication() {
                this.rawMaterial.applications.push({
                    id: makeId(),
                    text: '',
                });
            },

            removeApplication(index) {
                this.rawMaterial.applications.splice(index, 1);
            },

            addSpecificationColumn() {
                this.rawMaterial.specifications.columns.push({
                    id: makeId(),
                    text: '',
                });

                this.rawMaterial.specifications.rows.forEach((row) => {
                    row.values.push('');
                });
            },

            removeSpecificationColumn(index) {
                this.rawMaterial.specifications.columns.splice(index, 1);

                this.rawMaterial.specifications.rows.forEach((row) => {
                    row.values.splice(index, 1);
                });
            },

            addSpecificationRow() {
                this.rawMaterial.specifications.rows.push({
                    id: makeId(),
                    label: '',
                    values: this.rawMaterial.specifications.columns.map(
                        () => ''
                    ),
                });
            },

            removeSpecificationRow(index) {
                this.rawMaterial.specifications.rows.splice(index, 1);
            },

            setGalleryPreviews(event) {
                const files = Array.from(event.target.files || []);

                this.galleryPreviews = files.map(
                    (file) => URL.createObjectURL(file)
                );
            },
        };
    }
</script>
@endsection