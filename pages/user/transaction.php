<?php
include_once "../../actions/auth/session_init.php";
require_once "../../config/database.php";

if (empty($_SESSION["user_id"])) {
    header("Location: loginpage_user.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$e = fn($value) => htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");

function imagePath($path)
{
    if (empty($path)) {
        return "";
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return "../../" . ltrim($path, "/");
}

function rupiah($value)
{
    return "Rp " . number_format((float) $value, 0, ",", ".");
}

$id = (int) ($_GET["id"] ?? 0);

if ($id <= 0) {
    header("Location: event.php");
    exit;
}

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

$image = imagePath($concert["img"] ?? "");

$concert_date = !empty($concert["concert_date"])
    ? date("d M Y", strtotime($concert["concert_date"]))
    : "-";
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $e($concert["title"]) ?> - Eventify</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="stylesheet" href="../../style/design-system.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>

<body class="min-h-screen bg-[#f8f7ff] text-[#17183f] antialiased">

    <?php include "../../components/web_part/header.php"; ?>

    <main class="mx-auto max-w-6xl px-5 py-8 sm:px-8 sm:py-10">

        <a href="event.php"
            class="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-[#5541f5] transition hover:gap-3">
            ← Back to Events
        </a>

        <div class="mx-auto max-w-5xl">

            <section class="overflow-hidden rounded-2xl border border-[#e8e5f2] bg-white shadow-sm">

                <div class="grid grid-cols-1 gap-5 p-4 sm:grid-cols-[260px_1fr] sm:gap-7 sm:p-6">

                    <div class="overflow-hidden rounded-xl bg-[#efedff]">

                        <?php if (!empty($image)): ?>

                            <img src="<?= $e($image) ?>" alt="<?= $e($concert["title"]) ?>"
                                class="h-full min-h-[240px] max-h-[340px] w-full object-cover">

                        <?php else: ?>

                            <div class="flex min-h-[240px] items-center justify-center text-sm text-[#77758d]">
                                No Image Available
                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="flex flex-col justify-center">

                        <span
                            class="mb-3 w-fit rounded-full bg-[#efedff] px-3 py-1 text-xs font-semibold text-[#5541f5]">
                            <?= $e($concert["genre_name"] ?? "Event") ?>
                        </span>

                        <h1 class="text-2xl font-extrabold leading-tight sm:text-3xl">
                            <?= $e($concert["title"]) ?>
                        </h1>

                        <p class="mt-2 text-base font-medium text-[#77758d]">
                            <?= $e($concert["artist"]) ?>
                        </p>

                        <div class="mt-6 space-y-3 text-sm text-[#66647c]">

                            <div class="flex items-center gap-3">
                                <span class="text-lg text-[#5541f5]">◷</span>
                                <span><?= $e($concert_date) ?></span>
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="text-lg text-[#5541f5]">⌖</span>
                                <span><?= $e($concert["venue"]) ?></span>
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="text-lg text-[#5541f5]">◇</span>
                                <span><?= rupiah($concert["price"]) ?> / ticket</span>
                            </div>

                        </div>

                        <a href="seat_selection.php?id=<?= (int) $concert["id"] ?>"
                            class="mt-7 inline-flex w-full items-center justify-center rounded-xl bg-[#5541f5] px-8 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#4234d6] sm:w-fit">
                            Beli Ticket
                        </a>

                    </div>

                </div>

            </section>

            <section class="mt-6 rounded-2xl border border-[#e8e5f2] bg-white p-5 shadow-sm sm:p-7">

                <h2 class="text-xl font-bold">
                    About This Event
                </h2>

                <p class="mt-1 whitespace-pre-line text-sm leading-7 text-[#77758d] text-sm md:text-[18 px] ">
                    <?= $e($concert["concert_description"] ?? "Belum ada deskripsi untuk event ini.") ?>
                </p>

            </section>

            <section class="mt-6 rounded-2xl border border-[#e8e5f2] bg-white p-5 shadow-sm sm:p-7">

                <h2 class="text-xl font-bold">
                    Event Information
                </h2>

                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-[#9996aa]">
                            Artist
                        </p>
                        <p class="mt-1 font-semibold">
                            <?= $e($concert["artist"]) ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-[#9996aa]">
                            Genre
                        </p>
                        <p class="mt-1 font-semibold">
                            <?= $e($concert["genre_name"] ?? "-") ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-[#9996aa]">
                            Date
                        </p>
                        <p class="mt-1 font-semibold">
                            <?= $e($concert_date) ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-[#9996aa]">
                            Venue
                        </p>
                        <p class="mt-1 font-semibold">
                            <?= $e($concert["venue"]) ?>
                        </p>
                    </div>

                </div>

                <div class="mt-6 border-t border-[#eeeaf8] pt-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-[#9996aa]">
                        Ticket Price
                    </p>

                    <p class="mt-1 text-2xl font-extrabold text-[#5541f5]">
                        <?= rupiah($concert["price"]) ?>
                    </p>
                </div>

            </section>

            <div class="mt-7 flex justify-end">

                <a href="seat_selection.php?id=<?= (int) $concert["id"] ?>"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-gradient-to-r from-[#4169ff] to-[#5541f5] px-10 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#5541f5]/20 transition hover:-translate-y-0.5 sm:w-fit">
                    Choose Your Seat →
                </a>

            </div>

        </div>

    </main>

    <?php include "../../components/web_part/footer.php"; ?>

</body>

</html>

<?php mysqli_close($conn); ?>