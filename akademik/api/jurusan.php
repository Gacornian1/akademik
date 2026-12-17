<?php

require_once "../config.php";
require_once "../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // 1. GET by ID -> jurusan.php?id=1
        if (isset($_GET['id'])) {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                sendResponse(false, "id tidak valid", null, 400);
            }

            $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas FROM jurusan WHERE id = ?";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);

            if (!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }

            $data = mysqli_fetch_assoc($r);
            if (!$data) {
                sendResponse(false, "jurusan tidak ditemukan", null, 404);
            }
            sendResponse(true, "berhasil", $data, 200);
        }

        // 2. GET by Search -> jurusan.php?search=informatika
        if (isset($_GET['search'])) {
            $keyword = addcslashes(trim($_GET['search']), '%_');
            $search = "%" . $keyword . "%";

            $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas FROM jurusan 
                  WHERE kode_jurusan LIKE ? OR nama_jurusan LIKE ? OR fakultas LIKE ? 
                  ORDER BY id DESC";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "sss", $search, $search, $search);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);

            if (!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }

            $data = [];
            while ($row = mysqli_fetch_assoc($r)) {
                $data[] = $row;
            }
            sendResponse(true, "berhasil", $data, 200);
        }

        // 3. GET All -> jurusan.php
        $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas FROM jurusan ORDER BY id DESC";
        $r = mysqli_query($koneksi, $q);
        if (!$r) {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }

        $data = [];
        while ($row = mysqli_fetch_assoc($r)) {
            $data[] = $row;
        }
        sendResponse(true, "berhasil", $data, 200);
        break;

    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);

        if (
            !$input ||
            !isset($input['kode_jurusan']) || trim($input['kode_jurusan']) === '' ||
            !isset($input['nama_jurusan']) || trim($input['nama_jurusan']) === '' ||
            !isset($input['fakultas']) || trim($input['fakultas']) === ''
        ) {
            sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas wajib diisi", null, 400);
        }

        $kode_jurusan = strtoupper(trim($input['kode_jurusan']));
        $nama_jurusan = trim($input['nama_jurusan']);
        $fakultas     = strtoupper(trim($input['fakultas']));

        // Cek duplikasi kode_jurusan atau nama_jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE kode_jurusan = ? OR nama_jurusan = ?");
        mysqli_stmt_bind_param($stmt, "ss", $kode_jurusan, $nama_jurusan);
        mysqli_stmt_execute($stmt);
        $r_dup = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($r_dup) > 0) {
            sendResponse(false, "kode jurusan atau nama jurusan sudah terdaftar", null, 409);
        }

        $q = "INSERT INTO jurusan (kode_jurusan, nama_jurusan, fakultas) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "sss", $kode_jurusan, $nama_jurusan, $fakultas);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data tersimpan", ['id' => mysqli_insert_id($koneksi)], 201);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    case 'PUT':
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            sendResponse(false, "id wajib diisi dan harus berupa angka valid di url", null, 400);
        }

        $input = json_decode(file_get_contents("php://input"), true);
        if (
            !$input ||
            !isset($input['kode_jurusan']) || trim($input['kode_jurusan']) === '' ||
            !isset($input['nama_jurusan']) || trim($input['nama_jurusan']) === '' ||
            !isset($input['fakultas']) || trim($input['fakultas']) === ''
        ) {
            sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas wajib diisi", null, 400);
        }

        $kode_jurusan = strtoupper(trim($input['kode_jurusan']));
        $nama_jurusan = trim($input['nama_jurusan']);
        $fakultas     = strtoupper(trim($input['fakultas']));

        // Cek jurusan ada atau tidak
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }

        // Cek duplikasi kode atau nama jurusan (kecuali dirinya sendiri)
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE (kode_jurusan = ? OR nama_jurusan = ?) AND id != ?");
        mysqli_stmt_bind_param($stmt, "ssi", $kode_jurusan, $nama_jurusan, $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            sendResponse(false, "kode jurusan atau nama jurusan sudah terdaftar", null, 409);
        }

        $q = "UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, fakultas = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "sssi", $kode_jurusan, $nama_jurusan, $fakultas, $id);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil diperbaharui", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    case 'DELETE':
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            sendResponse(false, "id wajib diisi dan harus berupa angka valid di url", null, 400);
        }

        // Cek jurusan ada atau tidak
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }

        // Cek apakah masih dipakai mahasiswa
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE jurusan_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $dipakai_mahasiswa = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;

        // Tambahkan ?force=true di URL jika tetap ingin menghapus jurusan beserta mahasiswa terkait
        $force = isset($_GET['force']) && $_GET['force'] === 'true';

        if ($dipakai_mahasiswa && !$force) {
            sendResponse(false, "jurusan masih digunakan oleh mahasiswa, tidak bisa dihapus (tambahkan ?force=true untuk menghapus paksa)", null, 409);
        }

        if ($dipakai_mahasiswa && $force) {
            // Hapus data mahasiswa yang memakai jurusan ini terlebih dahulu agar tidak error Foreign Key
            $stmt_mhs = mysqli_prepare($koneksi, "DELETE FROM mahasiswa WHERE jurusan_id = ?");
            mysqli_stmt_bind_param($stmt_mhs, "i", $id);
            if (!mysqli_stmt_execute($stmt_mhs)) {
                sendResponse(false, "gagal menghapus data mahasiswa terkait: " . mysqli_error($koneksi), null, 500);
            }
        }

        $stmt = mysqli_prepare($koneksi, "DELETE FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil dihapus", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    default:
        sendResponse(false, "method tidak diizinkan", null, 405);
}