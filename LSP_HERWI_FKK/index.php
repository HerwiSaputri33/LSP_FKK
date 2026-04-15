<?php
// fungsi membaca data dari file JSON
function readData() {
    $file = "farmasi.json";

    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
    }

    $data = file_get_contents($file);
    return json_decode($data, true);
}

// fungsi menyimpan data ke file JSON
function saveData($data) {
    file_put_contents("farmasi.json", json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$errors = [];

if (isset($_POST['tambah'])) {
    $nama = $_POST["nama"];
    $deskripsi = $_POST["deskripsi"];
    $foto = $_POST["foto"];
    $kategori = $_POST["kategori"];

    if ($nama == "") {
        $errors[] = "Nama Obat wajib diisi.";
    }

    if ($deskripsi == "") {
        $errors[] = "Deskripsi wajib diisi.";
    }

    if ($foto == "") {
        $errors[] = "Link Foto wajib diisi.";
    } elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
        $errors[] = "Format URL tidak valid.";
    } else {
        $allowedExtensions = ['jpg', 'jpeg'];
        $ext = strtolower(pathinfo(parse_url($foto, PHP_URL_PATH), PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions)) {
            $errors[] = "URL harus berupa file gambar .jpg atau .jpeg.";
        }
    }

    if (empty($errors)) {
        $data = readData();

        $data[] = [
            "id" => time(),
            "nama" => $nama,
            "deskripsi" => $deskripsi,
            "foto" => $foto,
            "kategori" => $kategori
        ];

        saveData($data);
        header("Location: index.php");
        exit();
    }
}

if (isset($_GET["hapus"])) {
    $id = $_GET["hapus"];
    $data = readData();

    $data = array_filter($data, function($item) use ($id) {
        return $item["id"] != $id;
    });

    saveData(array_values($data));
    header("Location: index.php");
    exit;
}

$data = readData();
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Simulasi_LSP_JSON</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
<div class="container py-5">
    <h1 class="mb-4">Pharmacy Inventory Manager</h1>

    <div class="card mb-4">
        <div class="card-body">

            <?php if (!empty($errors)) : ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error) : ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="" method="post">
                <div class="mb-3">
                    <input type="text" name="nama" class="form-control" placeholder="Nama Obat">
                </div>

                <div class="mb-3">
                    <textarea name="deskripsi" class="form-control" placeholder="Deskripsi Obat"></textarea>
                </div>

                <div class="mb-3">
                    <input type="text" name="foto" class="form-control" placeholder="Link Foto JPG">
                </div>

                <div class="mb-3">
                    <select name="kategori" class="form-select">
                        <option value="Tablet">Tablet</option>
                        <option value="Sirup">Sirup</option>
                        <option value="Vitamin">Vitamin</option>
                        <option value="Alat_Kesehatan">Alat Kesehatan</option>
                    </select>
                </div>

                <button type="submit" name="tambah" class="btn btn-success w-100">
                    Simpan Ke Stok Obat
                </button>
            </form>
        </div>
    </div>

    <!-- SEARCH -->
    <div class="mb-3">
        <input type="text" id="searchInput" class="form-control" placeholder="Search...">
    </div>

    <!-- FILTER -->
    <div class="mb-4">
        <button class="btn btn-primary filter-btn" data-filters="Semua">Semua</button>
        <button class="btn btn-primary filter-btn" data-filters="Tablet">Tablet</button>
        <button class="btn btn-primary filter-btn" data-filters="Sirup">Sirup</button>
        <button class="btn btn-primary filter-btn" data-filters="Vitamin">Vitamin</button>
        <button class="btn btn-primary filter-btn" data-filters="Alat Kesehatan">Alat Kesehatan</button> <!-- tambah -->
    </div>

    <div class="row">
        <?php foreach ($data as $item) : ?>
            <div class="col-md-4 mb-4 card-item" data-kategori="<?= $item['kategori'] ?>">
                <div class="card h-100 shadow">

                    <img src="<?= $item["foto"] ?>" style="height:200px; object-fit:cover;" class="card-img-top">

                    <div class="card-body">
                        <h5 class="card-title"><?= $item["nama"] ?></h5>
                        <p class="card-text"><?= $item["deskripsi"] ?></p>

                        <?php
                        if ($item["kategori"] == "Sirup") {
                            $kategoriClass = "btn-danger"; 
                        } else {
                            $kategoriClass = "btn-warning text-white";
                        }
                        ?>

                        <div class="mb-2">
                            <span class="btn btn-sm <?= $kategoriClass ?>">
                                <?= $item["kategori"] ?>
                            </span>
                        </div>

                        <a href="?hapus=<?= $item['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Yakin ingin menghapus?')">
                            Hapus
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
    // ===== Ambil elemen dari DOM =====
    const searchInput = document.getElementById("searchInput"); // input pencarian
    const filterButtons = document.querySelectorAll(".filter-btn"); // tombol kategori
    const cards = document.querySelectorAll(".card-item"); // semua card

    let activeFilter = "Semua"; // default filter

    // ===== Fungsi utama filter + search =====
    function filterData() {
        let keyword = searchInput.value.toLowerCase(); // Baca teks yang diketik user, lalu ubah jadi huruf kecil.

        cards.forEach((card) => {
            // ambil isi data dari card
            let nama = card.querySelector(".card-title").innerText.toLowerCase();
            let deskripsi = card.querySelector(".card-text").innerText.toLowerCase();
            let kategori = card.dataset.kategori.toLowerCase();

            // cek kecocokan dengan search
            let cocokSearch =
                nama.includes(keyword) ||
                deskripsi.includes(keyword) ||
                kategori.includes(keyword);
                // Jika keyword ditemukan di nama, deskripsi, atau kategori, maka cocokSearch akan true.

            // cek kecocokan dengan filter kategori
            let cocokFilter =
                activeFilter === "Semua" ||
                kategori === activeFilter.toLowerCase();

            // tampilkan / sembunyikan
            if (cocokSearch && cocokFilter) {
                card.style.display = "block";
            } else {
                card.style.display = "none";
            }
        });
    }

    // ===== Event saat mengetik di search =====
    searchInput.addEventListener("keyup", function() {
        filterData(); // jalankan filter setiap ketik
        // Setiap kali user mengetik, fungsi filterData() dijalankan lagi untuk memperbarui hasil.
    });

    // ===== Event klik tombol filter =====
    filterButtons.forEach((button) => {
        button.addEventListener("click", function() {
            activeFilter = this.dataset.filters; // set kategori aktif
            filterData(); // update tampilan
        });
    });
</script>

</body>
</html>