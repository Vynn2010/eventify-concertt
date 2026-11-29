
<?php
// Memulai session dan koneksi database.
include_once "../../actions/auth/session_init.php";
require_once "../../config/database.php";

if (empty($_SESSION["user_id"])) {
    header("Location: loginpage_user.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = (int) $_SESSION["user_id"];
$e = fn($value) => htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");

function rupiah($value)
{
    return "Rp " . number_format((float) $value, 0, ",", ".");
}

function imagePath($path)
{
    if (empty($path)) return "";
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return "../../" . ltrim($path, "/");
}

// Mengambil event dan kursi yang dikirim dari seat selection.
$concert_id = (int) ($_POST["concert_id"] ?? 0);
$seat_ids = array_values(array_unique(array_filter(
    array_map("intval", (array) ($_POST["seat_ids"] ?? [])),
    fn($id) => $id > 0
)));

if ($concert_id <= 0 || empty($seat_ids)) {
    header("Location: event.php");
    exit;
}

// Mengambil data event.
$stmt = mysqli_prepare($conn, "
    SELECT c.*, g.genre_name
    FROM concerts c
    LEFT JOIN genres g ON g.id = c.genre_id
    WHERE c.id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "i", $concert_id);
mysqli_stmt_execute($stmt);
$concert = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$concert) {
    header("Location: event.php");
    exit;
}

// Mengambil data kursi yang dipilih.
$placeholders = implode(",", array_fill(0, count($seat_ids), "?"));

$sql = "
    SELECT s.id, s.seat_number, s.price, s.seat_status,
           COALESCE(cat.category_name, 'Umum') AS category_name
    FROM seats s
    LEFT JOIN categories cat ON cat.id = s.category_id
    WHERE s.concert_id = ? AND s.id IN ($placeholders)
    ORDER BY s.seat_number ASC
";

$stmt = mysqli_prepare($conn, $sql);
$params = array_merge([$concert_id], $seat_ids);
$types = str_repeat("i", count($params));
$bind = [$types];

foreach ($params as $key => $value) {
    $bind[] = &$params[$key];
}

call_user_func_array([$stmt, "bind_param"], $bind);
mysqli_stmt_execute($stmt);

$selected_seats = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Memeriksa apakah semua kursi masih tersedia.
if (count($selected_seats) !== count($seat_ids)) {
    header("Location: seat_selection.php?id=" . $concert_id);
    exit;
}

foreach ($selected_seats as $seat) {
    if (strcasecmp(trim($seat["seat_status"]), "Available") !== 0) {
        header("Location: seat_selection.php?id=" . $concert_id);
        exit;
    }
}

// Menghitung total harga dari harga event dan tambahan harga kursi.
$seat_count = count($selected_seats);
$base_total = (float) $concert["price"] * $seat_count;
$seat_extra_total = array_sum(array_column($selected_seats, "price"));
$total_price = $base_total + $seat_extra_total;

$payment_methods = [
    "bca" => "BCA Virtual Account",
    "mandiri" => "Mandiri Virtual Account",
    "dana" => "DANA",
    "qris" => "QRIS"
];

$payment_method = "";
$account_number = "";
$error = "";

// Memproses pembayaran dan menyimpan booking serta tiket.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["confirm_payment"])) {

    $payment_method = $_POST["payment_method"] ?? "";
    $account_number = trim($_POST["account_number"] ?? "");
    $payment_password = $_POST["payment_password"] ?? "";

    if (!isset($payment_methods[$payment_method])) {
        $error = "Pilih metode pembayaran terlebih dahulu.";
    } elseif (
        $payment_method !== "qris" &&
        !preg_match('/^[0-9]{8,16}$/', $account_number)
    ) {
        $error = "Nomor akun harus terdiri dari 8–16 digit angka.";
    } elseif (
        $payment_method !== "qris" &&
        $payment_password !== "123456"
    ) {
        $error = "Password pembayaran tidak valid.";
    } else {

        mysqli_begin_transaction($conn);

        try {
            // Mengunci data event agar harga tidak berubah saat transaksi.
            $event_stmt = mysqli_prepare(
                $conn,
                "SELECT id, price FROM concerts WHERE id = ? FOR UPDATE"
            );
            mysqli_stmt_bind_param($event_stmt, "i", $concert_id);
            mysqli_stmt_execute($event_stmt);
            $event_check = mysqli_fetch_assoc(mysqli_stmt_get_result($event_stmt));

            if (!$event_check) {
                throw new Exception("Event tidak ditemukan.");
            }

            // Mengunci kursi dan memeriksa ketersediaannya kembali.
            $seat_sql = "
                SELECT id, seat_number, price, seat_status
                FROM seats
                WHERE concert_id = ? AND id IN ($placeholders)
                ORDER BY id
                FOR UPDATE
            ";

            $seat_stmt = mysqli_prepare($conn, $seat_sql);
            $seat_params = array_merge([$concert_id], $seat_ids);
            $seat_types = str_repeat("i", count($seat_params));
            $seat_bind = [$seat_types];

            foreach ($seat_params as $key => $value) {
                $seat_bind[] = &$seat_params[$key];
            }

            call_user_func_array([$seat_stmt, "bind_param"], $seat_bind);
            mysqli_stmt_execute($seat_stmt);

            $locked_seats = mysqli_fetch_all(
                mysqli_stmt_get_result($seat_stmt),
                MYSQLI_ASSOC
            );

            if (count($locked_seats) !== count($seat_ids)) {
                throw new Exception("Data kursi tidak valid.");
            }

            foreach ($locked_seats as $seat) {
                if (strcasecmp(trim($seat["seat_status"]), "Available") !== 0) {
                    throw new Exception("Kursi " . $seat["seat_number"] . " sudah dipesan.");
                }
            }

            // Menghitung kembali total pembayaran dari database.
            $seat_extra_total = array_sum(array_column($locked_seats, "price"));
            $total_price = ((float) $event_check["price"] * count($locked_seats))
                + $seat_extra_total;

            // Menyimpan satu booking untuk seluruh kursi yang dibeli.
            $booking_stmt = mysqli_prepare($conn, "
                INSERT INTO bookings
                    (user_id, booking_date, seat_amount, total_amount,
                     booking_status, payment_method, paid_at)
                VALUES (?, NOW(), ?, ?, 'paid', ?, NOW())
            ");

            $seat_amount = count($locked_seats);
            $method_name = $payment_methods[$payment_method];

            mysqli_stmt_bind_param(
                $booking_stmt,
                "iids",
                $user_id,
                $seat_amount,
                $total_price,
                $method_name
            );

            mysqli_stmt_execute($booking_stmt);
            $booking_id = mysqli_insert_id($conn);

            // Memeriksa apakah tabel tickets memiliki kolom booking_id.
            $booking_column = mysqli_query(
                $conn,
                "SHOW COLUMNS FROM tickets LIKE 'booking_id'"
            );

            $has_booking_id = mysqli_num_rows($booking_column) > 0;

            // Memperbarui status kursi dan membuat satu tiket untuk setiap kursi.
            foreach ($locked_seats as $seat) {

                $seat_id = (int) $seat["id"];

                $update_stmt = mysqli_prepare($conn, "
                    UPDATE seats
                    SET seat_status = 'Not Available'
                    WHERE id = ? AND concert_id = ?
                    AND seat_status = 'Available'
                ");

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "ii",
                    $seat_id,
                    $concert_id
                );

                mysqli_stmt_execute($update_stmt);

                if (mysqli_stmt_affected_rows($update_stmt) !== 1) {
                    throw new Exception("Kursi baru saja dipesan pengguna lain.");
                }

                // Token unik untuk masing-masing QR tiket.
                $qr_token = bin2hex(random_bytes(32));

                if ($has_booking_id) {
                    $ticket_stmt = mysqli_prepare($conn, "
                        INSERT INTO tickets
                            (user_id, concert_id, seat_id, qr_token, booking_id, status)
                        VALUES (?, ?, ?, ?, ?, 'valid')
                    ");

                    mysqli_stmt_bind_param(
                        $ticket_stmt,
                        "iiisi",
                        $user_id,
                        $concert_id,
                        $seat_id,
                        $qr_token,
                        $booking_id
                    );
                } else {
                    $ticket_stmt = mysqli_prepare($conn, "
                        INSERT INTO tickets
                            (user_id, concert_id, seat_id, qr_token, status)
                        VALUES (?, ?, ?, ?, 'valid')
                    ");

                    mysqli_stmt_bind_param(
                        $ticket_stmt,
                        "iiis",
                        $user_id,
                        $concert_id,
                        $seat_id,
                        $qr_token
                    );
                }

                mysqli_stmt_execute($ticket_stmt);
            }

            // Menyelesaikan seluruh penyimpanan secara bersamaan.
            mysqli_commit($conn);

            header("Location: profile.php?booking=success");
            exit;

        } catch (Throwable $exception) {
            mysqli_rollback($conn);
            $error = $exception->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Eventify</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="../../style/design-system.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Outfit', sans-serif; }
        .payment-radio:checked + label {
            border-color: #5541f5;
            background: #f8f7ff;
        }
        .payment-radio:checked + label .radio-circle {
            border-color: #5541f5;
            background: #5541f5;
            box-shadow: inset 0 0 0 3px white;
        }
        .payment-fields { display: none; }
        .payment-fields.active { display: block; }
    </style>
</head>

<body class="min-h-screen bg-[#f8f7ff] text-[#17183f] antialiased">

<?php include "../../components/web_part/header.php"; ?>

<main class="mx-auto max-w-6xl px-5 py-8 sm:px-8 sm:py-10">

    <a href="seat_selection.php?id=<?= $concert_id ?>"
        class="mb-6 inline-flex text-sm font-semibold text-[#5541f5]">
        ← Back
    </a>

    <h1 class="mb-7 text-2xl font-extrabold">Pembayaran</h1>

    <form method="POST" action="payment.php" id="paymentForm">
        <input type="hidden" name="concert_id" value="<?= $concert_id ?>">

        <?php foreach ($seat_ids as $seat_id): ?>
            <input type="hidden" name="seat_ids[]" value="<?= (int) $seat_id ?>">
        <?php endforeach; ?>

        <div class="grid grid-cols-1 items-start gap-7 lg:grid-cols-[1fr_320px]">

            <div class="space-y-6">

                <!-- Informasi event yang dibeli. -->
                <section class="flex gap-4 bg-white p-4 shadow-sm">
                    <div class="h-24 w-28 shrink-0 overflow-hidden rounded-lg bg-[#efedff]">
                        <?php if (!empty($concert["img"])): ?>
                            <img src="<?= $e(imagePath($concert["img"])) ?>"
                                class="h-full w-full object-cover" alt="<?= $e($concert["title"]) ?>">
                        <?php endif; ?>
                    </div>

                    <div class="min-w-0 flex-1">
                        <span class="rounded bg-[#efedff] px-2 py-1 text-xs font-semibold text-[#5541f5]">
                            <?= $e($concert["genre_name"] ?? "Event") ?>
                        </span>

                        <h2 class="mt-2 text-base font-bold"><?= $e($concert["title"]) ?></h2>
                        <p class="text-sm text-[#77758d]"><?= $e($concert["artist"]) ?></p>
                        <p class="mt-1 text-xs text-[#77758d]">
                            <?= $e($concert["venue"]) ?> · <?= date("d M Y", strtotime($concert["concert_date"])) ?>
                        </p>
                    </div>
                </section>

                <!-- Pilihan metode pembayaran. -->
                <section class="bg-white p-5 shadow-sm">
                    <h2 class="font-bold">Metode Pembayaran</h2>

                    <div class="mt-4 space-y-2">
                        <?php foreach ($payment_methods as $value => $label): ?>
                            <div>
                                <input type="radio" name="payment_method"
                                    id="method_<?= $e($value) ?>" value="<?= $e($value) ?>"
                                    class="payment-radio peer sr-only"
                                    <?= $payment_method === $value ? "checked" : "" ?> required>

                                <label for="method_<?= $e($value) ?>"
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-[#e5e1ec] p-3 transition hover:border-[#5541f5]">
                                    <span class="radio-circle h-4 w-4 rounded-full border border-[#c9c4d6]"></span>
                                    <span class="text-sm font-bold"><?= $e($label) ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Input akun hanya muncul untuk BCA, Mandiri, dan DANA. -->
                <section id="accountFields" class="payment-fields bg-white p-5 shadow-sm">
                    <h2 class="font-bold">Informasi Pembayaran</h2>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label for="account_number" class="mb-2 block text-sm font-semibold">
                                Nomor Akun
                            </label>
                            <input type="text" id="account_number" name="account_number"
                                value="<?= $e($account_number) ?>"
                                maxlength="16" inputmode="numeric" autocomplete="off"
                                placeholder="Masukkan nomor akun"
                                class="w-full rounded-lg border border-[#dedbea] px-4 py-3 text-sm outline-none focus:border-[#5541f5]">
                        </div>

                        <div>
                            <label for="payment_password" class="mb-2 block text-sm font-semibold">
                                Password Pembayaran
                            </label>
                            <input type="password" id="payment_password" name="payment_password"
                                autocomplete="new-password" placeholder="Masukkan password"
                                class="w-full rounded-lg border border-[#dedbea] px-4 py-3 text-sm outline-none focus:border-[#5541f5]">
                        </div>
                    </div>
                </section>

                <?php if ($error !== ""): ?>
                    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
                        <?= $e($error) ?>
                    </div>
                <?php endif; ?>

            </div>

            <!-- Ringkasan harga pembayaran. -->
            <aside class="h-fit rounded-xl bg-gradient-to-br from-[#4169ff] to-[#6942f5] p-5 text-white shadow-lg">
                <h2 class="text-center font-bold">Detail Price</h2>

                <div class="mt-6 space-y-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-white/75">Harga event × <?= $seat_count ?></span>
                        <span><?= rupiah($base_total) ?></span>
                    </div>

                    <div class="flex justify-between gap-3">
                        <span class="text-white/75">Tambahan kursi</span>
                        <span><?= rupiah($seat_extra_total) ?></span>
                    </div>

                    <div class="border-t border-white/30 pt-4">
                        <p class="mb-2 text-white/75">Tempat duduk</p>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($selected_seats as $seat): ?>
                                <span class="rounded-md bg-white/15 px-2 py-1 text-xs font-semibold">
                                    <?= $e($seat["seat_number"]) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="flex justify-between border-t border-white/30 pt-4">
                        <span class="font-bold">Total</span>
                        <span class="text-lg font-extrabold"><?= rupiah($total_price) ?></span>
                    </div>
                </div>

                <button type="submit" name="confirm_payment" value="1"
                    class="mt-6 w-full rounded-lg bg-white px-5 py-3 font-bold text-[#5541f5] transition hover:bg-[#efedff]">
                    Confirm Pay
                </button>
            </aside>

        </div>
    </form>
</main>

<?php include "../../components/web_part/footer.php"; ?>

<script>
// Mengatur input pembayaran berdasarkan metode yang dipilih.
const methods = document.querySelectorAll('input[name="payment_method"]');
const fields = document.getElementById("accountFields");
const account = document.getElementById("account_number");
const password = document.getElementById("payment_password");

function updatePaymentFields() {
    const selected = document.querySelector('input[name="payment_method"]:checked');
    const needsAccount = selected && selected.value !== "qris";

    fields.classList.toggle("active", !!needsAccount);
    account.required = !!needsAccount;
    password.required = !!needsAccount;
}

methods.forEach(method => method.addEventListener("change", updatePaymentFields));
updatePaymentFields();
</script>

</body>
</html>

<?php mysqli_close($conn); ?>
