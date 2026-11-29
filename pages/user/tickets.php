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
    return !empty($date)
        ? date('d F Y', strtotime($date))
        : '-';
}

// Mengubah format jam.
function formatTicketTime($date)
{
    return !empty($date)
        ? date('H:i', strtotime($date))
        : '-';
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
        c.concert_description,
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

// Jika ID tiket diberikan, cari tiket tersebut milik pengguna.
$ticket = null;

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
            c.concert_description,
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

    // Tiket tidak ditemukan atau bukan milik pengguna.
    if (!$ticket) {
        http_response_code(404);
        $not_found = true;
    } else {
        $not_found = false;
    }
} else {
    $not_found = false;
}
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

    <!-- Library untuk membuat QR Code di browser. -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .ticket-cut {
            position: relative;
        }

        .ticket-cut::before,
        .ticket-cut::after {
            content: "";
            position: absolute;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #faf8ff;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
        }

        .ticket-cut::before {
            left: -12px;
        }

        .ticket-cut::after {
            right: -12px;
        }

        #qrcode img,
        #qrcode canvas {
            margin: auto;
        }

        @media print {
            body {
                background: white !important;
            }

            .no-print {
                display: none !important;
            }

            .print-ticket {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }

            main {
                padding: 0 !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-[#faf8ff] text-[#17183f]">

    <!-- Header -->
    <header class="no-print sticky top-0 z-30 border-b border-[#e7e2f2] bg-white shadow-sm">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4">

            <a href="../../index.php" class="flex items-center gap-3">
                <img src="../../assets/icon/logo.jpeg" alt="Eventify" class="h-10 w-10 rounded-xl object-contain">

                <span class="text-2xl font-extrabold">Eventify</span>
            </a>

            <a href="profile.php"
                class="flex items-center gap-2 rounded-full bg-[#f0edff] px-5 py-2.5 text-sm font-bold text-[#5541f5] transition hover:bg-[#e5e0ff]">

                <iconify-icon icon="mdi:account-circle-outline" class="text-xl"></iconify-icon>
                My Profile
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-5 py-8 sm:px-8">

        <?php if ($not_found): ?>

            <!-- Tiket tidak ditemukan -->
            <section class="rounded-3xl bg-white p-10 text-center shadow-lg">
                <iconify-icon icon="mdi:ticket-off-outline" class="text-6xl text-[#5541f5]"></iconify-icon>

                <h1 class="mt-4 text-2xl font-extrabold">
                    Ticket Not Found
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    Tiket tidak ditemukan atau bukan milik akun ini.
                </p>

                <a href="tickets.php"
                    class="mt-6 inline-flex rounded-full bg-[#5541f5] px-7 py-3 text-sm font-bold text-white">
                    Back to My Tickets
                </a>
            </section>

        <?php elseif ($ticket_id > 0 && $ticket): ?>

            <!-- Detail satu tiket -->
            <?php
            $ticket_image = imagePath($ticket['img']);
            $ticket_price = (float) $ticket['concert_price'] + (float) $ticket['seat_price'];

            // Isi QR menggunakan data event dan kursi dari database.
            $qr_data = json_encode([
                'ticket_id' => (int) $ticket['id'],
                'token' => $ticket['qr_token'],
                'event' => $ticket['title'],
                'artist' => $ticket['artist'],
                'venue' => $ticket['venue'],
                'date' => $ticket['concert_date'],
                'seat' => $ticket['seat_number']
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $is_valid = strtolower($ticket['status']) === 'valid';
            ?>

            <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <a href="tickets.php" class="inline-flex items-center gap-2 text-sm font-semibold text-[#5541f5]">
                        <iconify-icon icon="mdi:arrow-left" class="text-xl"></iconify-icon>
                        Back to My Tickets
                    </a>

                    <h1 class="mt-3 text-3xl font-extrabold">
                        Ticket Details
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Your Eventify digital ticket
                    </p>
                </div>

                <button onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-full bg-[#5541f5] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#4234d6]">
                    <iconify-icon icon="mdi:printer-outline" class="text-xl"></iconify-icon>
                    Print Ticket
                </button>
            </div>

            <!-- Ticket design -->
            <section class="print-ticket mx-auto max-w-2xl overflow-hidden rounded-3xl bg-white shadow-xl">

                <!-- Event image -->
                <div class="relative h-56 bg-[#e9e5ff] sm:h-72">

                    <?php if ($ticket_image): ?>
                        <img src="<?= e($ticket_image) ?>" alt="<?= e($ticket['title']) ?>" class="h-full w-full object-cover">
                    <?php else: ?>
                        <div class="flex h-full items-center justify-center">
                            <iconify-icon icon="mdi:music" class="text-7xl text-[#5541f5]"></iconify-icon>
                        </div>
                    <?php endif; ?>

                    <div class="absolute inset-0 bg-gradient-to-t from-[#17183f]/80 via-transparent to-transparent"></div>

                    <div class="absolute bottom-5 left-6 right-6 text-white">
                        <p class="text-xs font-bold uppercase tracking-[0.25em]">
                            EVENTIFY E-TICKET
                        </p>

                        <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">
                            <?= e($ticket['title']) ?>
                        </h2>

                        <p class="mt-1 text-sm font-medium">
                            <?= e($ticket['artist']) ?>
                        </p>
                    </div>
                </div>

                <!-- Ticket information -->
                <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-[1fr_180px] sm:p-8">

                    <div>

                        <div class="mb-6 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                                    Ticket Status
                                </p>

                                <?php if ($is_valid): ?>
                                    <span
                                        class="mt-2 inline-flex rounded-full bg-green-50 px-4 py-1.5 text-xs font-bold text-green-700">
                                        <iconify-icon icon="mdi:check-circle" class="mr-1 text-base"></iconify-icon>
                                        Valid Ticket
                                    </span>
                                <?php else: ?>
                                    <span
                                        class="mt-2 inline-flex rounded-full bg-red-50 px-4 py-1.5 text-xs font-bold text-red-600">
                                        <?= e(ucfirst($ticket['status'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="text-right">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                                    Ticket ID
                                </p>

                                <p class="mt-2 text-lg font-extrabold">
                                    #<?= str_pad((string) $ticket['id'], 6, '0', STR_PAD_LEFT) ?>
                                </p>
                            </div>
                        </div>

                        <!-- Event information -->
                        <div class="grid grid-cols-2 gap-x-5 gap-y-6">

                            <div>
                                <p class="text-xs font-semibold text-gray-400">Event Date</p>
                                <p class="mt-1 font-bold">
                                    <?= e(formatTicketDate($ticket['concert_date'])) ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-gray-400">Event Time</p>
                                <p class="mt-1 font-bold">
                                    <?= e(formatTicketTime($ticket['concert_date'])) ?>
                                </p>
                            </div>

                            <div class="col-span-2">
                                <p class="text-xs font-semibold text-gray-400">Venue</p>
                                <p class="mt-1 font-bold">
                                    <?= e($ticket['venue']) ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-gray-400">Seat Number</p>
                                <p class="mt-1 text-2xl font-extrabold text-[#5541f5]">
                                    <?= e($ticket['seat_number']) ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-gray-400">Ticket Price</p>
                                <p class="mt-1 font-bold">
                                    Rp <?= number_format($ticket_price, 0, ',', '.') ?>
                                </p>
                            </div>

                        </div>

                        <div class="mt-6 border-t border-dashed border-gray-200 pt-4">
                            <p class="text-xs font-semibold text-gray-400">
                                Purchased At
                            </p>

                            <p class="mt-1 text-sm font-semibold">
                                <?= e(date('d M Y, H:i', strtotime($ticket['created_at']))) ?>
                            </p>
                        </div>

                    </div>

                    <!-- QR Code -->
                    <div
                        class="flex flex-col items-center justify-center border-t border-dashed border-gray-200 pt-6 sm:border-l sm:border-t-0 sm:pl-6 sm:pt-0">

                        <p class="text-xs font-extrabold uppercase tracking-widest text-[#5541f5]">
                            Scan Your Ticket
                        </p>

                        <div
                            class="mt-4 flex h-[180px] w-[180px] items-center justify-center rounded-2xl border border-[#e8e3fa] bg-white p-3">

                            <div id="qrcode"></div>

                        </div>

                        <p class="mt-4 text-center text-xs font-semibold text-gray-400">
                            Unique QR Code
                        </p>

                        <p class="mt-1 text-center text-[10px] text-gray-400">
                            One QR for each seat
                        </p>

                    </div>

                </div>

                <!-- Ticket footer -->
                <div class="ticket-cut border-t border-dashed border-[#ddd8ee] bg-[#f8f7ff] px-6 py-5 sm:px-8">

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-extrabold text-[#5541f5]">
                                EVENTIFY
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                Your ticket. Your experience.
                            </p>
                        </div>

                        <p class="text-xs font-semibold text-gray-400">
                            Ticket #<?= (int) $ticket['id'] ?>
                        </p>
                    </div>

                </div>
            </section>

            <!-- Generate QR Code berdasarkan data tiket. -->
            <script>
                const qrContent = <?= json_encode($qr_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

                new QRCode(document.getElementById("qrcode"), {
                    text: qrContent,
                    width: 150,
                    height: 150,
                    colorDark: "#17183f",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
            </script>

        <?php else: ?>

            <!-- Daftar seluruh tiket -->
            <div class="mb-7">
                <h1 class="text-3xl font-extrabold sm:text-4xl">
                    My Tickets
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    All your purchased event tickets in one place.
                </p>
            </div>

            <?php if (empty($all_tickets)): ?>

                <section class="rounded-3xl bg-white px-6 py-16 text-center shadow-lg">
                    <iconify-icon icon="mdi:ticket-outline" class="text-6xl text-[#5541f5]"></iconify-icon>

                    <h2 class="mt-4 text-xl font-extrabold">
                        No Tickets Yet
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Your purchased tickets will appear here.
                    </p>

                    <a href="event.php"
                        class="mt-6 inline-flex rounded-full bg-[#5541f5] px-7 py-3 text-sm font-bold text-white">
                        Explore Events
                    </a>
                </section>

            <?php else: ?>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                    <?php foreach ($all_tickets as $item):

                        $image = imagePath($item['img']);
                        $is_valid = strtolower($item['status']) === 'valid';
                        ?>

                        <a href="tickets.php?id=<?= (int) $item['id'] ?>"
                            class="group overflow-hidden rounded-3xl border border-[#ece8f6] bg-white shadow-md transition hover:-translate-y-1 hover:shadow-xl">

                            <div class="relative h-48 overflow-hidden bg-[#efedff]">

                                <?php if ($image): ?>
                                    <img src="<?= e($image) ?>" alt="<?= e($item['title']) ?>"
                                        class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                <?php else: ?>
                                    <div class="flex h-full items-center justify-center">
                                        <iconify-icon icon="mdi:music" class="text-6xl text-[#5541f5]"></iconify-icon>
                                    </div>
                                <?php endif; ?>

                                <span
                                    class="absolute right-4 top-4 rounded-full px-3 py-1.5 text-xs font-bold <?= $is_valid ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600' ?>">
                                    <?= e(ucfirst($item['status'])) ?>
                                </span>

                            </div>

                            <div class="p-5">

                                <div class="flex items-start justify-between gap-3">

                                    <div class="min-w-0">
                                        <h2 class="truncate text-xl font-extrabold">
                                            <?= e($item['title']) ?>
                                        </h2>

                                        <p class="mt-1 text-sm text-gray-500">
                                            <?= e($item['artist']) ?>
                                        </p>
                                    </div>

                                    <iconify-icon icon="mdi:ticket-confirmation"
                                        class="shrink-0 text-3xl text-[#5541f5]"></iconify-icon>

                                </div>

                                <div class="mt-5 grid grid-cols-2 gap-4 border-t border-dashed border-gray-200 pt-4">

                                    <div>
                                        <p class="text-xs text-gray-400">Date</p>
                                        <p class="mt-1 text-sm font-bold">
                                            <?= e(formatTicketDate($item['concert_date'])) ?>
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-400">Seat</p>
                                        <p class="mt-1 text-sm font-bold text-[#5541f5]">
                                            <?= e($item['seat_number']) ?>
                                        </p>
                                    </div>

                                </div>

                                <div class="mt-5 flex items-center justify-between border-t border-[#eeeaf7] pt-4">

                                    <span class="text-xs font-semibold text-gray-400">
                                        Ticket #<?= (int) $item['id'] ?>
                                    </span>

                                    <span class="inline-flex items-center gap-1 text-sm font-bold text-[#5541f5]">
                                        View Ticket
                                        <iconify-icon icon="mdi:arrow-right" class="text-lg"></iconify-icon>
                                    </span>

                                </div>

                            </div>
                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </main>

</body>

</html>

<?php mysqli_close($conn); ?>