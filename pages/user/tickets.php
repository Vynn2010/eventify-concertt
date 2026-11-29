<?php
// Memulai session dan menghubungkan database.
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../actions/auth/session_init.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Memastikan pengguna sudah login.
if (empty($_SESSION['user_id'])) {
    header("Location: loginpage_user.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$ticket_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengamankan teks.
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Mengubah format tanggal.
function formatTicketDate($date)
{
    return !empty($date) ? date('d F Y', strtotime($date)) : '-';
}

// Mengubah format jam.
function formatTicketTime($date)
{
    return !empty($date) ? date('H:i', strtotime($date)) : '-';
}

// Mengatur lokasi gambar.
function imagePath($path)
{
    if (empty($path)) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return "../../" . ltrim($path, "/");
}

// Mengambil informasi akun.
$stmt = mysqli_prepare($conn, "
    SELECT email
    FROM users
    WHERE id = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);

$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header("Location: loginpage_user.php");
    exit;
}

// Mengambil daftar tiket milik akun.
$stmt = mysqli_prepare($conn, "
    SELECT
        t.id,
        t.concert_id,
        t.seat_id,
        t.qr_token,
        t.status,
        t.created_at,
        c.title,
        c.artist,
        c.venue,
        c.concert_date,
        c.img,
        c.price AS concert_price,
        s.seat_number,
        s.price AS seat_price
    FROM tickets t
    INNER JOIN concerts c ON c.id = t.concert_id
    INNER JOIN seats s ON s.id = t.seat_id
    WHERE t.user_id = ?
    ORDER BY t.created_at DESC, t.id DESC
");

mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);

$all_tickets = mysqli_fetch_all(
    mysqli_stmt_get_result($stmt),
    MYSQLI_ASSOC
);

// Mengambil detail tiket berdasarkan ID.
$ticket = null;
$not_found = false;

if ($ticket_id > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT
            t.id,
            t.concert_id,
            t.seat_id,
            t.qr_token,
            t.status,
            t.created_at,
            c.title,
            c.artist,
            c.venue,
            c.concert_date,
            c.img,
            c.price AS concert_price,
            s.seat_number,
            s.price AS seat_price
        FROM tickets t
        INNER JOIN concerts c ON c.id = t.concert_id
        INNER JOIN seats s ON s.id = t.seat_id
        WHERE t.id = ? AND t.user_id = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt, 'ii', $ticket_id, $user_id);
    mysqli_stmt_execute($stmt);

    $ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$ticket) {
        http_response_code(404);
        $not_found = true;
    }
}

// Mengambil nama akun dari email.
$display_name = $_SESSION['nama']
    ?? $_SESSION['name']
    ?? explode('@', $user['email'])[0];

$first_letter = strtoupper(substr($display_name, 0, 1));
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Tickets - Eventify</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../style/design-system.css">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .ticket-bg {
            background: linear-gradient(180deg, #e5e8ff 0%, #f3f1ff 45%, #ebe8ff 100%);
        }

        .qr-container img,
        .qr-container canvas {
            margin: auto;
            display: block;
        }

        @media print {
            body {
                background: white !important;
            }

            .no-print,
            header,
            footer {
                display: none !important;
            }
        }
    </style>
</head>

