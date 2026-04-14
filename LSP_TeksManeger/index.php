<?php
function readData()
{
    $file = "inventory.json";

    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
    }

    $data = file_get_contents($file);
    return json_decode($data, true) ?? [];
}

function saveData($data)
{
    file_put_contents("inventory.json", json_encode($data, JSON_PRETTY_PRINT));
}

$data = readData();
$errors = [];

/* =========================
   TAMBAH DATA
========================= */
if (isset($_POST['tambah'])) {
    $nama = $_POST['nama'];
    $deskripsi = $_POST['deskripsi'];
    $foto = $_POST['foto'];
    $kategori = $_POST['kategori'];

    if ($nama == "") $errors[] = "Nama wajib diisi";
    if ($deskripsi == "") $errors[] = "Deskripsi wajib diisi";

    if ($foto == "") {
        $errors[] = "URL foto wajib diisi.";
    } elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
        $errors[] = "Format URL tidak valid.";
    } else {
        $allowedExtensions = ["jpg", "jpeg", "png"];
        $ext = strtolower(pathinfo(parse_url($foto, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions)) {
            $errors[] = "Harus gambar (.jpg/.png)";
        }
    }

    if ($kategori == "") $errors[] = "Kategori wajib dipilih";

    if (empty($errors)) {
        $data[] = [
            "id" => time(),
            "nama" => $nama,
            "deskripsi" => $deskripsi,
            "foto" => $foto,
            "kategori" => $kategori,
            "status" => "Belum selesai"
        ];

        saveData($data);
        header("Location: index.php");
        exit;
    }
}

/* =========================
   HAPUS DATA
========================= */
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    $data = array_filter($data, fn($item) => $item["id"] != $id);

    saveData(array_values($data));
    header("Location: index.php");
    exit;
}

/* =========================
   TOGGLE 2 STATE
========================= */
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];

    foreach ($data as &$item) {
        if ($item['id'] == $id) {

            $current = strtolower(trim($item['status'] ?? 'belum selesai'));

            if ($current === 'selesai') {
                $item['status'] = 'Belum selesai';
            } else {
                $item['status'] = 'Selesai';
            }

            break;
        }
    }

    saveData($data);
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Mini Teks Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .filter-btn.active {
            opacity: 0.7;
            transform: scale(0.97);
        }
    </style>
</head>

<body class="bg-light">

    <div class="container py-5">

        <h2 class="text-center mb-4">Mini Teks Manager</h2>

        <!-- FORM -->
        <div class="card p-4 mb-4">
            <h4>Tambah Tugas</h4>

            <?php if (!empty($errors)) : ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $e) echo "<div>$e</div>"; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input class="form-control mb-2" name="nama" placeholder="Nama">
                <input class="form-control mb-2" name="deskripsi" placeholder="Deskripsi">
                <input class="form-control mb-2" name="foto" placeholder="Link gambar">

                <select class="form-select mb-2" name="kategori">
                    <option value="">Kategori</option>
                    <option value="Sekolah">Sekolah</option>
                    <option value="pribadi">Pribadi</option>
                    <option value="lainnya">Lainnya</option>
                </select>

                <button name="tambah" class="btn btn-success w-100">Tambah</button>
            </form>
        </div>

        <!-- FILTER -->
        <div class="d-flex justify-content-between mb-3">
            <div>
                <button class="btn btn-primary filter-btn" data-filter="Semua">Semua</button>
                <button class="btn btn-primary filter-btn" data-filter="Sekolah">Sekolah</button>
                <button class="btn btn-primary filter-btn" data-filter="pribadi">Pribadi</button>
                <button class="btn btn-primary filter-btn" data-filter="lainnya">Lainnya</button>
            </div>

            <div>
                <button class="btn btn-success filter-btn" data-filter="Selesai" data-type="status">Selesai</button>
                <button class="btn btn-warning filter-btn" data-filter="Belum selesai" data-type="status">Belum selesai</button>
            </div>
        </div>

        <!-- CARD -->
        <div class="row" id="card-container">

            <?php
            $warna = [
                "Sekolah" => "success",
                "pribadi" => "warning",
                "lainnya" => "primary"
            ];

            foreach ($data as $item):
                $status = strtolower($item['status']);
                $kategori = strtolower($item['kategori']);
            ?>

                <div class="col-md-4 mb-3 card-item"
                    data-status="<?= $status ?>"
                    data-kategori="<?= $kategori ?>">

                    <div class="card">

                        <img src="<?= $item['foto'] ?>" style="height:200px;object-fit:cover;">

                        <div class="card-body text-center">

                            <h5><?= $item['nama'] ?></h5>
                            <p><?= $item['deskripsi'] ?></p>

                            <span class="badge bg-<?= $warna[$item['kategori']] ?>">
                                <?= $item['kategori'] ?>
                            </span>

                            <p class="mt-2">
                                <b><?= $item['status'] ?></b>
                            </p>

                            <!-- BUTTON STATUS -->
                            <?php if ($item['status'] == 'Belum selesai'): ?>
                                <a href="?toggle=<?= $item['id'] ?>" class="btn btn-warning btn-sm">
                                    Belum selesai
                                </a>
                            <?php else: ?>
                                <a href="?toggle=<?= $item['id'] ?>" class="btn btn-success btn-sm">
                                    Selesai
                                </a>
                            <?php endif; ?>

                            <br>

                            <a href="?hapus=<?= $item['id'] ?>"
                                class="btn btn-danger btn-sm mt-2"
                                onclick="return confirm('Hapus item ini?')">
                                Hapus
                            </a>

                        </div>
                    </div>
                </div>

            <?php endforeach; ?>

        </div>
    </div>

    <script>
        let activeFilter = null;
        let activeType = null;

        document.querySelectorAll(".filter-btn").forEach(btn => {
            btn.addEventListener("click", function() {

                let filter = this.dataset.filter.toLowerCase();
                let type = this.dataset.type || "kategori";

                let cards = document.querySelectorAll(".card-item");

                // RESET (klik 2x tombol yang sama)
                if (activeFilter === filter && activeType === type) {

                    cards.forEach(card => {
                        card.style.display = "block";
                    });

                    activeFilter = null;
                    activeType = null;

                    document.querySelectorAll(".filter-btn").forEach(b => {
                        b.classList.remove("active");
                    });

                    return;
                }

                activeFilter = filter;
                activeType = type;

                document.querySelectorAll(".filter-btn").forEach(b => {
                    b.classList.remove("active");
                });
                this.classList.add("active");

                cards.forEach(card => {

                    let status = card.dataset.status;
                    let kategori = card.dataset.kategori;

                    let show = false;

                    if (type === "status") {
                        show = (status === filter);
                    } else {
                        show = (filter === "semua" || kategori === filter);
                    }

                    card.style.display = show ? "block" : "none";
                });
            });
        });
    </script>

</body>

</html>