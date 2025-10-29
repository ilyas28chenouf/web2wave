// Admin page JS - Vanilla JS module

const alertBox = document.getElementById('alert');
const quizzesListEl = document.getElementById('quizzesList');
const quizzesMetaEl = document.getElementById('quizzesMeta');
const builderEmptyEl = document.getElementById('builderEmpty');
const quizBuilderEl = document.getElementById('quizBuilder');
const activeQuizTitleEl = document.getElementById('activeQuizTitle');
const refreshQuizBtn = document.getElementById('refreshQuizBtn');

const newQuizTitleEl = document.getElementById('newQuizTitle');
const newQuizSlugEl = document.getElementById('newQuizSlug');
const newQuizDescEl = document.getElementById('newQuizDesc');
const newQuizActiveEl = document.getElementById('newQuizActive');
const createQuizBtn = document.getElementById('createQuizBtn');

const newSectionTitleEl = document.getElementById('newSectionTitle');
const newSectionDescEl = document.getElementById('newSectionDesc');
const addSectionBtn = document.getElementById('addSectionBtn');
const sectionsContainerEl = document.getElementById('sectionsContainer');

let activeQuiz = null; // { id, title, ... with nested sections }

function showError(message) {
    if (!alertBox) return;
    alertBox.textContent = message || 'Something went wrong.';
    alertBox.classList.remove('hidden');
    setTimeout(() => alertBox.classList.add('hidden'), 4000);
}

async function apiFetch(url, options = {}) {
    const opts = Object.assign({
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        },
        credentials: 'same-origin',
    }, options);
    const res = await fetch(url, opts);
    if (!res.ok) {
        let detail = '';
        try {
            const data = await res.json();
            detail = data.message || JSON.stringify(data);
        } catch {}
        throw new Error(`HTTP ${res.status} ${res.statusText}${detail ? `: ${detail}` : ''}`);
    }
    const contentType = res.headers.get('content-type') || '';
    if (contentType.includes('application/json')) return res.json();
    return res.text();
}