<body class="flex min-h-screen flex-col text-[#17183f]">

    <?php include __DIR__ . "/../../components/web_part/header.php"; ?>

    <div class="ticket-bg flex-1">
        <main class="mx-auto max-w-5xl px-5 py-8 sm:px-8">

            <!-- Tombol Back -->
            <div class="no-print mb-5">
                <a href="<?= $ticket_id > 0 ? 'tickets.php' : 'event.php' ?>"
                    class="inline-flex items-center rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50">
                    <?= $ticket_id > 0 ? 'Back to My Tickets' : 'Back to events' ?>
                </a>
            </div>

            <?php if ($not_found): ?>

                <!-- Tiket tidak ditemukan -->
                <section class="rounded-3xl bg-white px-6 py-16 text-center shadow-sm">
                    <div
                        class="mx-auto flex h-20 w-20 items-center justify-center rounded-2xl bg-[#f1eeff] text-4xl text-[#5541f5]">
                        <iconify-icon icon="mdi:ticket-off-outline"></iconify-icon>
                    </div>

                    <h1 class="mt-5 text-2xl font-extrabold">
                        Ticket Not Found
                    </h1>

                    <p class="mt-2 text-sm text-gray-500">
                        Tiket tidak ditemukan atau bukan milik akun ini.
                    </p>

                    <a href="tickets.php"
                        class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#5541f5] px-7 py-3 text-sm font-bold text-white transition hover:bg-[#4234d6]">
                        Back to My Tickets
                    </a>
                </section>

            <?php elseif ($ticket_id > 0 && $ticket): ?>

                <?php
                $ticket_image = imagePath($ticket['img']);
                $is_valid = strtolower($ticket['status']) === 'valid';

                // QR berisi informasi event dan identitas unik tiket.
                $qr_data = json_encode([
                    'ticket_id' => (int) $ticket['id'],
                    'token' => $ticket['qr_token'] ?: 'EVT-' . $ticket['id'],
                    'event' => $ticket['title'],
                    'artist' => $ticket['artist'],
                    'venue' => $ticket['venue'],
                    'date' => $ticket['concert_date'],
                    'seat' => $ticket['seat_number'],
                    'status' => $ticket['status']
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $start_ts = !empty($ticket['concert_date']) ? strtotime($ticket['concert_date']) : time();
                $cal_dates = gmdate('Ymd\THis\Z', $start_ts) . '/' . gmdate('Ymd\THis\Z', $start_ts + 7200);
                $gcal_url = "https://calendar.google.com/calendar/render?action=TEMPLATE"
                    . "&text=" . urlencode($ticket['title'] . " - " . $ticket['artist'])
                    . "&dates=" . $cal_dates
                    . "&details=" . urlencode("Seat: " . $ticket['seat_number'] . " | Ticket #" . $ticket['id'])
                    . "&location=" . urlencode($ticket['venue']);
                ?>

                <!-- Detail 1 Tiket -->
                <section>
                    <h1 class="mb-3.5 text-xl font-extrabold text-[#17183f]">
                        Ticket Result
                    </h1>

                    <div class="flex flex-col items-start justify-between gap-6 md:flex-row">

                        <!-- Kolom Kiri: Banner Tiket & Tombol -->
                        <div class="w-full max-w-xl flex-1">
                            <div class="relative h-44 w-full overflow-hidden rounded-2xl bg-[#1b1c40] shadow-md sm:h-48">

                                <?php if ($ticket_image): ?>
                                    <img src="<?= e($ticket_image) ?>" alt="<?= e($ticket['title']) ?>"
                                        class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div
                                        class="flex h-full w-full items-center justify-center bg-gradient-to-r from-[#282461] to-[#4e46e5]">
                                        <iconify-icon icon="mdi:music" class="text-6xl text-white/40"></iconify-icon>
                                    </div>
                                <?php endif; ?>

                                <div class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/45 to-transparent">
                                </div>

                                <div class="absolute inset-0 flex flex-col justify-center px-6 text-white">
                                    <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                                        <?= e($ticket['title']) ?>
                                    </h2>
                                    <p class="mt-1 text-xs font-medium text-gray-200">
                                        <?= e($ticket['artist']) ?>
                                    </p>
                                    <p class="mt-0.5 text-xs font-medium text-gray-200">
                                        Kursi <?= e($ticket['seat_number']) ?>
                                    </p>
                                    <p class="mt-2.5 text-xs font-medium text-gray-300">
                                        <?= e(strtolower(formatTicketDate($ticket['concert_date']))) ?>,
                                        <?= e(formatTicketTime($ticket['concert_date'])) ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Tombol Aksi -->
                            <div class="no-print mt-3.5 flex flex-wrap items-center gap-3">
                                <button type="button"
                                    onclick="downloadQR('qrcode-<?= (int) $ticket['id'] ?>', 'Ticket-<?= (int) $ticket['id'] ?>.png')"
                                    class="cursor-pointer rounded-full bg-[#536dfe] px-6 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#3d5afe]">
                                    Save ticket
                                </button>

                                <a href="<?= e($gcal_url) ?>" target="_blank" rel="noopener noreferrer"
                                    class="rounded-full bg-[#536dfe] px-6 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#3d5afe]">
                                    Add to Calender
                                </a>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Kartu QR Ungu -->
                        <div
                            class="flex w-44 shrink-0 flex-col items-center rounded-2xl bg-[#6664f6] px-4 py-3.5 text-white shadow-md">
                            <span class="mb-2.5 text-xs font-bold uppercase tracking-wider">
                                QR
                            </span>

                            <div class="flex h-32 w-32 items-center justify-center rounded-xl bg-white p-2 shadow-inner">
                                <div id="qrcode-<?= (int) $ticket['id'] ?>" class="qr-container"
                                    data-qr="<?= e($qr_data) ?>">
                                </div>
                            </div>

                            <span class="mt-2.5 text-xs font-semibold <?= $is_valid ? 'text-white' : 'text-red-200' ?>">
                                <?= e(ucfirst($ticket['status'])) ?>
                            </span>
                        </div>

                    </div>
                </section>

            <?php else: ?>

                <!-- Daftar Semua Tiket -->
                <?php if (empty($all_tickets)): ?>

                    <section class="rounded-3xl bg-white px-6 py-16 text-center shadow-sm">
                        <div
                            class="mx-auto flex h-20 w-20 items-center justify-center rounded-2xl bg-[#f1eeff] text-4xl text-[#5541f5]">
                            <iconify-icon icon="mdi:ticket-outline"></iconify-icon>
                        </div>

                        <h2 class="mt-5 text-xl font-extrabold">
                            No Tickets Yet
                        </h2>

                        <p class="mt-2 text-sm text-gray-500">
                            Your purchased tickets will appear here.
                        </p>

                        <a href="event.php"
                            class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#5541f5] px-7 py-3 text-sm font-bold text-white transition hover:bg-[#4234d6]">
                            Explore Events
                        </a>
                    </section>

                <?php else: ?>

                    <div class="space-y-10">

                        <?php foreach ($all_tickets as $item):
                            $item_image = imagePath($item['img']);
                            $is_valid = strtolower($item['status']) === 'valid';

                            // QR berisi informasi event dan identitas unik tiket.
                            $item_qr_data = json_encode([
                                'ticket_id' => (int) $item['id'],
                                'token' => $item['qr_token'] ?: 'EVT-' . $item['id'],
                                'event' => $item['title'],
                                'artist' => $item['artist'],
                                'venue' => $item['venue'],
                                'date' => $item['concert_date'],
                                'seat' => $item['seat_number'],
                                'status' => $item['status']
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                            $start_ts = !empty($item['concert_date']) ? strtotime($item['concert_date']) : time();
                            $cal_dates = gmdate('Ymd\THis\Z', $start_ts) . '/' . gmdate('Ymd\THis\Z', $start_ts + 7200);
                            $gcal_url = "https://calendar.google.com/calendar/render?action=TEMPLATE"
                                . "&text=" . urlencode($item['title'] . " - " . $item['artist'])
                                . "&dates=" . $cal_dates
                                . "&details=" . urlencode("Seat: " . $item['seat_number'] . " | Ticket #" . $item['id'])
                                . "&location=" . urlencode($item['venue']);
                            ?>

                            <section>
                                <h2 class="mb-3.5 text-xl font-extrabold text-[#17183f]">
                                    Ticket Result
                                </h2>

                                <div class="flex flex-col items-start justify-between gap-6 md:flex-row">

                                    <!-- Kolom Kiri: Banner Tiket & Tombol -->
                                    <div class="w-full max-w-xl flex-1">
                                        <a href="tickets.php?id=<?= (int) $item['id'] ?>"
                                            class="group relative block h-44 w-full overflow-hidden rounded-2xl bg-[#1b1c40] shadow-md sm:h-48">

                                            <?php if ($item_image): ?>
                                                <img src="<?= e($item_image) ?>" alt="<?= e($item['title']) ?>"
                                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                            <?php else: ?>
                                                <div
                                                    class="flex h-full w-full items-center justify-center bg-gradient-to-r from-[#282461] to-[#4e46e5]">
                                                    <iconify-icon icon="mdi:music" class="text-6xl text-white/40"></iconify-icon>
                                                </div>
                                            <?php endif; ?>

                                            <div
                                                class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/45 to-transparent">
                                            </div>

                                            <div class="absolute inset-0 flex flex-col justify-center px-6 text-white">
                                                <h3 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                                                    <?= e($item['title']) ?>
                                                </h3>
                                                <p class="mt-1 text-xs font-medium text-gray-200">
                                                    <?= e($item['artist']) ?>
                                                </p>
                                                <p class="mt-0.5 text-xs font-medium text-gray-200">
                                                    Kursi <?= e($item['seat_number']) ?>
                                                </p>
                                                <p class="mt-2.5 text-xs font-medium text-gray-300">
                                                    <?= e(strtolower(formatTicketDate($item['concert_date']))) ?>,
                                                    <?= e(formatTicketTime($item['concert_date'])) ?>
                                                </p>
                                            </div>
                                        </a>

                                        <!-- Tombol Aksi -->
                                        <div class="no-print mt-3.5 flex flex-wrap items-center gap-3">
                                            <button type="button"
                                                onclick="downloadQR('qrcode-<?= (int) $item['id'] ?>', 'Ticket-<?= (int) $item['id'] ?>.png')"
                                                class="cursor-pointer rounded-full bg-[#536dfe] px-6 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#3d5afe]">
                                                Save ticket
                                            </button>

                                            <a href="<?= e($gcal_url) ?>" target="_blank" rel="noopener noreferrer"
                                                class="rounded-full bg-[#536dfe] px-6 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#3d5afe]">
                                                Add to Calender
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Kolom Kanan: Kartu QR Ungu -->
                                    <div
                                        class="flex w-44 shrink-0 flex-col items-center rounded-2xl bg-[#6664f6] px-4 py-3.5 text-white shadow-md">
                                        <span class="mb-2.5 text-xs font-bold uppercase tracking-wider">
                                            QR
                                        </span>

                                        <div
                                            class="flex h-32 w-32 items-center justify-center rounded-xl bg-white p-2 shadow-inner">
                                            <div id="qrcode-<?= (int) $item['id'] ?>" class="qr-container"
                                                data-qr="<?= e($item_qr_data) ?>">
                                            </div>
                                        </div>

                                        <span class="mt-2.5 text-xs font-semibold <?= $is_valid ? 'text-white' : 'text-red-200' ?>">
                                            <?= e(ucfirst($item['status'])) ?>
                                        </span>
                                    </div>

                                </div>
                            </section>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            <?php endif; ?>

        </main>
    </div>

    <?php include __DIR__ . "/../../components/web_part/footer.php"; ?>

    <!-- Script Generate QR Code -->
    <script>
        function generateAllQRCodes() {
            const containers = document.querySelectorAll(".qr-container");

            containers.forEach(function (el) {
                const qrText = el.getAttribute("data-qr");
                if (!qrText) return;

                el.innerHTML = "";

                if (typeof QRCode !== "undefined") {
                    new QRCode(el, {
                        text: qrText,
                        width: 112,
                        height: 112,
                        colorDark: "#17183f",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } else {
                    el.innerHTML = '<p class="text-[10px] text-center text-red-500">QR gagal dimuat</p>';
                }
            });
        }

        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", generateAllQRCodes);
        } else {
            generateAllQRCodes();
        }

        function downloadQR(containerId, filename) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const canvas = container.querySelector("canvas");
            const img = container.querySelector("img");
            const link = document.createElement("a");

            if (canvas) {
                link.href = canvas.toDataURL("image/png");
            } else if (img) {
                link.href = img.src;
            } else {
                window.print();
                return;
            }

            link.download = filename;
            link.click();
        }
    </script>

</body>

</html>

<?php mysqli_close($conn); ?>