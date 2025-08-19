<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tracking Details - <?= htmlspecialchars($letter['reference_number'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        /* Card Styling */
        .letter-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        /* Status Badge */
        .status-badge {
            font-size: 14px;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
        }
        
        .status-pending { background-color: #ffc107; color: #000; } /* Yellow */
        .status-in-transit { background-color: #17a2b8; color: #fff; } /* Blue */
        .status-delivered { background-color: #28a745; color: #fff; } /* Green */
        .status-failed { background-color: #dc3545; color: #fff; } /* Red */
        
        /* Tracking Step Styling */
        .tracking-step {
            display: flex;
            align-items: center;
            position: relative;
            padding: 15px;
            border-left: 4px solid #007bff;
            background-color: #f8f9fa;
            margin-bottom: 10px;
            border-radius: 5px;
        }

        .tracking-step:last-child {
            border-left: 4px solid #6c757d; /* Default grey for past steps */
        }

        .tracking-icon {
            font-size: 20px;
            margin-right: 10px;
            color: #6c757d;
        }

        .latest {
            background-color: #d1ecf1;
            border-left: 4px solid #007bff;
            font-weight: bold;
        }

        .latest .tracking-icon {
            color: #007bff;
        }

        .completed {
            background-color: #e9ecef;
            color: #6c757d;
            border-left: 4px solid #6c757d;
        }

        body {
            display: flex;
            height: 100vh;
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f0f8ff;
        }

        .sidebar {
            width: 250px;
            background-color: #1e3a8a;
            color: white;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding-top: 20px;
            z-index: 100;
        }

        .sidebar h3 {
            color: #e0e7ff;
            font-weight: bold;
        }

        .sidebar a {
            color: #e0e7ff;
            text-decoration: none;
            padding: 10px 20px;
            display: block;
        }

        .sidebar a:hover {
            background-color: #2563eb;
            color: #ffffff;
        }

        .sidebar-link {
            color: #93c5fd;
            text-decoration: none;
            padding: 10px;
            transition: color 0.3s ease;
        }

        .sidebar-link:hover {
            color: #bfdbfe;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 10px 20px;
            text-align: center;
        }

        .sidebar-footer a {
            color: #60a5fa;
            text-decoration: none;
        }

        .sidebar-footer a:hover {
            color: #93c5fd;
        }

        /* Content Styling */
        .content {
            margin-left: 250px; /* Keep space for the fixed sidebar */
            padding: 20px;
            background-color: #f0f8ff;
            height: 100vh;
            overflow-y: auto; /* Make the content scrollable */
        }
        
        /* Enlarged Container Styling */
        .container {
            background-color: #ffffff;
            padding: 20px 40px;
            margin-top: 75px; /* Adjust margin to avoid overlap with the sidebar */
            margin-right: 50px; /* Added margin to push the container more to the left */
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 100%;
            max-width: 1000px; /* Increased max-width */
        }


        h1 {
            color: #1e3a8a;
            margin-bottom: 20px;
            font-size: 2rem;
        }

        h2 {
            color: #2563eb;
            margin-top: 15px;
            font-size: 1.5rem;
        }

        p {
            font-size: 1rem;
            color: #555;
            line-height: 1.6;
        }

        button {
            background-color: #2563eb;
            color: white;
            padding: 10px 20px;
            margin: 20px 0;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
        }

        button:hover {
            background-color: #1e40af;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            h1 {
                font-size: 1.5rem;
            }
        }

        /* Adjust the margin for the button */
        .text-center.mt-3 {
            margin-top: 20px; /* Adds some space above the button */
        }

        /* Optional: If you need more space around the button */
        .btn {
            margin-top: 15px; /* Adds a margin above the button */
        }

    </style>
</head>
<body>
<div class="sidebar">
        <h3 class="text-center">Letter In/Out</h3>
        <a href="<?= site_url('dashboard') ?>">Dashboard</a>
        <a href="<?= site_url('addLetter') ?>">Add Letter</a>
        <a href="<?= site_url('updateLetter') ?>">Update Letter</a>
        <a href="<?= site_url('letterList') ?>">Letter List</a>
        <a href="<?= site_url('aboutUs') ?>">About Us</a>

        <div class="sidebar-footer">
            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?> <!-- Include CSRF token for security -->
                <button type="submit" class="btn btn-danger w-100 mt-2">Log Out</button>
            </form>  
            <a href="https://expo.dev/accounts/dinn24/projects/newLetter/builds/abac5d3b-33e3-4bbf-83a5-57b24cc69fb3" target="_blank" class="sidebar-link">
                <u>Get the Mobile App</u>
            </a>
        </div>
    </div>

    <div class="container mt-4">
        <h2 class="mb-4 text-primary"><i class="fas fa-search-location"></i> Tracking Details</h2>
        
        <!-- Letter Details Card -->
        <div class="letter-card">
            <h4 class="text-dark"><i class="fas fa-file-alt"></i> Letter Reference: <?= htmlspecialchars($letter['reference_number'], ENT_QUOTES, 'UTF-8'); ?></h4>
            <p><strong><i class="fas fa-heading"></i> Title:</strong> <?= htmlspecialchars($letter['title'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong><i class="fas fa-user"></i> Sender:</strong> <?= htmlspecialchars($letter['sender_address'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong><i class="fas fa-user"></i> Receiver:</strong> <?= htmlspecialchars($letter['receiver_address'], ENT_QUOTES, 'UTF-8'); ?></p>
            
            <!-- Status with color-coded badge -->
            <p>
                <strong><i class="fas fa-info-circle"></i> Status:</strong> 
                <span class="status-badge 
                    <?php 
                        if ($letter['letter_status'] == 'Pending') echo 'status-pending';
                        elseif ($letter['letter_status'] == 'In Transit') echo 'status-in-transit';
                        elseif ($letter['letter_status'] == 'Delivered') echo 'status-delivered';
                        elseif ($letter['letter_status'] == 'Failed') echo 'status-failed';
                    ?>">
                    <?= htmlspecialchars($letter['letter_status'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </p>
        </div>

        <h3 class="mt-4">Tracking </h3>

        <div class="tracking-timeline">
            <?php if (!empty($trackingDetails)): ?>
                <?php 
                    $latestTime = max(array_column($trackingDetails, 'updated_at')); // Find latest time
                    foreach ($trackingDetails as $track): 
                        $isLatest = $track['updated_at'] === $latestTime;
                ?>
                    <div class="tracking-step <?= $isLatest ? 'latest' : 'completed' ?>">
                        <i class="fa-solid fa-envelope tracking-icon"></i>
                        <div>
                            <strong><?= htmlspecialchars($track['letter_status'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <span><?= htmlspecialchars($track['location_name'], ENT_QUOTES, 'UTF-8'); ?></span><br>
                            <small><?= date('Y-m-d H:i:s', strtotime($track['updated_at'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center">No tracking details available</p>
            <?php endif; ?>
            <div class="text-center mt-3">
                <a href="<?= site_url('letterList') ?>" class="btn btn-secondary">Back to Letter List</a>
            </div>
</body>
</html>