// Quizzes API
async function listQuizzes(page = 1, perPage = 50) {
    return apiFetch(`/api/quizzes?page=${page}&per_page=${perPage}`);
}
async function createQuiz(payload) {
    return apiFetch('/api/quizzes', { method: 'POST', body: JSON.stringify(payload) });
}
async function updateQuiz(id, payload) {
    return apiFetch(`/api/quizzes/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
}
async function deleteQuiz(id) {
    return apiFetch(`/api/quizzes/${id}`, { method: 'DELETE' });
}
async function getQuiz(id) {
    return apiFetch(`/api/quizzes/${id}`);
}

// Sections API
async function createSection(quizId, payload) {
    return apiFetch(`/api/quizzes/${quizId}/sections`, { method: 'POST', body: JSON.stringify(payload) });
}
async function updateSection(sectionId, payload) {
    return apiFetch(`/api/sections/${sectionId}`, { method: 'PUT', body: JSON.stringify(payload) });
}
async function deleteSection(sectionId) {
    return apiFetch(`/api/sections/${sectionId}`, { method: 'DELETE' });
}
async function reorderSections(quizId, order) {
    return apiFetch(`/api/quizzes/${quizId}/sections/reorder`, { method: 'POST', body: JSON.stringify({ order }) });
}

// Questions API
async function createQuestion(sectionId, payload) {
    return apiFetch(`/api/sections/${sectionId}/questions`, { method: 'POST', body: JSON.stringify(payload) });
}
async function updateQuestion(questionId, payload) {
    return apiFetch(`/api/questions/${questionId}`, { method: 'PUT', body: JSON.stringify(payload) });
}
async function deleteQuestion(questionId) {
    return apiFetch(`/api/questions/${questionId}`, { method: 'DELETE' });
}

// Choices API
async function createChoice(questionId, payload) {
    return apiFetch(`/api/questions/${questionId}/choices`, { method: 'POST', body: JSON.stringify(payload) });
}
async function updateChoice(choiceId, payload) {
    return apiFetch(`/api/choices/${choiceId}`, { method: 'PUT', body: JSON.stringify(payload) });
}
async function deleteChoice(choiceId) {
    return apiFetch(`/api/choices/${choiceId}`, { method: 'DELETE' });
}
async function reorderChoices(questionId, order) {
    return apiFetch(`/api/questions/${questionId}/choices/reorder`, { method: 'POST', body: JSON.stringify({ order }) });
}

// UI rendering
function renderQuizzesList(items) {
    quizzesListEl.innerHTML = '';
    items.forEach((q) => {
        const row = document.createElement('div');
        row.className = 'py-2 flex items-center justify-between gap-2';
        row.innerHTML = `
            <div class="min-w-0">
                <div class="font-medium truncate">${q.title}</div>
                <div class="text-xs text-gray-500 truncate">/${q.slug}</div>
            </div>
            <div class="flex items-center gap-2">
                <button class="px-2 h-8 rounded border text-xs" data-action="edit" data-id="${q.id}">Edit</button>
                <button class="px-2 h-8 rounded border text-xs text-red-700" data-action="delete" data-id="${q.id}">Delete</button>
            </div>
        `;
        quizzesListEl.appendChild(row);
    });

    quizzesListEl.querySelectorAll('button[data-action="edit"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            try {
                const { data } = await getQuiz(id);
                setActiveQuiz(data);
            } catch (e) { showError(e.message); }
        });
    });
    quizzesListEl.querySelectorAll('button[data-action="delete"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            if (!confirm('Delete this quiz?')) return;
            try {
                await deleteQuiz(id);
                await refreshQuizzes();
                if (activeQuiz && String(activeQuiz.id) === String(id)) {
                    clearActiveQuiz();
                }
            } catch (e) { showError(e.message); }
        });
    });
}

function setActiveQuiz(quiz) {
    activeQuiz = quiz;
    builderEmptyEl.classList.add('hidden');
    quizBuilderEl.classList.remove('hidden');
    activeQuizTitleEl.textContent = quiz.title;
    renderSections(quiz.sections || []);
}

function clearActiveQuiz() {
    activeQuiz = null;
    builderEmptyEl.classList.remove('hidden');
    quizBuilderEl.classList.add('hidden');
    sectionsContainerEl.innerHTML = '';
}

function renderSections(sections) {
    sectionsContainerEl.innerHTML = '';
    sections.forEach((section, idx) => {
        const card = document.createElement('div');
        card.className = 'border rounded p-3 flex flex-col gap-3';
        card.innerHTML = `
            <div class="flex items-center justify-between">
                <div class="min-w-0">
                    <input data-sec-id="${section.id}" data-field="title" class="w-full font-medium border-gray-200 rounded" value="${section.title || ''}">
                    <input data-sec-id="${section.id}" data-field="description" class="mt-1 w-full text-sm text-gray-600 border-gray-200 rounded" value="${section.description || ''}" placeholder="Description">
                </div>
                <div class="flex items-center gap-2">
                    <button class="px-2 h-8 rounded border text-xs" data-sec-act="move-up" data-id="${section.id}">Up</button>
                    <button class="px-2 h-8 rounded border text-xs" data-sec-act="move-down" data-id="${section.id}">Down</button>
                    <button class="px-2 h-8 rounded border text-xs" data-sec-act="save" data-id="${section.id}">Save</button>
                    <button class="px-2 h-8 rounded border text-xs text-red-700" data-sec-act="delete" data-id="${section.id}">Delete</button>
                </div>
            </div>
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <div class="text-sm font-medium">Questions</div>
                    <button class="px-2 h-8 rounded border text-xs" data-q-act="add" data-sec="${section.id}">Add Question</button>
                </div>
                <div data-questions="${section.id}" class="flex flex-col gap-2"></div>
            </div>
        `;
        sectionsContainerEl.appendChild(card);

        // Render questions
        renderQuestions(section.id, section.questions || []);
    });

    // Wire section buttons
    sectionsContainerEl.querySelectorAll('button[data-sec-act="save"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            const title = sectionsContainerEl.querySelector(`input[data-sec-id="${id}"][data-field="title"]`).value;
            const description = sectionsContainerEl.querySelector(`input[data-sec-id="${id}"][data-field="description"]`).value;
            try {
                await updateSection(id, { title, description });
                await refreshActiveQuiz();
            } catch (e) { showError(e.message); }
        });
    });
    sectionsContainerEl.querySelectorAll('button[data-sec-act="delete"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            if (!confirm('Delete this section?')) return;
            try {
                await deleteSection(id);
                await refreshActiveQuiz();
            } catch (e) { showError(e.message); }
        });
    });
    sectionsContainerEl.querySelectorAll('button[data-sec-act="move-up"],button[data-sec-act="move-down"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!activeQuiz) return;
            const id = Number(btn.getAttribute('data-id'));
            const ids = (activeQuiz.sections || []).map(s => s.id);
            const idx = ids.indexOf(id);
            if (idx === -1) return;
            const isUp = btn.getAttribute('data-sec-act') === 'move-up';
            const swapWith = isUp ? idx - 1 : idx + 1;
            if (swapWith < 0 || swapWith >= ids.length) return;
            [ids[idx], ids[swapWith]] = [ids[swapWith], ids[idx]];
            try {
                await reorderSections(activeQuiz.id, ids);
                await refreshActiveQuiz();
            } catch (e) { showError(e.message); }
        });
    });

    // Add question buttons
    sectionsContainerEl.querySelectorAll('button[data-q-act="add"]').forEach((btn) => {
        btn.addEventListener('click', () => openQuestionForm(btn.getAttribute('data-sec')));
    });
}

function openQuestionForm(sectionId) {
    const container = sectionsContainerEl.querySelector(`div[data-questions="${sectionId}"]`);
    const form = document.createElement('div');
    form.className = 'border rounded p-2 bg-gray-50';
    form.innerHTML = `
        <div class="grid grid-cols-2 gap-2">
            <label class="text-sm">Title
                <input data-fld="title" class="mt-1 w-full rounded border-gray-300">
            </label>
            <label class="text-sm">Type
                <select data-fld="type" class="mt-1 w-full rounded border-gray-300">
                    <option value="info">info</option>
                    <option value="input">input</option>
                    <option value="single_choice">single_choice</option>
                    <option value="multi_choice">multi_choice</option>
                </select>
            </label>
            <label class="col-span-2 text-sm">Description
                <input data-fld="description" class="mt-1 w-full rounded border-gray-300">
            </label>
            <label class="text-sm">Button Label
                <input data-fld="button_label" class="mt-1 w-full rounded border-gray-300" placeholder="Continue">
            </label>
            <div class="flex items-center gap-4 text-sm">
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="is_required"> required</label>
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="skippable" checked> skippable</label>
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="back_enabled" checked> back</label>
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="auto_advance"> auto</label>
            </div>
        </div>
        <div class="mt-2 flex items-center gap-2">
            <button data-act="save" class="px-2 h-8 rounded bg-blue-600 text-white text-xs">Save</button>
            <button data-act="cancel" class="px-2 h-8 rounded border text-xs">Cancel</button>
        </div>
    `;
    container.prepend(form);
    form.querySelector('[data-act="cancel"]').addEventListener('click', () => form.remove());
    form.querySelector('[data-act="save"]').addEventListener('click', async () => {
        const val = (name) => form.querySelector(`[data-fld="${name}"]`);
        const payload = {
            title: val('title').value,
            type: val('type').value,
            description: val('description').value,
            button_label: val('button_label').value || null,
            is_required: val('is_required').checked,
            skippable: val('skippable').checked,
            back_enabled: val('back_enabled').checked,
            auto_advance: val('auto_advance').checked,
        };
        try {
            await createQuestion(sectionId, payload);
            await refreshActiveQuiz();
        } catch (e) { showError(e.message); }
    });
}

function renderQuestions(sectionId, questions) {
    const list = sectionsContainerEl.querySelector(`div[data-questions="${sectionId}"]`);
    if (!list) return;
    list.innerHTML = '';

    questions.forEach((q) => {
        const item = document.createElement('div');
        item.className = 'rounded border p-2';
        item.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-medium">${q.title} <span class="text-xs text-gray-500">(${q.type})</span></div>
                    <div class="text-xs text-gray-600">${q.description || ''}</div>
                </div>
                <div class="flex items-center gap-2">
                    <button class="px-2 h-7 rounded border text-xs" data-q-act="edit" data-id="${q.id}">Edit</button>
                    <button class="px-2 h-7 rounded border text-xs text-red-700" data-q-act="delete" data-id="${q.id}">Delete</button>
                </div>
            </div>
            <div data-choice-box class="mt-2 ${q.type === 'single_choice' || q.type === 'multi_choice' ? '' : 'hidden'}">
                <div class="mb-2 flex items-center justify-between">
                    <div class="text-sm font-medium">Choices</div>
                    <button class="px-2 h-7 rounded border text-xs" data-c-act="add" data-q="${q.id}">Add Choice</button>
                </div>
                <div data-choices="${q.id}" class="flex flex-col gap-1"></div>
            </div>
        `;
        list.appendChild(item);

        // Render choices when present
        if (q.question_choices || q.questionChoices) {
            const choices = q.question_choices || q.questionChoices;
            renderChoices(q.id, choices);
        }
    });

    // Wire question buttons
    list.querySelectorAll('button[data-q-act="delete"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            if (!confirm('Delete this question?')) return;
            try {
                await deleteQuestion(id);
                await refreshActiveQuiz();
            } catch (e) { showError(e.message); }
        });
    });
    list.querySelectorAll('button[data-q-act="edit"]').forEach((btn) => {
        btn.addEventListener('click', () => openQuestionEdit(btn.getAttribute('data-id')));
    });
    list.querySelectorAll('button[data-c-act="add"]').forEach((btn) => {
        btn.addEventListener('click', () => openChoiceForm(btn.getAttribute('data-q')));
    });
}

