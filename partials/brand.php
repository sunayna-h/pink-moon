<?php
/* Reusable PeriodTracker brand lockup: SVG flower mark + wordmark.
   Clickable (goes to the right home for the current role), shows a
   pointer cursor, and is not text-selectable. Include after session_start. */
$brandHome = 'index.php';
if (isset($_SESSION['user_id'])) {
    $brandHome = (($_SESSION['role'] ?? '') === 'partner') ? 'partner.php' : 'dashboard.php';
}
?>
<a class="brand" href="<?php echo $brandHome; ?>" aria-label="PeriodTracker — home">
  <span class="brand-mark" aria-hidden="true">
    <svg viewBox="0 0 40 40" role="img">
      <defs>
        <linearGradient id="ptBrandGrad" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%"  stop-color="var(--rose)"/>
          <stop offset="55%" stop-color="var(--coral)"/>
          <stop offset="100%" stop-color="var(--lilac)"/>
        </linearGradient>
      </defs>
      <g fill="url(#ptBrandGrad)">
        <circle cx="20" cy="9"    r="6.4"/>
        <circle cx="30.5" cy="16.6" r="6.4"/>
        <circle cx="26.5" cy="28.9" r="6.4"/>
        <circle cx="13.5" cy="28.9" r="6.4"/>
        <circle cx="9.5"  cy="16.6" r="6.4"/>
      </g>
      <circle cx="20" cy="20" r="5.4" fill="#fff"/>
      <circle cx="20" cy="20" r="2.4" fill="url(#ptBrandGrad)"/>
    </svg>
  </span>
  <span class="brand-word">Period<span>Tracker</span></span>
</a>
