@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-4">
    <div id="alert" class="hidden rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700"></div>

    <div class="bg-white rounded shadow-sm p-4">
        <h2 class="font-semibold mb-3">Submissions</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <label class="text-sm">Quiz slug
                <input id="slug" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="onboarding">
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input id="finished" type="checkbox">
                Finished only
            </label>
            <label class="text-sm">Search (id or session)
                <input id="q" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="#123 or abc-uuid">
            </label>
            <div>
                <button id="loadBtn" class="w-full md:w-auto px-3 h-10 rounded bg-blue-600 text-white text-sm">Load</button>
            </div>
        </div>
    </div>

    <div class="bg-white rounded shadow-sm p-4">
        <div class="flex items-center justify-between mb-2">
            <div class="text-sm text-gray-600">Results</div>
            <div class="flex items-center gap-2">
                <button id="prevBtn" class="px-2 h-8 rounded border text-xs">Prev</button>
                <button id="nextBtn" class="px-2 h-8 rounded border text-xs">Next</button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-gray-600">
                    <tr>
                        <th class="py-2 pr-3">ID</th>
                        <th class="py-2 pr-3">Slug</th>
                        <th class="py-2 pr-3">Created</th>
                        <th class="py-2 pr-3">Finished</th>
                        <th class="py-2 pr-3">Answers</th>
                        <th class="py-2 pr-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="subsTable" class="divide-y"></tbody>
            </table>
        </div>
        <div id="subsMeta" class="mt-2 text-xs text-gray-500"></div>
    </div>
</div>

<!-- Detail drawer/modal -->
<div id="subDetail" class="hidden fixed inset-0 bg-black/40 z-40">
    <div class="absolute right-0 top-0 bottom-0 w-full max-w-xl bg-white shadow-xl p-4 overflow-y-auto">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-semibold">Submission Details</h3>
            <button id="closeDetail" class="px-2 h-8 rounded border text-xs">Close</button>
        </div>
        <div id="detailBody" class="text-sm"></div>
    </div>
}</div>
@endsection

@section('scripts')
<script type="module" src="/js/submissions.js"></script>
@endsection