function openQuestionEdit(questionId) {
    if (!activeQuiz) return;
    const section = activeQuiz.sections.find(s => (s.questions || []).some(q => String(q.id) === String(questionId)));
    if (!section) return;
    const question = section.questions.find(q => String(q.id) === String(questionId));
    const container = sectionsContainerEl.querySelector(`div[data-questions="${section.id}"]`);
    const editor = document.createElement('div');
    editor.className = 'border rounded p-2 bg-yellow-50';
    editor.innerHTML = `
        <div class="grid grid-cols-2 gap-2">
            <label class="text-sm">Title
                <input data-fld="title" class="mt-1 w-full rounded border-gray-300" value="${question.title || ''}">
            </label>
            <label class="text-sm">Type
                <select data-fld="type" class="mt-1 w-full rounded border-gray-300" value="${question.type}">
                    <option value="info" ${question.type==='info'?'selected':''}>info</option>
                    <option value="input" ${question.type==='input'?'selected':''}>input</option>
                    <option value="single_choice" ${question.type==='single_choice'?'selected':''}>single_choice</option>
                    <option value="multi_choice" ${question.type==='multi_choice'?'selected':''}>multi_choice</option>
                </select>
            </label>
            <label class="col-span-2 text-sm">Description
                <input data-fld="description" class="mt-1 w-full rounded border-gray-300" value="${question.description || ''}">
            </label>
            <label class="text-sm">Button Label
                <input data-fld="button_label" class="mt-1 w-full rounded border-gray-300" value="${question.button_label || ''}">
            </label>
            <div class="flex items-center gap-4 text-sm">
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="is_required" ${question.is_required? 'checked':''}> required</label>
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="skippable" ${question.skippable? 'checked':''}> skippable</label>
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="back_enabled" ${question.back_enabled? 'checked':''}> back</label>
                <label class="flex items-center gap-1"><input type="checkbox" data-fld="auto_advance" ${question.auto_advance? 'checked':''}> auto</label>
            </div>
        </div>
        <div class="mt-2 flex items-center gap-2">
            <button data-act="save" class="px-2 h-8 rounded bg-blue-600 text-white text-xs">Save</button>
            <button data-act="cancel" class="px-2 h-8 rounded border text-xs">Cancel</button>
        </div>
    `;
    container.prepend(editor);
    editor.querySelector('[data-act="cancel"]').addEventListener('click', () => editor.remove());
    editor.querySelector('[data-act="save"]').addEventListener('click', async () => {
        const val = (name) => editor.querySelector(`[data-fld="${name}"]`);
        const payload = {
            title: val('title').value,
            type: val('type').value,
            description: val('description').value,
            button_label: val('button_label').value || null,
            is_required: val('is_required').checked,
            skippable: val('skippable').checked,
            back_enabled: val('back_enabled').checked,
            auto_advance: val('auto_advance').checked,
        };
        try {
            await updateQuestion(questionId, payload);
            await refreshActiveQuiz();
        } catch (e) { showError(e.message); }
    });
}

