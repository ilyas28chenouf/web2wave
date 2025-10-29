// Runner page JS - Vanilla JS module

const root = document.getElementById('runner');
const slug = root?.getAttribute('data-slug');
const alertBox = document.getElementById('alert');

const runnerSlug = document.getElementById('runnerSlug');
const runnerProgress = document.getElementById('runnerProgress');
const sectionTitle = document.getElementById('sectionTitle');
const questionTitle = document.getElementById('questionTitle');
const questionDescription = document.getElementById('questionDescription');
const choicesContainer = document.getElementById('choicesContainer');

const backBtn = document.getElementById('backBtn');
const skipBtn = document.getElementById('skipBtn');
const submitBtn = document.getElementById('submitBtn');
const finishBtn = document.getElementById('finishBtn');

let sessionId = null;
let submissionId = null;
let totalSteps = 0;
let currentIndex = 1;
let currentQuestion = null; // cached from GET step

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
        // try to extract a useful message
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
    
      // 204 or empty body is valid (e.g., finish)
      if (res.status === 204) return null;
    
      const text = await res.text();
      if (!text) return null;
    
      const ct = (res.headers.get('content-type') || '').toLowerCase();
      if (ct.includes('application/json')) {
        try { return JSON.parse(text); } catch { return null; }
      }
      return text;
}

async function beginQuiz() {
    // Try restore from localStorage for continuity
    const key = `quiz:${slug}:session_id`;
    const existing = localStorage.getItem(key);
    const payload = existing ? { session_id: existing } : {};
    const { data } = await apiFetch(`/api/quizzes/${slug}/begin`, { method: 'POST', body: JSON.stringify(payload) });
    sessionId = data.session_id;
    submissionId = data.submission_id;
    totalSteps = data.total_steps;
    currentIndex = data.current_index || 1;
    localStorage.setItem(key, sessionId);
}

async function getStep(index) {
    const { data, meta, ui } = await apiFetch(`/api/quizzes/${slug}/step/${index}`);
    currentQuestion = { data, ui, meta };
    renderStep(data, meta, ui);
}

function renderStep(data, meta, ui) {
    runnerSlug.textContent = slug;
    runnerProgress.textContent = `${meta.progress}%`;
    sectionTitle.textContent = data.section_title || '';
    questionTitle.textContent = data.question.title || '';
    questionDescription.textContent = data.question.description || '';
    choicesContainer.innerHTML = '';

    const type = data.question.type;
    // Controls visibility
    backBtn.disabled = !ui.back_enabled;
    skipBtn.classList.toggle('hidden', !ui.skippable);
    finishBtn.classList.toggle('hidden', !(meta.index === meta.total));

    if (type === 'info') {
        // Nothing to render
    } else if (type === 'input') {
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'w-full rounded border-gray-300';
        input.id = 'inputValue';
        input.placeholder = 'Enter your answer';
        choicesContainer.appendChild(input);
    } else if (type === 'single_choice') {
        (data.choices || []).forEach((c) => {
            const label = document.createElement('label');
            label.className = 'flex items-center gap-2';
            label.innerHTML = `<input type="radio" name="single" value="${c.value}"> <span>${c.label}</span>`;
            choicesContainer.appendChild(label);
        });
    } else if (type === 'multi_choice') {
        (data.choices || []).forEach((c) => {
            const label = document.createElement('label');
            label.className = 'flex items-center gap-2';
            label.innerHTML = `<input type="checkbox" name="multi" value="${c.value}"> <span>${c.label}</span>`;
            choicesContainer.appendChild(label);
        });
    }
}

async function submitCurrent(action = null) {
    const payload = { submission_id: submissionId };
    const { data } = currentQuestion;
    const type = data.question.type;
    if (action === 'skip') {
        payload.action = 'skip';
    } else {
        if (type === 'input') {
            const input = document.getElementById('inputValue');
            payload.value = input?.value || '';
        } else if (type === 'single_choice') {
            const selected = root.querySelector('input[name="single"]:checked');
            payload.choice = selected ? selected.value : '';
        } else if (type === 'multi_choice') {
            const selected = Array.from(root.querySelectorAll('input[name="multi"]:checked')).map(el => el.value);
            payload.choices = selected;
        }
    }
    const res = await apiFetch(`/api/quizzes/${slug}/step/${currentIndex}`, { method: 'POST', body: JSON.stringify(payload) });
    const nextIndex = res?.data?.next_index ?? null;

    if (nextIndex) {
      currentIndex = nextIndex;
      await getStep(currentIndex);
    } else {
      // no next step (or empty body) → finish flow
      try {
        await apiFetch(`/api/quizzes/${slug}/finish`, {
          method: 'POST',
          body: JSON.stringify({ submission_id: submissionId })
        });
      } catch {}
      showCompleted();
    }
}

async function goBack() {
    const res = await apiFetch(`/api/quizzes/${slug}/back`, { method: 'POST', body: JSON.stringify({ current_index: currentIndex }) });
    currentIndex = res.data?.index || Math.max(1, currentIndex - 1);
    await getStep(currentIndex);
}

async function finish() {
    await apiFetch(`/api/quizzes/${slug}/finish`, {
      method: 'POST',
      body: JSON.stringify({ submission_id: submissionId })
    });
    showCompleted();
  }

submitBtn?.addEventListener('click', async () => {
    try { await submitCurrent(); } catch (e) { showError(e.message); }
});
skipBtn?.addEventListener('click', async () => {
    try { await submitCurrent('skip'); } catch (e) { showError(e.message); }
});
backBtn?.addEventListener('click', async () => {
    try { await goBack(); } catch (e) { showError(e.message); }
});
finishBtn?.addEventListener('click', async () => {
    try { await finish(); } catch (e) { showError(e.message); }
});

async function init() {
    if (!slug) return;
    try {
        await beginQuiz();
        await getStep(currentIndex);
    } catch (e) { showError(e.message); }
}
function showCompleted() {
    runnerProgress.textContent = '100%';
    sectionTitle.textContent = '';
    questionTitle.textContent = 'Thanks! Your submission is complete.';
    questionDescription.textContent = '';
    choicesContainer.innerHTML = '';
  
    backBtn.disabled = true;
    skipBtn.classList.add('hidden');
    submitBtn.disabled = true;
    finishBtn.classList.add('hidden');
  }
init();


