@extends('module.core::layouts.app')
@section('title','Processing routes and types')
@section('content')
@include('module.processing::nav')
<h1 class="mb-2 text-2xl font-semibold">Processing routes & types</h1><p class="mb-6 text-sm text-slate-500">Choose any sequence of services. Publish a route to freeze its stages; use the same route code to create the next version.</p>
<div class="mb-6 rounded-xl border border-line bg-white p-5 text-sm"><h2 class="mb-2 font-semibold">Set up once, reuse for many jobs</h2><ol class="list-decimal space-y-2 pl-5"><li>Create input and output records under <strong>Textile master data / Textile items</strong>. Item categories only group items.</li><li>Add the vendor's service and a covering PKR rate under <strong>Processing / Vendors &amp; rates</strong>.</li><li>Enter the services in the order your fabric follows. You can use combined Dan/Dyeing or separate stages.</li><li>Save and review the route draft, then publish it. Create a processing job from the published route.</li></ol><p class="mt-3 text-xs text-slate-500">Example: yield 1 means planned output equals input. Normal loss fraction 0.05 allows up to 5% normal loss on each receipt; actual losses are measured when receiving fabric.</p></div>
@if(auth()->user()->hasPermissionTo('processing.routes.manage'))
<p class="mb-3 text-sm text-slate-600">Each new stage inherits the previous stage’s output. To send separate fabrics for the same vendor service, use <a class="text-brand underline" href="{{ route('processing.fabric.out') }}">Fabric Out</a> and select Add fabric.</p>
@php
    $formSteps = collect(old('steps', [[]]))->filter(fn ($step) => is_array($step))->values()->all() ?: [[]];
    $itemLabels = $items->mapWithKeys(fn ($item) => [$item->id => $item->name.' ('.$item->displaySku().')']);
@endphp
<form method="POST" action="{{ route('processing.routes.store') }}" class="mb-6 space-y-5 rounded-xl border border-line bg-white p-6"
    x-data="{
        steps: @js($formSteps).map((step, key) => ({planned_yield_ratio: '1', permitted_normal_loss_fraction: '0', ...step, key})),
        next: {{ count($formSteps) }},
        itemLabels: @js($itemLabels),
        addStage() {
            this.steps.push({key: this.next++, planned_yield_ratio: '1', permitted_normal_loss_fraction: '0'});
        }
    }">
    @csrf
    <h2 class="font-semibold">New route version</h2>
    <div class="grid gap-4 md:grid-cols-2">
        <label class="text-sm">Route code<input required name="route_code" value="{{ old('route_code') }}" class="mt-1 block w-full rounded-lg border border-line p-2"></label>
        <label class="text-sm">Name<input required name="name" value="{{ old('name') }}" class="mt-1 block w-full rounded-lg border border-line p-2"></label>
    </div>
    <div class="space-y-4">
        <template x-for="(step, index) in steps" :key="step.key">
            @include('module.processing::route-step')
        </template>
    </div>
    <div class="flex gap-3">
        <button type="button" @click="addStage()" :disabled="steps.length >= 30" class="rounded-lg border border-line px-4 py-2 text-sm disabled:opacity-50">Add next stage</button>
        <button class="rounded-lg bg-brand px-4 py-2 text-sm text-white">Save route draft</button>
    </div>
</form>
@endif
<div class="space-y-5">
@forelse($routes as $r)
    @php($unlinked = $r->state === 'draft' ? $r->unlinkedInputs() : [])
    <section id="processing-route-{{ $r->id }}" class="rounded-xl border border-line bg-white p-6">
        <div class="flex flex-wrap justify-between gap-4">
            <h2 class="font-semibold">{{ $r->route_code }} v{{ $r->version_number }} · {{ $r->name }} <span class="ml-2 text-xs text-slate-400">{{ $r->state }}</span></h2>
            @if($r->state === 'draft' && auth()->user()->hasPermissionTo('processing.routes.manage'))
                @if($unlinked)
                    <form method="POST" action="{{ route('processing.routes.link-inputs', $r) }}">
                        @csrf
                        <button class="rounded-lg bg-brand px-4 py-2 text-sm text-white">Link stage inputs</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('processing.routes.publish', $r) }}">
                        @csrf
                        <button class="rounded-lg bg-brand px-4 py-2 text-sm text-white">Publish route</button>
                    </form>
                @endif
            @endif
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-slate-400"><tr><th class="py-2">Sequence</th><th>Service</th><th>Input / output</th><th>Yield</th><th>Normal loss allowance</th></tr></thead>
                <tbody>
                @foreach($r->steps as $s)
                    <tr>
                        <td class="py-3">{{ $s->step_number }}</td>
                        <td>{{ $s->service->name }}</td>
                        <td>
                            {{ $s->inputItem->name }} ({{ $s->inputItem->displaySku() }}) → {{ $s->outputItem->name }} ({{ $s->outputItem->displaySku() }})
                            @if(isset($unlinked[$s->id]))
                                @php($expected = $unlinked[$s->id]->outputItem)
                                <p class="text-xs font-medium text-amber-800">Linking will set this input to {{ $expected->name }} ({{ $expected->displaySku() }}).</p>
                            @endif
                        </td>
                        <td>{{ $s->planned_yield_ratio }}</td>
                        <td>{{ bcmul($s->permitted_normal_loss_fraction, '100', 2) }}%</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@empty
    <p class="rounded-xl border border-line bg-white p-6 text-sm text-slate-500">No routes configured.</p>
@endforelse
</div>
<div class="mt-5">{{ $routes->links() }}</div>
@endsection