function renderChoices(questionId, choices) {
    const list = sectionsContainerEl.querySelector(`div[data-choices="${questionId}"]`);
    if (!list) return;
    list.innerHTML = '';
    choices.forEach((c) => {
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between gap-2 p-1 border rounded';
        row.innerHTML = `
            <div class="min-w-0">
                <div class="font-medium text-sm truncate">${c.label}</div>
                <div class="text-xs text-gray-500 truncate">value: ${c.value}</div>
            </div>
            <div class="flex items-center gap-2">
                <button class="px-2 h-7 rounded border text-xs" data-ch-act="edit" data-id="${c.id}">Edit</button>
                <button class="px-2 h-7 rounded border text-xs" data-ch-act="up" data-id="${c.id}" data-q="${questionId}">Up</button>
                <button class="px-2 h-7 rounded border text-xs" data-ch-act="down" data-id="${c.id}" data-q="${questionId}">Down</button>
                <button class="px-2 h-7 rounded border text-xs text-red-700" data-ch-act="delete" data-id="${c.id}">Delete</button>
            </div>
        `;
        list.appendChild(row);
    });

    // Wire
    list.querySelectorAll('button[data-ch-act="delete"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            if (!confirm('Delete this choice?')) return;
            try {
                await deleteChoice(id);
                await refreshActiveQuiz();
            } catch (e) { showError(e.message); }
        });
    });
    list.querySelectorAll('button[data-ch-act="edit"]').forEach((btn) => {
        btn.addEventListener('click', () => openChoiceEdit(btn.getAttribute('data-id')));
    });
    list.querySelectorAll('button[data-ch-act="up"],button[data-ch-act="down"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const qId = Number(btn.getAttribute('data-q'));
            const section = activeQuiz.sections.find(s => (s.questions || []).some(q => Number(q.id) === qId));
            const question = section?.questions.find(q => Number(q.id) === qId);
            const ids = (question?.question_choices || question?.questionChoices || []).map(x => x.id);
            const id = Number(btn.getAttribute('data-id'));
            const idx = ids.indexOf(id);
            if (idx === -1) return;
            const isUp = btn.getAttribute('data-ch-act') === 'up';
            const swapWith = isUp ? idx - 1 : idx + 1;
            if (swapWith < 0 || swapWith >= ids.length) return;
            [ids[idx], ids[swapWith]] = [ids[swapWith], ids[idx]];
            try {
                await reorderChoices(qId, ids);
                await refreshActiveQuiz();
            } catch (e) { showError(e.message); }
        });
    });
}

