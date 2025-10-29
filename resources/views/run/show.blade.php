@extends('layouts.app')

@section('content')
<div id="runner" data-slug="{{ $slug }}" class="max-w-2xl mx-auto">
    <div id="alert" class="hidden rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700 mb-3"></div>

    <div class="flex items-center justify-between mb-4">
        <div class="text-sm text-gray-600">Quiz: <span id="runnerSlug" class="font-medium"></span></div>
        <div class="text-sm text-gray-600">Progress: <span id="runnerProgress">0%</span></div>
    </div>

    <div id="stepContainer" class="bg-white rounded shadow-sm p-4">
        <div id="sectionTitle" class="text-xs uppercase tracking-wide text-gray-500 mb-2"></div>
        <h2 id="questionTitle" class="font-semibold text-lg mb-2"></h2>
        <p id="questionDescription" class="text-sm text-gray-600 mb-3"></p>

        <div id="choicesContainer" class="flex flex-col gap-2 mb-3"></div>

        <div class="flex items-center gap-2 mt-2">
            <button id="backBtn" class="px-3 h-9 rounded border text-sm">Back</button>
            <button id="skipBtn" class="px-3 h-9 rounded border text-sm">Skip</button>
            <button id="submitBtn" class="px-3 h-9 rounded bg-blue-600 text-white text-sm">Continue</button>
            <button id="finishBtn" class="hidden px-3 h-9 rounded bg-emerald-600 text-white text-sm">Finish</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script type="module" src="/js/runner.js"></script>
@endsection



