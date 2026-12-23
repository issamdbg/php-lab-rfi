<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * @param array<string, string> $nav label => href
 */
function page_header(string $title, array $nav = [], string $active = ''): void
{
    ?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= e($title) ?> · Aurora Portal · Aegis Labs</title>
    <link rel="stylesheet" href="assets/lab.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="topbar">
    <div class="topbar__inner">
        <a class="brand" href="index.php">
            <span class="brand__mark" aria-hidden="true">A</span>
            <span class="brand__text">
                <strong>Aurora Portal</strong>
                <small>Internal team hub</small>
            </span>
        </a>
        <nav class="topnav" aria-label="Portal">
            <?php foreach ($nav as $label => $href): ?>
                <a href="<?= e($href) ?>"<?= $label === $active ? ' class="is-active"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="topbar__meta">
            <span class="lab-chip">AEGIS LAB · <?= e(LAB_CODE) ?> · RFI</span>
        </div>
    </div>
</header>
<main id="main" class="shell">
<?php
}

function page_footer(): void
{
    ?>
</main>
<footer class="site-footer">
    <div class="site-footer__inner">
        <p><strong>Aurora Portal</strong> is an intentionally vulnerable training target from the <strong>Aegis Labs</strong> series.</p>
        <p class="muted">Run it on <code>127.0.0.1</code> only. Never expose this application to the internet or untrusted networks.</p>
        <p class="muted small"><a href="<?= e(LAB_REPO) ?>">Repository</a> · <a href="<?= e(LAB_REPO) ?>/blob/main/docs/WRITEUP.md">Writeup</a> · <a href="<?= e(LAB_REPO) ?>/blob/main/docs/REMEDIATION.md">Remediation</a> · MIT License</p>
    </div>
</footer>
</body>
</html>
<?php
}

/**
 * Consistent "mission panel" rendered under every lab application.
 *
 * @param array{objective: string, hints: list<string>} $config
 */
function render_lab_panel(array $config): void
{
    ?>
    <section class="lab-panel" id="lab" aria-labelledby="lab-heading">
        <div class="lab-panel__head">
            <div>
                <p class="eyebrow">Aegis Lab <?= e(LAB_CODE) ?> · <?= e(LAB_NAME) ?></p>
                <h2 id="lab-heading">Your mission</h2>
            </div>
            <div class="lab-meta">
                <span class="badge"><?= e(LAB_DIFFICULTY) ?></span>
                <span class="badge badge--accent">Dynamic flag</span>
                <span class="badge">Local only</span>
            </div>
        </div>
        <div class="lab-grid">
            <div class="brief">
                <h3>Objective</h3>
                <p><?= $config['objective'] ?></p>

                <h3>Hints</h3>
                <div class="hints">
                    <?php foreach ($config['hints'] as $index => $hint): ?>
                        <details class="hint">
                            <summary>Hint <?= $index + 1 ?></summary>
                            <p><?= $hint ?></p>
                        </details>
                    <?php endforeach; ?>
                </div>

                <p class="muted small">
                    Rotate the flag at any time with <code>php scripts/reset.php</code>.
                    Full walkthrough: <a href="<?= e(LAB_REPO) ?>/blob/main/docs/WRITEUP.md">docs/WRITEUP.md</a> (spoilers).
                </p>
            </div>
            <div class="flag-box">
                <h3>Submit flag</h3>
                <p class="muted small">Flags look like <code>FLAG{rfi_&lt;32 hex&gt;}</code> and are generated per instance.</p>
                <form class="flag-form" method="post" action="submit.php">
                    <label class="sr-only" for="flag">Flag</label>
                    <input class="input" id="flag" name="flag" type="text" placeholder="FLAG{...}" autocomplete="off" spellcheck="false" required>
                    <button class="btn btn--primary" type="submit">Verify flag</button>
                </form>
            </div>
        </div>
    </section>
    <?php
}
