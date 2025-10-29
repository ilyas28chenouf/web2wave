@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-6">
    <div id="alert" class="hidden rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700"></div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <section class="bg-white rounded shadow-sm p-4">
            <h2 class="font-semibold mb-3">Quizzes</h2>
            <div class="flex items-end gap-2 mb-3">
                <div class="grow grid grid-cols-2 gap-2">
                    <label class="text-sm">Title
                        <input id="newQuizTitle" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="New quiz title">
                    </label>
                    <label class="text-sm">Slug
                        <input id="newQuizSlug" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="onboarding">
                    </label>
                    <label class="col-span-2 text-sm">Description
                        <input id="newQuizDesc" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="Optional">
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input id="newQuizActive" type="checkbox" checked>
                        Active
                    </label>
                </div>
                <button id="createQuizBtn" class="h-10 px-3 rounded bg-blue-600 text-white text-sm">Create</button>
            </div>
            <div id="quizzesList" class="divide-y"></div>
            <div id="quizzesMeta" class="mt-3 text-xs text-gray-500"></div>
        </section>

        <section class="bg-white rounded shadow-sm p-4">
            <h2 class="font-semibold mb-3">Builder</h2>
            <div id="builderEmpty" class="text-sm text-gray-500">Select a quiz on the left to edit its sections, questions and choices.</div>
            <div id="quizBuilder" class="hidden">
                <div class="mb-3 flex items-center justify-between">
                    <div class="text-sm text-gray-600">Editing: <span id="activeQuizTitle" class="font-medium"></span></div>
                    <div class="flex items-center gap-2">
                        <button id="refreshQuizBtn" class="px-2 h-8 text-sm rounded border">Refresh</button>
                    </div>
                </div>

                <div class="mb-4 bg-gray-50 border rounded p-3">
                    <h3 class="font-medium mb-2 text-sm">Add Section</h3>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="text-sm">Title
                            <input id="newSectionTitle" type="text" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label class="text-sm">Description
                            <input id="newSectionDesc" type="text" class="mt-1 w-full rounded border-gray-300">
                        </label>
                    </div>
                    <button id="addSectionBtn" class="mt-2 px-3 h-9 rounded bg-emerald-600 text-white text-sm">Add Section</button>
                </div>

                <div id="sectionsContainer" class="flex flex-col gap-4"></div>
            </div>
        </section>
    </div>
</div>
@endsection

@section('scripts')
<script type="module" src="/js/admin.js"></script>
@endsection



