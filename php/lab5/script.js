const results = document.getElementById('results');
const search = document.getElementById('search');
const form = document.getElementById('add-form');
const formMsg = document.getElementById('form-msg');
const tableMsg = document.getElementById('table-msg');

const MAX_POINTS = 100000;
let requestId = 0; // щоб старіша відповідь не перезаписала новішу

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// Єдиний запит: не падає, якщо сервер повернув не JSON
async function request(url, options) {
  const response = await fetch(url, options);
  let data = null;
  try {
    data = await response.json();
  } catch {
    // тіло не JSON
  }
  if (!response.ok) {
    throw new Error((data && data.error) || 'Сервер повернув помилку ' + response.status);
  }
  if (data === null) {
    throw new Error('Некоректна відповідь сервера');
  }
  return data;
}

function showMessage(text) {
  results.innerHTML = `<tr><td colspan="4" class="msg">${escapeHtml(text)}</td></tr>`;
}

function render(teams) {
  if (teams.length === 0) {
    results.innerHTML = '<tr><td colspan="4">Нічого не знайдено</td></tr>';
    return;
  }
  // сервер уже відсортував за очками (DESC)
  results.innerHTML = teams.map((t, i) => `
    <tr>
      <td>${i + 1}</td>
      <td>${escapeHtml(t.name)}</td>
      <td>${escapeHtml(t.city)}</td>
      <td>
        <input class="pts" type="number" min="0" max="${MAX_POINTS}" step="1"
               value="${Number(t.points)}" data-id="${Number(t.id)}">
        <button type="button" class="save" data-id="${Number(t.id)}">Зберегти</button>
      </td>
    </tr>`).join('');
}

async function loadTeams(q = '') {
  const myId = ++requestId;
  try {
    const data = await request('api_list.php?q=' + encodeURIComponent(q));
    if (myId !== requestId) return;
    tableMsg.textContent = '';
    render(data);
  } catch (err) {
    if (myId !== requestId) return;
    showMessage('Не вдалося завантажити дані: ' + err.message);
  }
}

// завантаження при відкритті сторінки
loadTeams();

// живий пошук за містом
search.addEventListener('input', () => loadTeams(search.value.trim()));

// додавання без перезавантаження
form.addEventListener('submit', async (event) => {
  event.preventDefault();
  formMsg.textContent = '';

  const payload = {
    name: form.name.value,
    city: form.city.value,
    points: Number(form.points.value),
  };

  try {
    await request('api_add.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    form.reset();
    search.value = '';
    await loadTeams(); // перерахунок і сортування таблиці за очками
  } catch (err) {
    formMsg.textContent = 'Не вдалося додати: ' + err.message;
  }
});

// зміна очок наявної команди (делегування подій)
results.addEventListener('click', async (event) => {
  const btn = event.target.closest('button.save');
  if (!btn) return;

  tableMsg.textContent = '';
  const input = results.querySelector(`input.pts[data-id="${btn.dataset.id}"]`);
  const points = Number(input.value);

  if (input.value === '' || !Number.isInteger(points) || points < 0 || points > MAX_POINTS) {
    tableMsg.textContent = `Очки мають бути цілим числом від 0 до ${MAX_POINTS}`;
    return;
  }

  btn.disabled = true;
  try {
    await request('api_update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: Number(btn.dataset.id), points }),
    });
    await loadTeams(search.value.trim()); // зберігаємо поточний фільтр
  } catch (err) {
    tableMsg.textContent = 'Не вдалося зберегти: ' + err.message;
    btn.disabled = false;
  }
});
