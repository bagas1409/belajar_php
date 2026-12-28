<?php

$conn = pg_connect("host=localhost port=5432 dbname=students user=postgres password=bagas");
function query($query)
{
    global $conn;
    $result  = pg_query($conn, $query);
    $tabels = [];
    while ($tabel = pg_fetch_assoc($result)) {
        $tabels[] = $tabel;
    }

    return $tabels;
}

function tambah($data)
{
    global $conn;
    $nama = htmlspecialchars($data["nama"]);
    $npm =  htmlspecialchars($data["npm"]);
    $prodi = htmlspecialchars($data["prodi"]);
    $fakultas =  htmlspecialchars($data["fakultas"]);
    $query = "INSERT INTO mahasiswa (nama, npm, prodi, fakultas)
                VALUES
                ('$nama', '$npm', '$prodi', '$fakultas')
    ";

    $result = pg_query($conn, $query);
    if (!$result) {
        return 0;
    }
    return pg_affected_rows($result);
}


function hapus($id)
{
    global $conn;
    $result = pg_query($conn, "DELETE FROM mahasiswa WHERE id = $id");
    if (!$result) {
        return 0;
    }

    return  pg_affected_rows($result);
}


function ubah($data)
{

    global $conn;

    $id = (int) $data["id"];
    $nama = htmlspecialchars($data["nama"]);
    $npm = htmlspecialchars($data["npm"]);
    $prodi = htmlspecialchars($data["prodi"]);
    $fakultas = htmlspecialchars($data["fakultas"]);
    $query = "UPDATE mahasiswa SET
                nama = '$nama',
                npm = '$npm',
                prodi = '$prodi',
                fakultas = '$fakultas'
              WHERE id = $id";

    $result = pg_query($conn, $query);
    if (!$result) {
        return 0;
    }
    return pg_affected_rows($result);
}


function cari($keyword)
{
    $query = "SELECT * FROM mahasiswa 
                WHERE 
                nama  ILIKE  '%$keyword%' OR npm ILIKE '%$keyword%' OR prodi ILIKE'%$keyword%' 
                ";
    return query($query);
}
