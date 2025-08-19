<!-- app/Views/letter_tracking.php -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tracking Details - <?= htmlspecialchars($letter['reference_number'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1>Tracking Details for Letter Reference: <?= htmlspecialchars($letter['reference_number'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><strong>Title:</strong> <?= htmlspecialchars($letter['title'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Sender:</strong> <?= htmlspecialchars($letter['sender_address'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Receiver:</strong> <?= htmlspecialchars($letter['receiver_address'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($letter['letter_status'], ENT_QUOTES, 'UTF-8'); ?></p>

        <h3>Tracking Information</h3>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($trackingDetails)): ?>
                    <?php foreach ($trackingDetails as $track): ?>
                        <tr>
                            <td><?= htmlspecialchars($track['location_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= htmlspecialchars($track['letter_status'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= date('Y-m-d H:i:s', strtotime($track['created_at'])); // Assuming you have a `created_at` field ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center">No tracking details available</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <a href="<?= site_url('letterList') ?>" class="btn btn-secondary">Back to Letter List</a>
    </div>
</body>
</html>
