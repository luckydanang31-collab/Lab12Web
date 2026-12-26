<?php
// Endpoint REST sederhana untuk resource artikel.
ini_set('display_errors', '0');            // pesan error PHP tidak boleh merusak JSON
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

function kirim(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function gagal(int $status, string $pesan): void
{
    kirim($status, ['success' => false, 'message' => $pesan]);
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, PATCH, DELETE');
    gagal(405, 'Method tidak diizinkan');
}

// Semua method yang mengubah data wajib login dan membawa token CSRF
if ($method !== 'GET') {
    if (!isset($_SESSION['user'])) {       // sesuaikan dengan kunci session Praktikum 11
        gagal(401, 'Silakan login terlebih dahulu');
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        gagal(403, 'Token CSRF tidak valid. Muat ulang halaman.');
    }
}

// Ambil dan validasi ID untuk PUT, PATCH, DELETE
$id = null;
if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        gagal(400, 'ID tidak valid');
    }
}

// Ambil dan validasi body JSON
$data = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        gagal(400, 'Body harus berupa JSON yang valid');
    }
    foreach (['judul', 'isi'] as $kolom) {
        // PATCH boleh sebagian, POST dan PUT harus lengkap
        if ($method === 'PATCH' && !array_key_exists($kolom, $input)) {
            continue;
        }
        $nilai = $input[$kolom] ?? '';
        if (!is_string($nilai) || trim($nilai) === '') {
            gagal(400, 'Judul dan isi wajib diisi');
        }
        $data[$kolom] = trim($nilai);
    }
    if ($data === []) {
        gagal(400, 'Tidak ada data yang diubah');
    }
    if (isset($data['judul']) && mb_strlen($data['judul']) > 200) {
        gagal(400, 'Judul maksimal 200 karakter');
    }
}

try {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../class/Database.php';

    $db = new Database();
    $conn = $db->conn;   // jika $conn private, buat getConnection() di Database.php

    if ($method === 'GET') {
        $result = $conn->query('SELECT id, judul, isi FROM artikel ORDER BY id DESC');
        kirim(200, ['success' => true, 'data' => $result->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($method === 'POST') {
        $stmt = $conn->prepare('INSERT INTO artikel (judul, isi) VALUES (?, ?)');
        $stmt->bind_param('ss', $data['judul'], $data['isi']);
        $stmt->execute();
        kirim(201, ['success' => true, 'message' => 'Artikel berhasil ditambahkan', 'id' => $stmt->insert_id]);
    }

    // PUT, PATCH, DELETE: pastikan artikelnya ada
    $cek = $conn->prepare('SELECT judul, isi FROM artikel WHERE id = ?');
    $cek->bind_param('i', $id);
    $cek->execute();
    $lama = $cek->get_result()->fetch_assoc();
    if (!$lama) {
        gagal(404, 'Artikel tidak ditemukan');
    }

    if ($method === 'DELETE') {
        $stmt = $conn->prepare('DELETE FROM artikel WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        kirim(200, ['success' => true, 'message' => 'Artikel berhasil dihapus']);
    }

    $judul = $data['judul'] ?? $lama['judul'];
    $isi = $data['isi'] ?? $lama['isi'];
    $stmt = $conn->prepare('UPDATE artikel SET judul = ?, isi = ? WHERE id = ?');
    $stmt->bind_param('ssi', $judul, $isi, $id);
    $stmt->execute();
    kirim(200, ['success' => true, 'message' => 'Artikel berhasil diperbarui']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    gagal(500, 'Terjadi kesalahan pada server');
}