function openChoiceForm(questionId) {
    const list = sectionsContainerEl.querySelector(`div[data-choices="${questionId}"]`);
    const form = document.createElement('div');
    form.className = 'border rounded p-2 bg-gray-50';
    form.innerHTML = `
        <div class="grid grid-cols-3 gap-2">
            <label class="text-sm">Label
                <input data-fld="label" class="mt-1 w-full rounded border-gray-300">
            </label>
            <label class="text-sm">Value
                <input data-fld="value" class="mt-1 w-full rounded border-gray-300">
            </label>
            <label class="text-sm">Description
                <input data-fld="description" class="mt-1 w-full rounded border-gray-300">
            </label>
        </div>
        <div class="mt-2 flex items-center gap-2">
            <button data-act="save" class="px-2 h-8 rounded bg-blue-600 text-white text-xs">Save</button>
            <button data-act="cancel" class="px-2 h-8 rounded border text-xs">Cancel</button>
        </div>
    `;
    list.prepend(form);
    form.querySelector('[data-act="cancel"]').addEventListener('click', () => form.remove());
    form.querySelector('[data-act="save"]').addEventListener('click', async () => {
        const payload = {
            label: form.querySelector('[data-fld="label"]').value,
            value: form.querySelector('[data-fld="value"]').value,
            description: form.querySelector('[data-fld="description"]').value || null,
        };
        try {
            await createChoice(questionId, payload);
            await refreshActiveQuiz();
        } catch (e) { showError(e.message); }
    });
}

