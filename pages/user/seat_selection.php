<?php
include_once "../../actions/auth/session_init.php";
require_once "../../config/database.php";

if (empty($_SESSION["user_id"])) {
    header("Location: loginpage_user.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$e = fn($value) => htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");

function rupiah($value)
{
    return "Rp " . number_format((float) $value, 0, ",", ".");
}

$id = (int) ($_GET["id"] ?? 0);

if ($id <= 0) {
    header("Location: event.php");
    exit;
}

/* EVENT */
$stmt = mysqli_prepare($conn, "
    SELECT
        c.*,
        g.genre_name
    FROM concerts c
    LEFT JOIN genres g ON c.genre_id = g.id
    WHERE c.id = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$concert = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$concert) {
    header("Location: event.php");
    exit;
}

/* SEATS */
$stmt = mysqli_prepare($conn, "
    SELECT
        s.id,
        s.seat_number,
        s.seat_status,
        c.category_name
    FROM seats s
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE s.concert_id = ?
    ORDER BY s.seat_number ASC
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$seats = [];
$rows = [];

while ($seat = mysqli_fetch_assoc($result)) {
    $seats[] = $seat;

    preg_match('/^([A-Za-z]+)/', $seat["seat_number"], $matches);

    $row_name = strtoupper($matches[1] ?? "OTHER");

    $rows[$row_name][] = $seat;
}

uksort($rows, function ($a, $b) {
    return strnatcasecmp($a, $b);
});

$price = (float) $concert["price"];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Select Seat - <?= $e($concert["title"]) ?></title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="stylesheet" href="../../style/design-system.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .seat-input:checked+.seat-label {
            background: #5541f5;
            color: white;
            border-color: #5541f5;
        }

        .seat-input:disabled+.seat-label {
            background: #e5e4eb;
            color: #aaa8b5;
            border-color: #e5e4eb;
            cursor: not-allowed;
        }

        .seat-label {
            transition: 0.2s ease;
        }
    </style>
</head>

<body class="min-h-screen bg-[#f8f7ff] text-[#17183f] antialiased">

    <?php include "../../components/web_part/header.php"; ?>

    <main class="mx-auto max-w-6xl px-5 py-8 sm:px-8 sm:py-10">

        <a href="transaction.php?id=<?= (int) $concert["id"] ?>"
            class="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-[#5541f5] transition hover:gap-3">
            ← Back to Event
        </a>

        <div class="mb-7">
            <p class="text-sm font-semibold text-[#5541f5]">
                <?= $e($concert["genre_name"] ?? "Event") ?>
            </p>

            <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">
                Select Your Seat
            </h1>

            <p class="mt-2 text-sm text-[#77758d]">
                <?= $e($concert["title"]) ?> · <?= $e($concert["artist"]) ?>
            </p>
        </div>

        <form action="payment.php" method="POST" id="seatForm">

            <input type="hidden" name="concert_id" value="<?= (int) $concert["id"] ?>">

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_320px]">

                <!-- SEAT AREA -->
                <section class="rounded-2xl border border-[#e8e5f2] bg-white p-5 shadow-sm sm:p-7">

                    <h2 class="text-lg font-bold">
                        Choose Your Seat
                    </h2>

                    <!-- STAGE -->
                    <div class="mx-auto mb-10 mt-8 max-w-xl">

                        <div
                            class="rounded-t-[50%] border-t-4 border-[#5541f5] bg-gradient-to-b from-[#efedff] to-white py-5 text-center">
                            <span class="text-sm font-bold tracking-[0.3em] text-[#5541f5]">
                                STAGE
                            </span>
                        </div>

                        <div class="mx-auto h-px max-w-[80%] bg-[#e4e0f5]"></div>

                    </div>

                    <!-- LEGEND -->
                    <div class="mb-8 flex flex-wrap justify-center gap-5 text-xs font-medium text-[#77758d]">

                        <div class="flex items-center gap-2">
                            <span class="h-4 w-4 rounded border border-[#d7d2e8] bg-white"></span>
                            Available
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="h-4 w-4 rounded border border-[#5541f5] bg-[#5541f5]"></span>
                            Selected
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="h-4 w-4 rounded border border-[#e5e4eb] bg-[#e5e4eb]"></span>
                            Unavailable
                        </div>

                    </div>

                    <!-- SEATS FROM DATABASE -->
                    <?php if (empty($seats)): ?>

                        <div class="rounded-xl bg-[#f8f7ff] px-5 py-10 text-center">
                            <p class="font-semibold text-[#77758d]">
                                No seats available for this event.
                            </p>
                        </div>

                    <?php else: ?>

                        <div class="space-y-7 overflow-x-auto">

                            <?php foreach ($rows as $row_name => $row_seats): ?>

                                <div class="min-w-fit">

                                    <div class="mb-3 text-center text-xs font-bold tracking-widest text-[#9996aa]">
                                        ROW <?= $e($row_name) ?>
                                    </div>

                                    <div class="flex justify-center gap-2 sm:gap-3">

                                        <?php foreach ($row_seats as $seat): ?>

                                            <?php
                                            $status = strtolower(trim($seat["seat_status"] ?? ""));
                                            $available = in_array($status, ["available", "tersedia"], true);
                                            $seat_id = (int) $seat["id"];
                                            ?>

                                            <div class="flex flex-col items-center gap-1">

                                                <input type="checkbox" class="seat-input peer sr-only" id="seat_<?= $seat_id ?>"
                                                    name="seat_ids[]" value="<?= $seat_id ?>"
                                                    data-seat="<?= $e($seat["seat_number"]) ?>" <?= $available ? "" : "disabled" ?>>

                                                <label for="seat_<?= $seat_id ?>"
                                                    class="seat-label flex h-9 min-w-9 cursor-pointer items-center justify-center rounded-lg border border-[#d7d2e8] bg-white px-2 text-xs font-bold text-[#5541f5] hover:border-[#5541f5] sm:h-10 sm:min-w-10"
                                                    title="<?= $e($seat["category_name"] ?? "Seat") ?> - <?= $available ? "Available" : "Unavailable" ?>">
                                                    <?= $e($seat["seat_number"]) ?>
                                                </label>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- ORDER SUMMARY -->
                <aside class="h-fit rounded-2xl border border-[#e8e5f2] bg-white p-5 shadow-sm sm:p-6">

                    <h2 class="text-lg font-bold">
                        Order Summary
                    </h2>

                    <div class="mt-5 border-b border-[#eeeaf8] pb-5">

                        <p class="text-sm font-semibold">
                            <?= $e($concert["title"]) ?>
                        </p>

                        <p class="mt-1 text-xs text-[#9996aa]">
                            <?= $e($concert["artist"]) ?>
                        </p>

                    </div>

                    <div class="mt-5 space-y-4 text-sm">

                        <div class="flex justify-between gap-3">
                            <span class="text-[#77758d]">Ticket Price</span>
                            <span class="font-semibold" id="ticketPrice">
                                <?= rupiah($price) ?>
                            </span>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span class="text-[#77758d]">Selected Seats</span>
                            <span class="font-semibold" id="seatCount">0</span>
                        </div>

                        <div>
                            <p class="mb-2 text-[#77758d]">
                                Seat Number
                            </p>

                            <div id="selectedSeats"
                                class="min-h-8 rounded-lg bg-[#f8f7ff] p-3 text-xs font-semibold text-[#5541f5]">
                                No seat selected
                            </div>
                        </div>

                    </div>

                    <div class="mt-5 border-t border-[#eeeaf8] pt-5">

                        <div class="flex items-center justify-between gap-3">
                            <span class="font-bold">Total Price</span>

                            <span id="totalPrice" class="text-lg font-extrabold text-[#5541f5]">
                                <?= rupiah(0) ?>
                            </span>
                        </div>

                    </div>

                    <button type="submit" id="confirmButton" disabled
                        class="mt-6 w-full rounded-xl bg-[#5541f5] px-5 py-3.5 text-sm font-bold text-white transition hover:bg-[#4234d6] disabled:cursor-not-allowed disabled:bg-[#c9c5dc]">
                        Confirm Selection →
                    </button>

                    <p class="mt-3 text-center text-xs text-[#9996aa]">
                        Select at least one available seat.
                    </p>

                </aside>

            </div>

        </form>

    </main>

    <?php include "../../components/web_part/footer.php"; ?>

    <script>
        const ticketPrice = <?= json_encode($price) ?>;

        const seatInputs = document.querySelectorAll(".seat-input:not(:disabled)");
        const seatCount = document.getElementById("seatCount");
        const selectedSeats = document.getElementById("selectedSeats");
        const totalPrice = document.getElementById("totalPrice");
        const confirmButton = document.getElementById("confirmButton");
        const seatForm = document.getElementById("seatForm");

        function formatRupiah(value) {
            return "Rp " + new Intl.NumberFormat("id-ID").format(value);
        }

        function updateSummary() {
            const selected = Array.from(seatInputs).filter(input => input.checked);

            const count = selected.length;
            const total = count * ticketPrice;

            seatCount.textContent = count;
            totalPrice.textContent = formatRupiah(total);

            if (count > 0) {
                selectedSeats.textContent = selected
                    .map(input => input.dataset.seat)
                    .join(", ");
            } else {
                selectedSeats.textContent = "No seat selected";
            }

            confirmButton.disabled = count === 0;
        }

        seatInputs.forEach(input => {
            input.addEventListener("change", updateSummary);
        });

        seatForm.addEventListener("submit", function (event) {
            const selected = Array.from(seatInputs).filter(input => input.checked);

            if (selected.length === 0) {
                event.preventDefault();
                alert("Please select at least one seat.");
            }
        });

        updateSummary();
    </script>

</body>

</html>

<?php mysqli_close($conn); ?>