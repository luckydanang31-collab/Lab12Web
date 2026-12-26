const app = document.getElementById('api-app');
const API = app.dataset.api;
const form = document.getElementById('form-artikel');
const pesan = document.getElementById('pesan-api');
const inputId = document.getElementById('artikel-id');
const inputJudul = document.getElementById('judul');
const inputIsi = document.getElementById('isi');
const btnBatal = document.getElementById('btn-batal');

// Satu pintu untuk semua request: cek status dan success
async function request(url, method = 'GET', payload = null) {
    const options = { method, headers: {} };
    if (method !== 'GET') {
        options.headers['X-CSRF-Token'] = app.dataset.csrf;
    }
    if (payload) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(payload);
    }
    const response = await fetch(url, options);
    const result = await response.json().catch(() => null);
    if (!response.ok || !result || !result.success) {
        throw new Error(result?.message || `HTTP ${response.status}`);
    }
    return result;
}

function tombol(teks, aksi) {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = teks;
    button.addEventListener('click', aksi);
    return button;
}

async function loadArtikel() {
    const container = document.getElementById('daftar-artikel');
    container.textContent = 'Memuat data...';
    try {
        const result = await request(API);
        container.replaceChildren();
        if (result.data.length === 0) {
            container.textContent = 'Belum ada artikel.';
            return;
        }
        result.data.forEach((artikel) => {
            const item = document.createElement('article');
            const judul = document.createElement('h3');
            const isi = document.createElement('p');
            judul.textContent = artikel.judul;   // textContent mencegah XSS
            isi.textContent = artikel.isi;
            item.append(judul, isi,
                tombol('Ubah', () => isiForm(artikel)),
                tombol('Hapus', () => hapusArtikel(artikel)));
            container.appendChild(item);
        });
    } catch (error) {
        container.textContent = 'Gagal memuat data: ' + error.message;
        console.error(error);
    }
}

function isiForm(artikel) {
    inputId.value = artikel.id;
    inputJudul.value = artikel.judul;
    inputIsi.value = artikel.isi;
    btnBatal.hidden = false;
    inputJudul.focus();
}

function resetForm() {
    form.reset();
    inputId.value = '';      // input hidden tidak ikut terhapus oleh reset()
    btnBatal.hidden = true;
}

async function hapusArtikel(artikel) {
    if (!confirm(`Hapus artikel "${artikel.judul}"?`)) return;
    try {
        const result = await request(`${API}?id=${artikel.id}`, 'DELETE');
        pesan.textContent = result.message;
        if (inputId.value === String(artikel.id)) resetForm();
        await loadArtikel();
    } catch (error) {
        pesan.textContent = 'Gagal: ' + error.message;
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const payload = { judul: inputJudul.value.trim(), isi: inputIsi.value.trim() };
    const id = inputId.value;
    pesan.textContent = 'Mengirim data...';
    try {
        const result = id
            ? await request(`${API}?id=${id}`, 'PUT', payload)
            : await request(API, 'POST', payload);
        pesan.textContent = result.message;
        resetForm();
        await loadArtikel();
    } catch (error) {
        pesan.textContent = 'Gagal: ' + error.message;
    }
});

btnBatal.addEventListener('click', resetForm);
loadArtikel();   // script memakai defer, DOM sudah siap
