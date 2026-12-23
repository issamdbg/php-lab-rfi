<?php
/**
 * Aurora Portal — built-in welcome widget (local template).
 *
 * Included by public/index.php when no remote widget URL is supplied.
 * Its output is buffered and rendered inside the "Rendered widget" card.
 */
?>
<div class="widget-welcome">
    <p class="eyebrow">Local widget · widgets/welcome.php</p>
    <h2>Welcome to Aurora Portal</h2>
    <p class="lead">You are signed in to the Platform Operations workspace. This built-in widget is loaded from disk — no network access required.</p>

    <div class="widget-stats">
        <div class="widget-stat">
            <span class="widget-stat__value">99.98%</span>
            <span class="widget-stat__label">Portal uptime · 30 days</span>
        </div>
        <div class="widget-stat">
            <span class="widget-stat__value">4 / 4</span>
            <span class="widget-stat__label">Services operational</span>
        </div>
        <div class="widget-stat">
            <span class="widget-stat__value">2</span>
            <span class="widget-stat__label">Engineers on call</span>
        </div>
    </div>

    <p class="muted small widget-note">Need a status board from another team? Paste their widget URL into the remote widget loader above.</p>
</div>
