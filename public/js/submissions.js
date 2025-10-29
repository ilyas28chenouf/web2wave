// Submissions admin UI (Vanilla JS)

const alertBox = document.getElementById('alert');
const slugEl = document.getElementById('slug');
const finishedEl = document.getElementById('finished');
const qEl = document.getElementById('q');
const loadBtn = document.getElementById('loadBtn');
const subsTable = document.getElementById('subsTable');
const subsMeta = document.getElementById('subsMeta');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');

const subDetail = document.getElementById('subDetail');
const closeDetail = document.getElementById('closeDetail');
const detailBody = document.getElementById('detailBody');

const state = { page: 1, perPage: 20, total: 0, slug: '', finished: null, q: '' };

function showError(message) {
    if (!alertBox) return;
    alertBox.textContent = message || 'Something went wrong.';
    alertBox.classList.remove('hidden');
    setTimeout(() => alertBox.classList.add('hidden'), 4000);
}

async function api(url, options = {}) {
    const opts = Object.assign({
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        },
        credentials: 'same-origin',
    }, options);
    const res = await fetch(url, opts);
    if (!res.ok) {
        let message = '';
        try {
            const txt = await res.text();
            if (txt) {
                try { message = JSON.parse(txt).message || txt; }
                catch { message = txt; }
            }
        } catch {}
        throw new Error(`HTTP ${res.status} ${res.statusText}${message ? `: ${message}` : ''}`);
    }
    if (res.status === 204) return null;
    const text = await res.text();
    if (!text) return null;
    const ct = (res.headers.get('content-type') || '').toLowerCase();
    if (ct.includes('application/json')) {
        try { return JSON.parse(text); } catch { return null; }
    }
    return text;
}

async function loadSubmissions() {
    const slug = slugEl.value.trim();
    if (!slug) return showError('Enter a quiz slug');
    state.slug = slug;
    state.finished = finishedEl.checked ? '1' : null;
    state.q = qEl.value.trim();

    const params = new URLSearchParams();
    params.set('page', String(state.page));
    params.set('per_page', String(state.perPage));
    if (state.finished !== null) params.set('finished', state.finished);
    if (state.q) params.set('q', state.q);

    try {
        const data = await api(`/api/admin/quizzes/${encodeURIComponent(slug)}/submissions?${params.toString()}`);
        renderRows(data?.data || [], data?.meta || { page: 1, per_page: state.perPage, total: 0 });
    } catch (e) {
        showError(e.message);
    }
}

function renderRows(rows, meta) {
    subsTable.innerHTML = '';
    rows.forEach((r) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="py-2 pr-3">${r.id}</td>
            <td class="py-2 pr-3">${r.slug}</td>
            <td class="py-2 pr-3">${r.created_at || ''}</td>
            <td class="py-2 pr-3">${r.finished_at || ''}</td>
            <td class="py-2 pr-3">${r.answers ?? 0}/${r.steps ?? ''}</td>
            <td class="py-2 pr-3"><button class="px-2 h-8 rounded border text-xs" data-view="${r.id}">View</button></td>
        `;
        subsTable.appendChild(tr);
    });

    subsTable.querySelectorAll('button[data-view]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-view');
            try {
                const res = await api(`/api/admin/submissions/${id}`);
                openDetail(res?.data || null);
            } catch (e) { showError(e.message); }
        });
    });

    const page = meta.page || 1;
    const perPage = meta.per_page || state.perPage;
    const total = meta.total || 0;
    state.page = page; state.perPage = perPage; state.total = total;
    const last = Math.max(1, Math.ceil(total / perPage));

    prevBtn.disabled = page <= 1;
    nextBtn.disabled = page >= last;
    subsMeta.textContent = `Page ${page}/${last} • Total ${total}`;
}

function openDetail(data) {
    if (!data) return;
    detailBody.innerHTML = '';
    const header = document.createElement('div');
    header.className = 'mb-3 text-sm text-gray-600';
    header.textContent = `Submission #${data.id} for ${data.quiz?.slug || ''}`;
    detailBody.appendChild(header);

    const list = document.createElement('div');
    list.className = 'flex flex-col gap-2';
    (data.answers || []).forEach((a) => {
        const line = document.createElement('div');
        const values = (a.values || []).join(', ');
        const skipped = a.is_skipped ? ' (skipped: yes)' : '';
        line.textContent = `#${a.index ?? '?'} ${a.title || ''}  	→  ${values}${skipped}`;
        list.appendChild(line);
    });
    detailBody.appendChild(list);

    subDetail.classList.remove('hidden');
}

function closeDetailModal() {
    subDetail.classList.add('hidden');
}

loadBtn?.addEventListener('click', async () => { state.page = 1; await loadSubmissions(); });
prevBtn?.addEventListener('click', async () => { if (state.page > 1) { state.page -= 1; await loadSubmissions(); } });
nextBtn?.addEventListener('click', async () => {
    const last = Math.max(1, Math.ceil(state.total / state.perPage));
    if (state.page < last) { state.page += 1; await loadSubmissions(); }
});
closeDetail?.addEventListener('click', closeDetailModal);
subDetail?.addEventListener('click', (e) => { if (e.target === subDetail) closeDetailModal(); });

// Optional: load with last used slug from localStorage
const key = 'admin:subs:slug';
slugEl.value = localStorage.getItem(key) || '';
slugEl.addEventListener('change', () => localStorage.setItem(key, slugEl.value.trim()));