function openChoiceEdit(choiceId) {
    if (!activeQuiz) return;
    const q = activeQuiz.sections.flatMap(s => s.questions || []).find(qq => (qq.question_choices || qq.questionChoices || []).some(c => String(c.id) === String(choiceId)));
    if (!q) return;
    const list = sectionsContainerEl.querySelector(`div[data-choices="${q.id}"]`);
    const choice = (q.question_choices || q.questionChoices).find(c => String(c.id) === String(choiceId));
    const form = document.createElement('div');
    form.className = 'border rounded p-2 bg-yellow-50';
    form.innerHTML = `
        <div class="grid grid-cols-3 gap-2">
            <label class="text-sm">Label
                <input data-fld="label" class="mt-1 w-full rounded border-gray-300" value="${choice.label}">
            </label>
            <label class="text-sm">Value
                <input data-fld="value" class="mt-1 w-full rounded border-gray-300" value="${choice.value}">
            </label>
            <label class="text-sm">Description
                <input data-fld="description" class="mt-1 w-full rounded border-gray-300" value="${choice.description || ''}">
            </label>
        </div>
        <div class="mt-2 flex items-center gap-2">
            <button data-act="save" class="px-2 h-8 rounded bg-blue-600 text-white text-xs">Save</button>
            <button data-act="cancel" class="px-2 h-8 rounded border text-xs">Cancel</button>
        </div>
    `;
    list.prepend(form);
    form.querySelector('[data-act="cancel"]').addEventListener('click', () => form.remove());
    form.querySelector('[data-act="save"]').addEventListener('click', async () => {
        const payload = {
            label: form.querySelector('[data-fld="label"]').value,
            value: form.querySelector('[data-fld="value"]').value,
            description: form.querySelector('[data-fld="description"]').value || null,
        };
        try {
            await updateChoice(choiceId, payload);
            await refreshActiveQuiz();
        } catch (e) { showError(e.message); }
    });
}

// Events
createQuizBtn?.addEventListener('click', async () => {
    const title = newQuizTitleEl.value.trim();
    const slug = newQuizSlugEl.value.trim();
    if (!title || !slug) return showError('Title and slug are required');
    try {
        await createQuiz({ title, slug, description: newQuizDescEl.value || null, is_active: newQuizActiveEl.checked });
        newQuizTitleEl.value = '';
        newQuizSlugEl.value = '';
        newQuizDescEl.value = '';
        newQuizActiveEl.checked = true;
        await refreshQuizzes();
    } catch (e) { showError(e.message); }
});

addSectionBtn?.addEventListener('click', async () => {
    if (!activeQuiz) return showError('Select a quiz first');
    const title = newSectionTitleEl.value.trim();
    const description = newSectionDescEl.value.trim();
    if (!title) return showError('Section title is required');
    try {
        await createSection(activeQuiz.id, { title, description: description || null });
        newSectionTitleEl.value = '';
        newSectionDescEl.value = '';
        await refreshActiveQuiz();
    } catch (e) { showError(e.message); }
});

refreshQuizBtn?.addEventListener('click', async () => {
    await refreshActiveQuiz();
});

async function refreshActiveQuiz() {
    if (!activeQuiz) return;
    try {
        const { data } = await getQuiz(activeQuiz.id);
        setActiveQuiz(data);
    } catch (e) { showError(e.message); }
}

async function refreshQuizzes() {
    try {
        const { data, meta } = await listQuizzes(1, 100);
        renderQuizzesList(data);
        quizzesMetaEl.textContent = `Total: ${meta.total}`;
    } catch (e) { showError(e.message); }
}

// Init
refreshQuizzes();



