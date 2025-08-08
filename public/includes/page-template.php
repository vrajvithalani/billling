<?php
// Universal page template function
function renderPage($pageTitle, $content, $additionalCSS = '', $additionalJS = '')
{
?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1,user-scalable=no">
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
        <title><?= htmlspecialchars($pageTitle) ?> - Dr Vishva Invoice</title>
        <link rel="stylesheet" href="assets/css/mobile-base.css">
        <?= $additionalCSS ?>
    </head>

    <body>
        <?php include 'includes/header.php'; ?>

        <main class="page-container">
            <div class="content-wrapper">
                <?= $content ?>
            </div>
        </main>

        <?php include 'includes/footer.php'; ?>
        <?= $additionalJS ?>
    </body>

    </html>
<?php
}
?>