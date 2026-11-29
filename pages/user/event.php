<?php
include_once "../../actions/auth/session_init.php";
require_once "../../config/database.php";

$hide_auth = false;

$e = fn($value) => htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");

function eventImage($path)
{
    if (empty($path)) {
        return "../../assets/img/slider1.jpg";
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return "../../" . ltrim($path, "/");
}

function eventPrice($price)
{
    return "Rp " . number_format((float) $price, 0, ",", ".");
}

function eventDate($date)
{
    return date("d M Y", strtotime($date));
}

// CATEGORY IMAGES

$category_images = [
    "drama" => "../../assets/img/drama-category.jpg",
    "art" => "../../assets/img/art-category.jpg",
    "classical" => "../../assets/img/classical-category.jpg",
    "sport" => "../../assets/img/sport-category.jpg",
    "hiphop" => "../../assets/img/hiphop-category.jpg",
    "music" => "../../assets/img/music-category.jpg",
    "festival" => "../../assets/img/Fest-category.jpg"
];

function getCategoryImage($genre_name, $category_images)
{
    $genre = strtolower(trim($genre_name));

    foreach ($category_images as $keyword => $image) {
        if (strpos($genre, $keyword) !== false) {
            return $image;
        }
    }

    return "../../assets/img/music-category.jpg";
}

// BANNER SLIDER

$slider_images = [
    "../../assets/img/event_slider1.jpg",
    "../../assets/img/event_slider2.jpg",
    "../../assets/img/event_slider3.jpg",
    "../../assets/img/event_slider4.jpg"
];

// POPULAR CATEGORIES

$genres = [];

$result_genres = mysqli_query(
    $conn,
    "SELECT id, genre_name FROM genres ORDER BY genre_name ASC"
);

if ($result_genres) {
    while ($row = mysqli_fetch_assoc($result_genres)) {
        $genres[] = $row;
    }
}

// HOT EVENTS

$sql_hots = "
    SELECT c.*, g.genre_name
    FROM concerts c
    INNER JOIN genres g ON c.genre_id = g.id
    WHERE c.concert_date >= CURDATE()
    ORDER BY c.concert_date ASC
    LIMIT 4
";

$result_hots = mysqli_query($conn, $sql_hots);

$hot_events = $result_hots
    ? mysqli_fetch_all($result_hots, MYSQLI_ASSOC)
    : [];

// RECOMMENDATION

$sql_recommend = "
    SELECT c.*, g.genre_name
    FROM concerts c
    INNER JOIN genres g ON c.genre_id = g.id
    WHERE c.concert_date >= CURDATE()
    ORDER BY RAND()
    LIMIT 4
";

$result_recommend = mysqli_query($conn, $sql_recommend);

$recommend_events = $result_recommend
    ? mysqli_fetch_all($result_recommend, MYSQLI_ASSOC)
    : [];

// FAVORITE EVENTS

$sql_favorite = "
    SELECT c.*, g.genre_name,
           (
               SELECT COUNT(DISTINCT t.user_id)
               FROM tickets t
               WHERE t.concert_id = c.id
                 AND t.status = 'valid'
           ) AS favorite_count
    FROM concerts c
    INNER JOIN genres g ON c.genre_id = g.id
    WHERE c.concert_date >= CURDATE()
    ORDER BY favorite_count DESC, c.concert_date ASC
    LIMIT 4
";

$result_favorite = mysqli_query($conn, $sql_favorite);

$favorite_events = $result_favorite
    ? mysqli_fetch_all($result_favorite, MYSQLI_ASSOC)
    : [];

// FEATURED EVENT

$sql_featured = "
    SELECT c.*, g.genre_name
    FROM concerts c
    INNER JOIN genres g ON c.genre_id = g.id
    WHERE c.concert_date >= CURDATE()
    ORDER BY c.concert_date ASC
    LIMIT 1
";

$result_featured = mysqli_query($conn, $sql_featured);

$featured_event = $result_featured
    ? mysqli_fetch_assoc($result_featured)
    : null;

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Eventify - Events</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="stylesheet" href="../../style/design-system.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

</head>

<body class="m-0 bg-[#fffaff] font-['Outfit'] text-[#17183f]">

    <?php include "../../components/web_part/header.php"; ?>

    <main class="mx-auto max-w-[1500px] px-3 pb-8 sm:px-5 lg:px-[35px] lg:pb-12">

        <!-- BANNER -->

        <section
            class="relative mt-3 h-[175px] overflow-hidden rounded-[10px] bg-[#e9e4ff] sm:mt-[22px] sm:h-[260px] sm:rounded-[17px] lg:h-[340px]">

            <?php foreach ($slider_images as $index => $image): ?>

                <div
                    class="banner-slide absolute inset-0 transition-all duration-700 <?= $index === 0 ? 'visible opacity-100' : 'invisible opacity-0' ?>">

                    <img src="<?= $e($image) ?>" alt="Event Banner <?= $index + 1 ?>" class="h-full w-full object-cover">

                </div>

            <?php endforeach; ?>

            <div
                class="absolute left-0 top-0 z-[2] flex h-full w-[60%] flex-col justify-center bg-gradient-to-r from-white via-white/90 to-transparent p-[15px] sm:w-[55%] sm:p-8 lg:w-[48%] lg:p-10">

                <h1 class="text-[20px] font-extrabold leading-tight sm:text-[28px] lg:text-[43px]">

                    Find Your Next

                    <span class="block text-[#5541f5]">
                        Unforgettable Event
                    </span>

                </h1>

                <p class="mt-2 max-w-[390px] text-[20px] leading-snug text-[#77758d] sm:mt-4 sm:leading-relaxed">

                    From electrifying concerts to inspiring festivals and exciting experiences, find the event that
                    matches your vibe.

                </p>

            </div>

            <div class="absolute bottom-3 left-0 right-0 z-[5] flex justify-center gap-2 sm:bottom-[17px]">

                <?php foreach ($slider_images as $index => $image): ?>

                    <button type="button"
                        class="banner-dot h-[9px] rounded-full bg-white/60 transition-all duration-300 <?= $index === 0 ? 'w-[25px] !bg-white' : 'w-[9px]' ?>"
                        data-slide="<?= $index ?>" aria-label="Slide <?= $index + 1 ?>"></button>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- POPULAR CATEGORIES -->

        <section class="mt-5 sm:mt-8">

            <h2 class="text-[20px] font-extrabold leading-tight sm:text-[25px]">
                Popular Categories
            </h2>

            <div class="mt-3 grid grid-cols-5 gap-[7px] sm:mt-[17px] sm:gap-3 lg:gap-[15px]">

                <?php foreach ($genres as $genre): ?>

                    <?php
                    $category_image = getCategoryImage(
                        $genre["genre_name"],
                        $category_images
                    );

                    $category_link = "index.php?genre_id=" .
                        (int) $genre["id"] . "#categories";
                    ?>

                    <a href="<?= $e($category_link) ?>"
                        class="group relative h-[58px] overflow-hidden rounded-lg bg-[#e9e5ff] shadow-sm sm:h-[110px] sm:rounded-xl lg:h-[155px] lg:rounded-[15px]">

                        <img src="<?= $e($category_image) ?>" alt="<?= $e($genre["genre_name"]) ?>" loading="lazy"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-110">

                        <div class="absolute inset-0 bg-gradient-to-t from-[#0c0a23]/85 to-transparent"></div>

                        <span
                            class="absolute bottom-1 left-1 right-1 text-[20px] font-extrabold leading-tight text-white [overflow-wrap:anywhere] sm:bottom-2 sm:left-2 lg:bottom-[13px] lg:left-[13px]">

                            <?= $e($genre["genre_name"]) ?>

                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- HOTS -->

        <section class="mt-5 sm:mt-8">

            <div class="flex items-center justify-between">

                <h2 class="flex items-center gap-2 text-[20px] font-extrabold sm:text-[25px]">
                    🔥 Hots
                </h2>

                <a href="index.php" class="text-[20px] font-bold text-[#5541f5]">
                    See All
                </a>

            </div>

            <?php if ($hot_events): ?>

                <div class="mt-3 grid grid-cols-4 gap-[6px] sm:mt-[17px] sm:gap-3 lg:gap-[18px]">

                    <?php foreach ($hot_events as $event): ?>

                        <a href="transaction.php?id=<?= (int) $event["id"] ?>"
                            class="min-w-0 overflow-hidden rounded-xl border border-[#eee9f6] bg-white text-inherit shadow-sm transition hover:-translate-y-1 hover:shadow-lg sm:rounded-[15px]">

                            <div class="h-[82px] overflow-hidden bg-[#ece9ff] sm:h-[145px] lg:h-[180px]">

                                <img src="<?= $e(eventImage($event["img"])) ?>" alt="<?= $e($event["title"]) ?>" loading="lazy"
                                    class="h-full w-full object-cover transition duration-300 hover:scale-105">

                            </div>

                            <div class="p-[6px] sm:p-3">

                                <h3 class="line-clamp-2 min-h-[48px] text-[20px] font-extrabold leading-tight">
                                    <?= $e($event["title"]) ?>
                                </h3>

                                <p class="mt-1 text-[20px] text-[#77758d]">
                                    <?= $e($event["artist"]) ?>
                                </p>

                                <p class="mt-2 text-[20px] text-[#85849a]">
                                    📅 <?= eventDate($event["concert_date"]) ?>
                                </p>

                                <p class="mt-1 text-[20px] text-[#85849a]">
                                    📍 <?= $e($event["venue"]) ?>
                                </p>

                                <div class="mt-2 flex flex-wrap items-center justify-between gap-1">

                                    <span class="text-[20px] font-extrabold text-[#5541f5]">
                                        <?= eventPrice($event["price"]) ?>
                                    </span>

                                    <span class="rounded-full bg-[#ff4ca0] px-2 py-1 text-[16px] font-bold text-white">
                                        View Event
                                    </span>

                                </div>

                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div
                    class="mt-3 rounded-[15px] border border-[#eee9f6] bg-white p-6 text-center text-[20px] text-[#85849a]">
                    Belum ada event mendatang.
                </div>

            <?php endif; ?>

        </section>

        <!-- RECOMMENDATION -->

        <section class="mt-5 sm:mt-8">

            <div class="flex items-center justify-between">

                <div>

                    <h2 class="text-[20px] font-extrabold sm:text-[25px]">
                        ⭐ Recommendation
                    </h2>

                    <p class="mt-1 text-[20px] text-[#85849a]">
                        Top Picks for You
                    </p>

                </div>

                <a href="index.php" class="text-[20px] font-bold text-[#5541f5]">
                    See All
                </a>

            </div>

            <?php if ($recommend_events): ?>

                <div class="mt-3 grid grid-cols-4 gap-[6px] sm:mt-[17px] sm:gap-3 lg:gap-[18px]">

                    <?php foreach ($recommend_events as $event): ?>

                        <a href="transaction.php?id=<?= (int) $event["id"] ?>"
                            class="min-w-0 overflow-hidden rounded-xl border border-[#eee9f6] bg-white text-inherit shadow-sm transition hover:-translate-y-1 hover:shadow-lg sm:rounded-[15px]">

                            <div class="h-[82px] overflow-hidden bg-[#ece9ff] sm:h-[145px] lg:h-[180px]">

                                <img src="<?= $e(eventImage($event["img"])) ?>" alt="<?= $e($event["title"]) ?>" loading="lazy"
                                    class="h-full w-full object-cover transition duration-300 hover:scale-105">

                            </div>

                            <div class="p-[6px] sm:p-3">

                                <h3 class="line-clamp-2 min-h-[48px] text-[20px] font-extrabold leading-tight">
                                    <?= $e($event["title"]) ?>
                                </h3>

                                <p class="mt-1 text-[20px] text-[#77758d]">
                                    <?= $e($event["artist"]) ?>
                                </p>

                                <p class="mt-2 text-[20px] text-[#85849a]">
                                    📅 <?= eventDate($event["concert_date"]) ?>
                                </p>

                                <p class="mt-1 text-[20px] text-[#85849a]">
                                    📍 <?= $e($event["venue"]) ?>
                                </p>

                                <div class="mt-2 flex flex-wrap items-center justify-between gap-1">

                                    <span class="text-[20px] font-extrabold text-[#5541f5]">
                                        <?= eventPrice($event["price"]) ?>
                                    </span>

                                    <span class="rounded-full bg-[#ff4ca0] px-2 py-1 text-[16px] font-bold text-white">
                                        View Event
                                    </span>

                                </div>

                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div
                    class="mt-3 rounded-[15px] border border-[#eee9f6] bg-white p-6 text-center text-[20px] text-[#85849a]">
                    Belum ada rekomendasi event.
                </div>

            <?php endif; ?>

        </section>

        <!-- FAVORITE -->

        <section class="mt-5 sm:mt-8">

            <div class="flex items-center justify-between">

                <div>

                    <h2 class="text-[20px] font-extrabold sm:text-[25px]">
                        ❤️ Favorite
                    </h2>

                    <p class="mt-1 text-[20px] text-[#85849a]">
                        Most loved by Eventify users
                    </p>

                </div>

                <a href="index.php" class="text-[20px] font-bold text-[#5541f5]">
                    See All
                </a>

            </div>

            <?php if ($favorite_events): ?>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:mt-[17px] sm:grid-cols-4 sm:gap-3 lg:gap-[18px]">

                    <?php foreach ($favorite_events as $event): ?>

                        <a href="transaction.php?id=<?= (int) $event["id"] ?>"
                            class="min-w-0 overflow-hidden rounded-xl border border-[#eee9f6] bg-white text-inherit shadow-sm transition hover:-translate-y-1 hover:shadow-lg sm:rounded-[15px]">

                            <div class="h-[110px] overflow-hidden bg-[#ece9ff] sm:h-[145px] lg:h-[180px]">

                                <img src="<?= $e(eventImage($event["img"])) ?>" alt="<?= $e($event["title"]) ?>" loading="lazy"
                                    class="h-full w-full object-cover transition duration-300 hover:scale-105">

                            </div>

                            <div class="p-[8px] sm:p-3">

                                <h3 class="line-clamp-2 min-h-[48px] text-[20px] font-extrabold leading-tight">
                                    <?= $e($event["title"]) ?>
                                </h3>

                                <p class="mt-1 truncate text-[20px] text-[#77758d]">
                                    <?= $e($event["artist"]) ?>
                                </p>

                                <p class="mt-2 text-[20px] text-[#85849a]">
                                    📅 <?= eventDate($event["concert_date"]) ?>
                                </p>

                                <p class="mt-1 text-[20px] text-[#85849a]">
                                    📍 <?= $e($event["venue"]) ?>
                                </p>

                                <div class="mt-2 flex flex-wrap items-center justify-between gap-1">

                                    <span class="text-[20px] font-extrabold text-[#5541f5]">
                                        <?= eventPrice($event["price"]) ?>
                                    </span>

                                    <span class="rounded-full bg-[#ff4ca0] px-2 py-1 text-[16px] font-bold text-white">
                                        View Event
                                    </span>

                                </div>

                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div
                    class="mt-3 rounded-[15px] border border-[#eee9f6] bg-white p-6 text-center text-[20px] text-[#85849a]">
                    Belum ada data favorite event.
                </div>

            <?php endif; ?>

        </section>

        <!-- FEATURED COUNTDOWN -->

        <?php if ($featured_event): ?>

            <section class="mt-8 sm:mt-12">

                <div
                    class="relative overflow-hidden rounded-[28px] border border-[#e7e3ff] bg-white shadow-[0_12px_40px_rgba(65,73,180,0.08)]">

                    <div class="grid grid-cols-1 lg:grid-cols-[1.2fr_0.8fr]">

                        <div class="flex flex-col items-center gap-6 p-6 sm:flex-row sm:gap-8 sm:p-10 lg:p-12">

                            <img src="<?= $e(eventImage($featured_event["img"])) ?>"
                                alt="<?= $e($featured_event["title"]) ?>"
                                class="h-32 w-32 shrink-0 rounded-2xl object-cover shadow-lg sm:h-40 sm:w-40 lg:h-44 lg:w-44">

                            <div class="w-full min-w-0 text-center sm:text-left">

                                <div class="mb-4 flex flex-wrap justify-center gap-2 sm:justify-start">

                                    <span
                                        class="rounded-full bg-[#ffe5f1] px-4 py-1.5 text-base font-semibold text-[#e83d9a]">
                                        Upcoming Event
                                    </span>

                                    <span
                                        class="rounded-full bg-[#efedff] px-4 py-1.5 text-base font-semibold text-[#5541f5]">
                                        <?= $e($featured_event["genre_name"]) ?>
                                    </span>

                                </div>

                                <h2 class="text-2xl font-bold leading-tight text-[#17183f] sm:text-3xl lg:text-4xl">
                                    <?= $e($featured_event["title"]) ?>
                                </h2>

                                <p class="mt-2 text-xl text-[#77758d]">
                                    <?= $e($featured_event["artist"]) ?>
                                </p>

                                <p class="mt-3 text-xl text-[#77758d]">
                                    📍 <?= $e($featured_event["venue"]) ?>
                                </p>

                                <p class="mt-2 text-xl text-[#77758d]">
                                    📅 <?= eventDate($featured_event["concert_date"]) ?>
                                </p>

                                <p class="mt-4 text-2xl font-bold text-[#5541f5]">
                                    <?= eventPrice($featured_event["price"]) ?>
                                </p>

                            </div>

                        </div>

                        <div
                            class="relative flex flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#4169ff] to-[#5541f5] px-6 py-9 text-white sm:px-10 sm:py-12 lg:px-8">

                            <div class="absolute -right-20 -top-32 h-64 w-64 rounded-full border border-white/10"></div>
                            <div class="absolute -bottom-24 -left-16 h-48 w-48 rounded-full border border-white/10"></div>

                            <div class="relative z-10 w-full text-center">

                                <p class="text-lg font-bold tracking-widest sm:text-xl">
                                    EVENT START IN
                                </p>

                                <p class="mb-7 mt-2 text-base text-white/75">
                                    Don't miss this exciting experience!
                                </p>

                                <div class="flex justify-center gap-2 sm:gap-3" id="eventCountdown"
                                    data-date="<?= $e($featured_event["concert_date"]) ?>">

                                    <div
                                        class="w-[68px] rounded-2xl bg-white py-4 text-center text-[#5541f5] shadow-lg sm:w-[76px]">

                                        <div class="text-2xl font-bold sm:text-3xl" data-unit="days">00</div>
                                        <div class="mt-1 text-base font-medium">Hari</div>

                                    </div>

                                    <div
                                        class="w-[68px] rounded-2xl bg-white py-4 text-center text-[#5541f5] shadow-lg sm:w-[76px]">

                                        <div class="text-2xl font-bold sm:text-3xl" data-unit="hours">00</div>
                                        <div class="mt-1 text-base font-medium">Jam</div>

                                    </div>

                                    <div
                                        class="w-[68px] rounded-2xl bg-white py-4 text-center text-[#5541f5] shadow-lg sm:w-[76px]">

                                        <div class="text-2xl font-bold sm:text-3xl" data-unit="minutes">00</div>
                                        <div class="mt-1 text-base font-medium">Menit</div>

                                    </div>

                                    <div
                                        class="w-[68px] rounded-2xl bg-white py-4 text-center text-[#5541f5] shadow-lg sm:w-[76px]">

                                        <div class="text-2xl font-bold sm:text-3xl" data-unit="seconds">00</div>
                                        <div class="mt-1 text-base font-medium">Detik</div>

                                    </div>

                                </div>

                                <a href="transaction.php?id=<?= (int) $featured_event["id"] ?>"
                                    class="mt-8 inline-flex items-center justify-center rounded-full bg-[#17183f] px-12 py-3.5 text-base font-bold text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:bg-[#29275c]">

                                    Get Ticket

                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            </section>

        <?php endif; ?>

    </main>

    <?php include "../../components/web_part/footer.php"; ?>

    <script>

        // BANNER SLIDER

        const slides = document.querySelectorAll(".banner-slide");
        const dots = document.querySelectorAll(".banner-dot");

        let currentSlide = 0;
        let bannerInterval;

        function showSlide(index) {

            slides.forEach((slide, i) => {

                slide.classList.toggle("visible", i === index);
                slide.classList.toggle("invisible", i !== index);

                slide.classList.toggle("opacity-100", i === index);
                slide.classList.toggle("opacity-0", i !== index);

            });

            dots.forEach((dot, i) => {

                dot.classList.toggle("w-[25px]", i === index);
                dot.classList.toggle("w-[9px]", i !== index);

                dot.classList.toggle("!bg-white", i === index);
                dot.classList.toggle("bg-white/60", i !== index);

            });

            currentSlide = index;
        }

        function startSlider() {

            clearInterval(bannerInterval);

            if (slides.length > 1) {

                bannerInterval = setInterval(() => {

                    showSlide((currentSlide + 1) % slides.length);

                }, 4000);

            }
        }

        dots.forEach((dot, index) => {

            dot.addEventListener("click", () => {

                showSlide(index);
                startSlider();

            });

        });

        startSlider();


        // COUNTDOWN

        const countdown = document.getElementById("eventCountdown");

        if (countdown) {

            const targetDate = new Date(
                countdown.dataset.date + "T00:00:00"
            ).getTime();

            function updateCountdown() {

                let distance = Math.max(0, targetDate - Date.now());

                const values = {

                    days: Math.floor(
                        distance / (1000 * 60 * 60 * 24)
                    ),

                    hours: Math.floor(
                        (distance / (1000 * 60 * 60)) % 24
                    ),

                    minutes: Math.floor(
                        (distance / (1000 * 60)) % 60
                    ),

                    seconds: Math.floor(
                        (distance / 1000) % 60
                    )

                };

                Object.entries(values).forEach(([unit, value]) => {

                    const element = countdown.querySelector(
                        `[data-unit="${unit}"]`
                    );

                    if (element) {
                        element.textContent = String(value).padStart(2, "0");
                    }

                });

            }

            updateCountdown();
            setInterval(updateCountdown, 1000);

        }

    </script>

</body>

</html>

<?php mysqli_close($conn); ?>