<?php
/* =====================================================================
   Shared symptom / mood advice — food, home remedies and country-specific
   common OTC medicine. Used by insights.php and symptoms.php.
   Medicine names are common over-the-counter brands only, NEVER a
   prescription — always shown with a "confirm with a doctor" disclaimer.
   ===================================================================== */
if (!function_exists('pt_countries')) {

function pt_countries() {
    return ['Bangladesh','India','Pakistan','Sri Lanka','Nepal','Indonesia','Malaysia',
            'Philippines','USA','Canada','UK','Australia','UAE','Saudi Arabia',
            'Nigeria','Germany','France','Other'];
}

/* Resolve the chosen country from ?country=, cookie, or default. */
function pt_country() {
    $list = pt_countries();
    if (isset($_GET['country']) && in_array($_GET['country'], $list, true)) {
        setcookie('pt_country', $_GET['country'], time() + 31536000, '/');
        return $_GET['country'];
    }
    $c = $_COOKIE['pt_country'] ?? 'Bangladesh';
    return in_array($c, $list, true) ? $c : 'Bangladesh';
}

function sev_label($s) { $s = (int) $s; return $s >= 4 ? 'Severe' : ($s >= 3 ? 'Moderate' : 'Mild'); }

/* Common OTC medicine names by country (generic → local brands). */
function pt_meds($generic, $country) {
    if ($generic === 'none') return null;
    $M = [
        'pain' => [
            'Bangladesh'   => 'Paracetamol (Napa/Ace) or Ibuprofen (Flamex); Mefenamic acid (Ponstan) for period pain',
            'India'        => 'Paracetamol (Crocin/Dolo) or Ibuprofen (Brufen); Meftal-Spas for period pain',
            'Pakistan'     => 'Paracetamol (Panadol) or Ibuprofen (Brufen); Ponstan for period pain',
            'Sri Lanka'    => 'Paracetamol (Panadol) or Ibuprofen; Ponstan for period pain',
            'Nepal'        => 'Paracetamol (Cetamol) or Ibuprofen (Brufen); Ponstan for period pain',
            'Indonesia'    => 'Paracetamol (Panadol/Bodrex) or Ibuprofen (Proris); Feminax for period pain',
            'Malaysia'     => 'Paracetamol (Panadol) or Ibuprofen (Nurofen); Ponstan for period pain',
            'Philippines'  => 'Paracetamol (Biogesic) or Ibuprofen (Advil/Medicol); Midol for period pain',
            'USA'          => 'Ibuprofen (Advil/Motrin), Naproxen (Aleve), Acetaminophen (Tylenol), or Midol',
            'Canada'       => 'Ibuprofen (Advil/Motrin), Naproxen (Aleve), Acetaminophen (Tylenol), or Midol',
            'UK'           => 'Paracetamol, Ibuprofen (Nurofen), or Feminax',
            'Australia'    => 'Paracetamol (Panadol), Ibuprofen (Nurofen), or Naproxen (Naprogesic)',
            'UAE'          => 'Paracetamol (Panadol), Ibuprofen (Brufen), or Ponstan',
            'Saudi Arabia' => 'Paracetamol (Panadol), Ibuprofen (Brufen), or Ponstan',
            'Nigeria'      => 'Paracetamol (Panadol/Emzor), Ibuprofen, or Ponstan',
            'Germany'      => 'Paracetamol, Ibuprofen (Nurofen/Dolormin), or Naproxen',
            'France'       => 'Paracetamol (Doliprane), Ibuprofen (Advil/Nurofen), or Antadys',
            'Other'        => 'A common OTC pain reliever such as paracetamol/acetaminophen or ibuprofen',
        ],
        'antispasmodic' => [
            'Bangladesh'   => 'Hyoscine (Buscopan) or Drotaverine (No-Spa) to relax cramps',
            'India'        => 'Drotaverine (Drotin) or Dicyclomine (Cyclopam) for cramps',
            'Pakistan'     => 'Hyoscine (Buscopan) or Drotaverine for cramps',
            'Nepal'        => 'Drotaverine or Hyoscine (Buscopan) for cramps',
            'Philippines'  => 'Hyoscine-N-butylbromide (Buscopan) for cramps',
            'USA'          => 'Ask a pharmacist — antispasmodics are usually prescription-only in the US',
            'Canada'       => 'Hyoscine (Buscopan) for cramps',
            'UK'           => 'Hyoscine (Buscopan) for cramps',
            'Australia'    => 'Hyoscine (Buscopan) for cramps',
            'France'       => 'Phloroglucinol (Spasfon) or Hyoscine (Buscopan) for cramps',
            'Other'        => 'An antispasmodic such as hyoscine (Buscopan) — ask your pharmacist',
        ],
        'gas' => [
            'Bangladesh'   => 'Simethicone (Flatameal) or an antacid for gas & bloating',
            'India'        => 'Simethicone (Gas-O-Fast) or an antacid (Digene)',
            'Pakistan'     => 'Simethicone or an antacid (Gaviscon)',
            'USA'          => 'Simethicone (Gas-X) or an antacid (Tums)',
            'Canada'       => 'Simethicone (Gas-X) or an antacid (Tums)',
            'UK'           => 'Simethicone (WindSetlers) or an antacid (Rennie)',
            'Australia'    => 'Simethicone (De-Gas) or an antacid (Mylanta)',
            'Philippines'  => 'Simethicone or an antacid (Kremil-S)',
            'Indonesia'    => 'Simethicone or an antacid (Polysilane/Mylanta)',
            'France'       => 'Simethicone or an antacid (Gaviscon)',
            'Germany'      => 'Simethicone (Lefax)',
            'Other'        => 'Simethicone or a mild antacid for gas',
        ],
    ];
    return $M[$generic][$country] ?? ($M[$generic]['Other'] ?? null);
}

/* Food + home-remedy + medicine advice per symptom (keyword-matched). */
function pt_symptom_advice($name, $country) {
    $n = strtolower($name);
    $data = [
        'cramp'     => ['foods' => ['Dark chocolate (70%+) for magnesium', 'Bananas & leafy greens', 'Ginger or chamomile tea', 'Warm water — stay hydrated'],
                        'remedies' => ['Warm water bottle / heating pad on your lower belly', 'A warm bath and gentle child-pose stretches', 'Slow walk with deep belly breathing', 'Light lower-back and tummy massage'], 'gen' => 'antispasmodic'],
        'migraine'  => ['foods' => ['Water — sip steadily', 'Magnesium-rich nuts & seeds', 'Avoid aged cheese, MSG & alcohol triggers', 'Small regular meals'],
                        'remedies' => ['Lie down in a dark, silent room', 'Cold pack on the head', 'Caffeine early can help (small amount)', 'Steady sleep schedule'], 'gen' => 'pain'],
        'headache'  => ['foods' => ['Plenty of water', 'Magnesium-rich nuts & seeds', 'Bananas', 'Avoid skipped meals & excess caffeine'],
                        'remedies' => ['Rest in a dark, quiet room', 'Cool compress on forehead or neck', 'Dab peppermint oil on the temples', 'Gentle neck & shoulder stretches'], 'gen' => 'pain'],
        'fatigue'   => ['foods' => ['Iron-rich foods: spinach, dates, lentils', 'Vitamin-C fruit (orange, guava) to absorb iron', 'Complex carbs: oats, brown rice', 'Water — dehydration worsens tiredness'],
                        'remedies' => ['A 20-minute nap', 'A short daylight walk', 'A consistent sleep schedule', 'Gentle stretching'], 'gen' => 'none'],
        'bloat'     => ['foods' => ['Ginger & peppermint tea', 'Cucumber, papaya, pineapple', 'Potassium-rich bananas', 'Cut back on salt & fizzy drinks'],
                        'remedies' => ['A short walk after meals', 'Peppermint tea', 'Warm compress on the belly', 'Eat slowly in smaller portions'], 'gen' => 'gas'],
        'mood'      => ['foods' => ['A little dark chocolate', 'Berries & oranges', 'Nuts & seeds (omega-3, magnesium)', 'Complex carbs to steady blood sugar'],
                        'remedies' => ['Journaling & 4-7-8 breathing', 'A walk outdoors in sunlight', 'Talk to someone you trust', 'Gentle yoga or stretching'], 'gen' => 'none'],
        'irritab'   => ['foods' => ['Steady complex carbs', 'Magnesium (nuts, dark chocolate)', 'Omega-3 fish or flaxseed', 'Limit caffeine & sugar'],
                        'remedies' => ['Step away and breathe slowly', 'A brisk walk to burn off tension', 'Journal what set it off', 'Extra rest'], 'gen' => 'none'],
        'anx'       => ['foods' => ['Chamomile or green tea', 'Magnesium-rich dark chocolate & nuts', 'Omega-3 fish', 'Avoid caffeine & energy drinks'],
                        'remedies' => ['4-7-8 breathing', '5-4-3-2-1 grounding', 'A walk in fresh air', 'Talk to someone or the Support page'], 'gen' => 'none'],
        'back'      => ['foods' => ['Anti-inflammatory: turmeric, ginger, berries', 'Omega-3 fish or flaxseed', 'Calcium & vitamin D (dairy, sunlight)', 'Water'],
                        'remedies' => ['Heating pad on the lower back', 'Cat-cow & child-pose stretches', 'Mind your posture; use a supportive pillow', 'A warm bath'], 'gen' => 'pain'],
        'nausea'    => ['foods' => ['Ginger tea or ginger sweets', 'Dry crackers / toast', 'Lemon water', 'Small, frequent light meals'],
                        'remedies' => ['Sip fluids slowly', 'Fresh air and rest', 'Avoid strong smells & greasy food', 'Acupressure on the inner wrist'], 'gen' => 'none'],
        'acne'      => ['foods' => ['Water & low-sugar foods', 'Zinc-rich pumpkin seeds & chickpeas', 'Omega-3 fish', 'Ease off dairy & sugary snacks'],
                        'remedies' => ['Gently cleanse twice daily; don’t pick', 'Warm compress on sore spots', 'Fresh pillowcase', 'A dab of tea-tree gel'], 'gen' => 'none'],
        'breast'    => ['foods' => ['Cut back on salt & caffeine', 'Magnesium (nuts, seeds)', 'Flaxseed', 'Plenty of water'],
                        'remedies' => ['A well-fitted, supportive bra', 'Warm or cool compress', 'Very gentle massage', 'Reduce caffeine before your period'], 'gen' => 'pain'],
        'diarr'     => ['foods' => ['BRAT: bananas, rice, applesauce, toast', 'Oral rehydration / salted water', 'Plain yoghurt', 'Avoid dairy, spicy & greasy food'],
                        'remedies' => ['Rest and hydrate well', 'Small bland meals', 'Warm (not hot) drinks', 'Wash hands often'], 'gen' => 'none'],
        'constipat' => ['foods' => ['Fibre: papaya, prunes, oats, veggies', 'Plenty of water', 'A little olive oil', 'Yoghurt / probiotics'],
                        'remedies' => ['A brisk walk', 'Warm water on waking', 'Gentle clockwise tummy massage', 'Don’t hold it in'], 'gen' => 'none'],
        'dizz'      => ['foods' => ['Water & fluids', 'Iron-rich foods', 'Small frequent meals', 'A little salt if your BP runs low'],
                        'remedies' => ['Sit or lie down at once', 'Rise slowly from sitting', 'Cool air / loosen tight clothes', 'Snack if you skipped a meal'], 'gen' => 'none'],
        'insomnia'  => ['foods' => ['Chamomile tea or warm milk', 'Cherries or kiwi', 'Magnesium (nuts, seeds)', 'No caffeine after midday'],
                        'remedies' => ['Screens off an hour before bed', 'Cool, dark, quiet room', 'A wind-down routine', 'Slow breathing in bed'], 'gen' => 'none'],
        'sleep'     => ['foods' => ['Chamomile tea or warm milk', 'Cherries or kiwi', 'Magnesium (nuts, seeds)', 'No caffeine after midday'],
                        'remedies' => ['Screens off an hour before bed', 'Cool, dark, quiet room', 'A wind-down routine', 'Slow breathing in bed'], 'gen' => 'none'],
        'craving'   => ['foods' => ['A small piece of dark chocolate', 'Fruit for a sweet fix', 'Protein + complex carbs to stay full', 'Water — thirst mimics hunger'],
                        'remedies' => ['Don’t skip meals', 'Eat mindfully & slowly', 'Distract with a short walk', 'Keep healthy snacks handy'], 'gen' => 'none'],
        'hot flash' => ['foods' => ['Plenty of cool water', 'Cooling foods (cucumber, melon)', 'Avoid spicy food, caffeine & alcohol', 'Soy / flaxseed'],
                        'remedies' => ['Dress in light layers', 'A fan or cool cloth', 'Slow, deep breathing', 'Keep the room cool'], 'gen' => 'none'],
        'joint'     => ['foods' => ['Anti-inflammatory: turmeric, ginger, berries', 'Omega-3 fish', 'Water', 'Magnesium-rich foods'],
                        'remedies' => ['Warm compress on the joint', 'Gentle stretching', 'Epsom-salt warm bath', 'Rest, then light movement'], 'gen' => 'pain'],
        'ache'      => ['foods' => ['Anti-inflammatory: turmeric, ginger, berries', 'Magnesium (nuts, seeds)', 'Water', 'Protein for recovery'],
                        'remedies' => ['Warm compress or heat pad', 'Gentle stretching', 'Epsom-salt bath', 'Light massage'], 'gen' => 'pain'],
        'spot'      => ['foods' => ['Iron-rich foods (spinach, dates)', 'Vitamin-C fruit to absorb iron', 'Stay hydrated'],
                        'remedies' => ['Note the timing & amount', 'Rest', 'Use a liner and track it'], 'gen' => 'none', 'doctor' => true],
    ];
    $pick = null;
    foreach ($data as $key => $v) { if (strpos($n, $key) !== false) { $pick = $v; break; } }
    if (!$pick) $pick = ['foods' => ['Balanced, colourful meals', 'Stay well hydrated', 'Magnesium & iron-rich foods'],
                         'remedies' => ['Rest and gentle movement', 'Warm compress where it hurts', 'Hydrate and breathe slowly'], 'gen' => 'pain'];
    return ['foods' => $pick['foods'], 'remedies' => $pick['remedies'], 'meds' => pt_meds($pick['gen'], $country), 'doctor' => !empty($pick['doctor'])];
}

/* Mood → food booster. */
function pt_mood_food($mood) {
    $m = strtolower($mood);
    if (preg_match('/sad|low|down|depress|cry/', $m))          return 'Dark chocolate, bananas and berries gently lift serotonin.';
    if (preg_match('/anx|stress|worr|nerv|panic/', $m))         return 'Chamomile tea, nuts and magnesium-rich dark chocolate help calm the nerves.';
    if (preg_match('/tired|fatig|exhaust|sleep/', $m))          return 'Iron-rich greens, dates and complex carbs restore energy.';
    if (preg_match('/ang|irrit|frustrat|annoy/', $m))           return 'Omega-3 nuts, leafy greens and steady complex carbs help even things out.';
    if (preg_match('/happy|good|great|excit|calm|content/', $m)) return "You're glowing — keep enjoying balanced, colourful meals.";
    return 'Balanced meals with fruit, nuts and plenty of water keep you steady.';
}

/* Render the Eat / Home-remedy / Medicine blocks for one symptom. */
function pt_relief_html($name, $sev, $country) {
    $a = pt_symptom_advice($name, $country);
    ob_start(); ?>
    <div class="relief-block"><h5>🍎 Eat</h5><ul><?php foreach ($a['foods'] as $f) echo '<li>' . htmlspecialchars($f) . '</li>'; ?></ul></div>
    <div class="relief-block"><h5>🏠 Home remedy</h5><ul><?php foreach ($a['remedies'] as $r) echo '<li>' . htmlspecialchars($r) . '</li>'; ?></ul></div>
    <div class="relief-block med">
      <h5>💊 Medicine <span class="med-country">(<?php echo htmlspecialchars($country); ?>)</span></h5>
      <?php if ($a['meds']): ?>
        <p><?php echo ((int)$sev <= 2 ? 'If it really bothers you: ' : '') . htmlspecialchars($a['meds']); ?></p>
      <?php else: ?>
        <p class="muted">Usually eased with food &amp; rest — medicine isn't typically needed.</p>
      <?php endif; ?>
      <?php if ((int)$sev >= 4 || !empty($a['doctor'])): ?><p class="see-doctor">⚠️ <?php echo !empty($a['doctor']) ? 'Please have this checked by a doctor.' : 'Severe — please see a doctor rather than self-medicating.'; ?></p><?php endif; ?>
      <p class="med-disclaimer">⚕️ Not a prescription. Always confirm any medicine and dose with a doctor or pharmacist before taking it.</p>
    </div>
    <?php return ob_get_clean();
}

} // function_exists guard
