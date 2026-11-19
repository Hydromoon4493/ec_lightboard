
<?php
/*
 * Filename: user_schedule.php
 *
 * Displays all upcoming approved Lightboard schedules.
 *
 * Responsibilities:
 * - Require users to be logged in.
 * - Show upcoming approved schedules from all users.
 * - Display the upcoming schedule count.
 * - Display display name, brightness, and scheduled times.
 * - Automatically refresh the queue.
 *
 * Author: Sam Vossen
 * Date: 2026.11.19
 */

date_default_timezone_set('America/New_York');

require __DIR__ . '/includes/auth/require_login.php';
require_once __DIR__ . '/includes/lightboard/core/database.php';

/*
 * Escape output.
 */
function queueEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/*
 * Format a schedule date.
 */
function queueFormatDate($value): string
{
    if (empty($value)) {
        return 'Unknown';
    }

    try {
        $date = new DateTimeImmutable($value);
        return $date->format('M j, Y');
    } catch (Throwable $e) {
        return queueEscape($value);
    }
}

/*
 * Format a schedule time.
 */
function queueFormatTime($value): string
{
    if (empty($value)) {
        return 'Unknown';
    }

    try {
        $date = new DateTimeImmutable($value);
        return $date->format('g:i A');
    } catch (Throwable $e) {
        return queueEscape($value);
    }
}

/*
 * Retrieve upcoming approved schedules from all users.
 */
$upcomingSchedules = [];
$loadError = false;

try {
    $pdo = db();

    $sql = "
        SELECT
            s.eventID,
            s.startEvent,
            s.endEvent,
            s.brightness,
            s.note,
            s.pDisplayID,
            s.cDisplayID,
            COALESCE(c.name, p.name, 'Unknown Display') AS displayName,
            CASE
                WHEN s.cDisplayID IS NOT NULL THEN 'Custom Display'
                WHEN s.pDisplayID IS NOT NULL THEN 'Preset Display'
                ELSE 'Unknown'
            END AS displayType
        FROM schedule s
        LEFT JOIN customDisplay c
            ON c.cDisplayID = s.cDisplayID
        LEFT JOIN presetDisplay p
            ON p.pDisplayID = s.pDisplayID
        WHERE
            s.status = 'approved'
            AND s.startEvent > NOW()
        ORDER BY s.startEvent ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $upcomingSchedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log('User schedule queue error: ' . $e->getMessage());
    $loadError = true;
}

/*
 * Render a schedule card.
 */
function renderUpcomingScheduleCard(array $schedule): void
{
    $brightness = max(
        1,
        min(100, (int)($schedule['brightness'] ?? 35))
    );
    ?>

    <article class="queue-card upcoming">

        <div class="queue-card-top">

            <div>
                <span class="queue-event">
                    Event #<?= queueEscape($schedule['eventID']) ?>
                </span>

                <h3>
                    <?= queueEscape($schedule['displayName']) ?>
                </h3>

                <p class="display-type">
                    <?= queueEscape($schedule['displayType']) ?>
                </p>
            </div>

            <span class="status-badge upcoming">
                Upcoming
            </span>

        </div>

        <div class="queue-details">

            <div class="detail">
                <span class="detail-label">Starts</span>
                <strong>
                    <?= queueFormatDate($schedule['startEvent']) ?>
                </strong>
                <span>
                    <?= queueFormatTime($schedule['startEvent']) ?>
                </span>
            </div>

            <div class="detail">
                <span class="detail-label">Ends</span>
                <strong>
                    <?= queueFormatDate($schedule['endEvent']) ?>
                </strong>
                <span>
                    <?= queueFormatTime($schedule['endEvent']) ?>
                </span>
            </div>

            <div class="detail">
                <span class="detail-label">Brightness</span>
                <strong><?= $brightness ?>%</strong>
            </div>

        </div>

        <?php if (!empty($schedule['note'])): ?>
            <div class="queue-note">
                <?= nl2br(queueEscape($schedule['note'])) ?>
            </div>
        <?php endif; ?>

    </article>

    <?php
}

/*
 * Include shared navigation.
 */
require __DIR__ . '/includes/layout/navbar.php';
?>

<link rel="stylesheet" href="includes/css/queue.css">

<main class="queue-page">

    <section class="queue-section">

        <h2>
            Upcoming
            <span class="queue-count">
                (<?= count($upcomingSchedules) ?>)
            </span>
        </h2>

        <?php if ($loadError): ?>

            <div class="queue-error">
                Unable to load upcoming schedules.
                Check the server error log for details.
            </div>

        <?php elseif (empty($upcomingSchedules)): ?>

            <div class="queue-empty">
                No upcoming approved schedules.
            </div>

        <?php else: ?>

            <?php foreach ($upcomingSchedules as $schedule): ?>
                <?php renderUpcomingScheduleCard($schedule); ?>
            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<script>
    // Refresh the upcoming schedule list every 30 seconds.
    setTimeout(function () {
        window.location.reload();
    }, 30000);
</script>

<?php
require __DIR__ . '/includes/layout/footer.php';
?>
