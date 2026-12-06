<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';

$configured = privacyNoticeReady();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy notice - <?= escapeHtml(APP_NAME) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px 16px;
            background: #f7f8f7;
            color: #242824;
            font: 16px/1.6 Arial, sans-serif;
        }
        main {
            width: min(760px, 100%);
            margin: 0 auto;
            padding: 28px;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, .08);
        }
        h1, h2 { color: #0c831f; }
        h1 { margin-top: 0; }
        .status {
            padding: 12px;
            border-radius: 8px;
            background: <?= $configured ? '#eaf7ed' : '#fff1df' ?>;
            color: <?= $configured ? '#17652a' : '#7b4500' ?>;
        }
        a { color: #0c831f; }
    </style>
</head>
<body>
<main>
    <h1>Privacy notice</h1>
    <?php if (!$configured): ?>
        <p class="status">
            This notice is not yet configured by the site owner. Do not enable public
            collection of customer information until the owner completes the private
            configuration and reviews this notice.
        </p>
    <?php endif; ?>
    <p><strong>Responsible business or owner:</strong> <?= escapeHtml(APP_OWNER_NAME) ?></p>
    <p><strong>Privacy contact:</strong> <?= escapeHtml(APP_PRIVACY_CONTACT) ?></p>
    <p><strong>Data retention:</strong> <?= escapeHtml(APP_DATA_RETENTION) ?></p>

    <h2>Information collected</h2>
    <p>
        With your consent, the site stores your name and phone number after SMS
        verification. When you place an order, it stores the delivery address,
        selected products, quantities, total, payment method and order status.
        The site also keeps a record of the privacy-notice version you accepted.
        Your name and phone number may be kept in the current browser session to
        keep you signed in; delivery location text is kept only for the current page.
    </p>

    <h2>Why the information is used</h2>
    <p>
        Information is used to verify your phone number, save and manage your
        account, prepare and track orders, and respond to requests about your
        account or order. MSG91 processes your phone number to send and verify
        the one-time password.
    </p>

    <h2>Payments</h2>
    <p>
        This project has no integrated payment gateway and does not collect card
        details. Manual UPI transfers happen in the customer's UPI app and are not
        verified automatically by this site. Orders paid by UPI remain pending
        until the store owner verifies the transfer.
    </p>

    <h2>Retention and your requests</h2>
    <p>
        The owner must set a retention period above and honor requests to access,
        correct or delete information where applicable. Contact the privacy
        contact listed above for these requests. No information is sold by this
        demo application.
    </p>
    <p>
        You can withdraw consent in the account form by unchecking the consent
        box. This signs you out and prevents further orders under that consent;
        information already associated with completed or pending orders remains
        subject to the retention period and applicable deletion requests.
    </p>

    <p><a href="index.php">Return to shopping</a></p>
</main>
</body>
</html>
