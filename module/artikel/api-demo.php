<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Folder project dideteksi otomatis, mis. /Lab10Web
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
?>
<div id="api-app"
     data-api="<?= htmlspecialchars($base) ?>/api/artikel.php"
     data-csrf="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <h2>Daftar Artikel dari API</h2>

    <form id="form-artikel">
        <input type="hidden" id="artikel-id">
        <p><label for="judul">Judul</label><br>
           <input type="text" id="judul" maxlength="200" required></p>
        <p><label for="isi">Isi</label><br>
           <textarea id="isi" rows="4" required></textarea></p>
        <button type="submit">Simpan Artikel</button>
        <button type="button" id="btn-batal" hidden>Batal Ubah</button>
    </form>
    <p id="pesan-api" aria-live="polite"></p>

    <div id="daftar-artikel" aria-live="polite">Data akan dimuat...</div>
</div>
<script src="<?= htmlspecialchars($base) ?>/assets/js/artikel-api.js" defer></script>
