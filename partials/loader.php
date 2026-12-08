<?php
/* Full-screen "blooming flower" loading splash.
   Painted early (before page content) so it shows while the page loads;
   assets/app.js fades it out on window load, and a CSS fallback hides it
   after a few seconds even if JavaScript is disabled. */
?>
<div class="pt-loader" role="status" aria-label="Loading">
  <div class="pt-bloom">
    <svg viewBox="0 0 120 120" width="96" height="96" aria-hidden="true">
      <defs>
        <linearGradient id="ptLoadGrad" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" style="stop-color:var(--rose)"/>
          <stop offset="1" style="stop-color:var(--lilac)"/>
        </linearGradient>
      </defs>
      <g class="pt-petals" fill="url(#ptLoadGrad)">
        <circle class="pt-petal" cx="60" cy="30" r="15"/>
        <circle class="pt-petal" cx="88" cy="51" r="15"/>
        <circle class="pt-petal" cx="77" cy="84" r="15"/>
        <circle class="pt-petal" cx="43" cy="84" r="15"/>
        <circle class="pt-petal" cx="32" cy="51" r="15"/>
      </g>
      <circle cx="60" cy="60" r="13" fill="#fff"/>
      <circle cx="60" cy="60" r="7" fill="url(#ptLoadGrad)"/>
    </svg>
  </div>
  <div class="pt-bar"><span></span></div>
  <div class="pt-load-text">Blooming your space…</div>
</div>
