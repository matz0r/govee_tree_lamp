<?php require_once __DIR__ . '/functions.php'; ?>
<script>
const statusLine = document.querySelector('#status');
const nameInput = document.querySelector('#name');
const whites = <?= json_encode(WHITE_PRESETS) ?>;
const rows = [...document.querySelectorAll('.head')];
let pending = Promise.resolve();
let selected = null;
let saving = false;
const saveChanges = document.createElement('button');
saveChanges.className = 'primary';
saveChanges.textContent = 'Save';
saveChanges.hidden = true;

// Keep edits and snapshot loads in the order they were requested.
function send(action, value, message = 'Command sent', done) {
    const body = new URLSearchParams({action, value: typeof value === 'object' ? JSON.stringify(value) : value});
    pending = pending.then(async () => {
        statusLine.className = '';
        statusLine.textContent = 'Working…';
        const response = await fetch('api.php', {method:'POST', body});
        const result = await response.json();
        if (!result.success) throw new Error(result.error || 'Could not send command. Check the connection and retry.');
        if (result.items) renderSnapshots(result.items);
        if (done) done();
        if (action === 'power') {
            showPower(value, 'Command sent');
        }
        statusLine.textContent = result.warning || message;
    }).catch(error => {
        statusLine.className = 'error';
        statusLine.textContent = error.message;
    });
    return pending;
}

function readHeads() {
    return rows.map(row => ({
        temperature: Number(row.dataset.kelvin),
        color: row.querySelector('[type=color]').value,
        brightness: Number(row.querySelector('[type=range]').value)
    }));
}

function paint(row) {
    const kelvin = row.dataset.kelvin;
    row.style.setProperty('--tint', whites[kelvin] || row.querySelector('[type=color]').value);
    for (const button of row.querySelectorAll('[data-kelvin]')) {
        button.setAttribute('aria-pressed', String(button.dataset.kelvin === kelvin));
    }
    row.querySelector('output').value = row.querySelector('[type=range]').value + '%';
}

const previous = <?= json_encode(lastState(), JSON_HEX_TAG) ?>;
const reading = document.querySelector('#reading');
function showPower(power, label) {
    for (const value of [0, 1]) {
        document.querySelector('#power' + value).setAttribute('aria-pressed', String(power === value));
    }
    reading.textContent = label + ' · ' + (power ? 'On' : 'Off');
}

if (previous.power !== null) showPower(previous.power, 'Last sent');

function setHead(row, head, source) {
    row.dataset.kelvin = String(head.temperature || 0);
    row.querySelector('[type=color]').value = head.color;
    row.querySelector('[type=range]').value = head.brightness;
    row.querySelector('.source').textContent = source;
    paint(row);
}

function refreshSelection() {
    const current = readHeads();
    let changed = false;
    if (selected) {
        selected.heads.forEach((head, i) => {
            const edited = head.brightness !== current[i].brightness
                || (head.temperature || 0) !== current[i].temperature
                || head.color.toLowerCase() !== current[i].color;
            rows[i].querySelector('.source').textContent = edited ? 'Edited' : 'Snapshot';
            if (edited) changed = true;
        });
    }
    document.querySelector('#selection').textContent = selected
        ? 'Selected · ' + selected.name + (changed ? ' · Unsaved changes' : '')
        : 'Load a snapshot to edit it.';
    saveChanges.hidden = !changed;
    saveChanges.disabled = saving;
}

saveChanges.onclick = async () => {
    if (!selected || saving || saveChanges.hidden) return;
    saving = true;
    saveChanges.disabled = true;
    const {id, name} = selected;
    await send('update', {id, name, heads:readHeads()}, 'Saved “' + name + '”');
    saving = false;
    refreshSelection();
};

function markEdited(row) {
    row.querySelector('.source').textContent = 'Edited';
}

rows.forEach((row, index) => {
    row.dataset.kelvin = '0';
    paint(row);
    if (previous.heads[index]) setHead(row, previous.heads[index], 'Last sent');
    const sendSettings = () => send('head', {index, ...readHeads()[index]}, 'Head settings sent');
    row.oninput = event => {
        markEdited(row);
        if (event.target.type === 'color') row.dataset.kelvin = '0';
        paint(row);
        refreshSelection();
    };
    row.onchange = sendSettings;
    for (const button of row.querySelectorAll('[data-kelvin]')) {
        button.onclick = () => {
            markEdited(row);
            row.dataset.kelvin = button.dataset.kelvin;
            paint(row);
            refreshSelection();
            sendSettings();
        };
    }
});

function applyHeads(item) {
    if (item) {
        if (!saveChanges.hidden && !saving && !confirm('Discard unsaved changes to “' + selected.name + '”?')) return;
        selected = item;
        rows.forEach((row, index) => setHead(row, item.heads[index], 'Snapshot'));
        highlightSelection();
        refreshSelection();
    }
    send('apply', readHeads(), item ? 'Sent “' + item.name + '”' : 'All three heads sent');
}

document.querySelector('#create').onsubmit = event => {
    event.preventDefault();
    const name = nameInput.value;
    send('create', {name, heads:readHeads()}, 'Snapshot saved', () => {
        if (nameInput.value === name) nameInput.value = '';
    });
};

function highlightSelection() {
    for (const row of document.querySelector('#snapshots').children) {
        const active = row.dataset.id === selected?.id;
        row.setAttribute('aria-current', String(active));
        if (active) {
            saveChanges.setAttribute('aria-label', 'Save changes to ' + selected.name);
            row.insertBefore(saveChanges, row.lastElementChild);
        }
    }
}

function renderSnapshots(items) {
    if (selected) {
        selected = items.find(item => item.id === selected.id) || null;
        if (!selected) rows.forEach(row => row.querySelector('.source').textContent = 'Current');
    }
    const list = document.querySelector('#snapshots');
    list.replaceChildren();
    for (const item of items) {
        const row = document.createElement('div');
        row.className = 'saved';
        row.dataset.id = item.id;
        const info = document.createElement('div');
        info.className = 'snapshot-info';
        const load = document.createElement('button');
        load.className = 'primary';
        load.textContent = 'Load';
        load.setAttribute('aria-label', 'Load ' + item.name);
        load.onclick = () => applyHeads(item);
        for (const head of item.heads) {
            const dot = document.createElement('i');
            dot.className = 'dot';
            dot.style.backgroundColor = whites[head.temperature] || head.color;
            dot.style.filter = 'brightness(' + head.brightness + '%)';
            info.append(dot);
        }
        const label = document.createElement('span');
        label.textContent = item.name;
        info.append(label);
        const remove = document.createElement('button');
        remove.textContent = 'Delete';
        remove.className = 'danger';
        remove.onclick = () => {
            if (confirm('Delete “' + item.name + '”?')) send('delete', {id:item.id}, 'Snapshot deleted');
        };
        row.append(info, load, remove);
        list.append(row);
    }
    highlightSelection();
    refreshSelection();
}
send('list', '', 'Ready');

</script>
