<?php
/* Shared view helpers. */
if (!function_exists('pt_avatar')) {
    /**
     * Render a user avatar. $avatar is stored on users.avatar as:
     *   "e:🦊"  → an emoji/animal avatar
     *   "f:uploads/avatars/x.png" → an uploaded photo
     *   null/empty → falls back to the first letter of $name
     */
    function pt_avatar($avatar, $name = '', $size = 38) {
        $s = (int) $size;
        $style = "width:{$s}px;height:{$s}px;font-size:" . round($s * 0.52) . "px;";
        if (is_string($avatar) && strncmp($avatar, 'f:', 2) === 0) {
            $src = htmlspecialchars(substr($avatar, 2));
            return "<span class='avatar-pic' style='$style'><img src='$src' alt='avatar'></span>";
        }
        if (is_string($avatar) && strncmp($avatar, 'e:', 2) === 0) {
            return "<span class='avatar-pic emoji' style='$style'>" . htmlspecialchars(substr($avatar, 2)) . "</span>";
        }
        $initial = strtoupper(mb_substr(trim((string)$name) !== '' ? $name : '?', 0, 1));
        return "<span class='avatar-pic initial' style='$style'>" . htmlspecialchars($initial) . "</span>";
    }
}

if (!function_exists('pt_animals')) {
    function pt_animals() {
        return ['🦊','🐰','🐱','🐼','🐨','🦁','🐯','🐸','🐵','🐧','🦄','🐹','🐻','🐷','🐮','🐔','🐙','🦉','🐢','🦋'];
    }
}

if (!function_exists('pt_ago')) {
    /** Relative "time ago" from a datetime string. */
    function pt_ago($ts) {
        $t = strtotime($ts); if (!$t) return '';
        $d = time() - $t;
        if ($d < 45) return 'just now';
        if ($d < 3600) return floor($d / 60) . 'm ago';
        if ($d < 86400) return floor($d / 3600) . 'h ago';
        if ($d < 604800) return floor($d / 86400) . 'd ago';
        return date('M j', $t);
    }
}

if (!function_exists('pt_book_url')) {
    /** A working link for an e-book: the local PDF if it exists, otherwise
        the public-domain source (these titles are all public domain), so
        no link is ever broken. */
    function pt_book_url($filename, $title, $source = null) {
        if (!empty($source)) return $source;                    // curated read-online link
        if ($filename && is_file(__DIR__ . '/../books/' . $filename)) return 'books/' . $filename;
        return 'https://www.gutenberg.org/ebooks/search/?query=' . rawurlencode($title);
    }
}

if (!function_exists('pt_phase')) {
    /** Cycle phase from a 1-based day in the cycle. */
    function pt_phase($day, $avgCycle, $periodLen) {
        if ($day === null || $day < 1) return 'Upcoming';
        $ov = max($periodLen + 2, $avgCycle - 14);
        if ($day <= $periodLen) return 'Menstrual';
        if ($day >= $ov - 1 && $day <= $ov + 1) return 'Ovulation';
        if ($day < $ov - 1) return 'Follicular';
        return 'Luteal';
    }
}

if (!function_exists('pt_productivity')) {
    /** Productive-work suggestions tailored to the cycle phase.
        Returns [emoji, heading, [suggestions...]]. */
    function pt_productivity($phase) {
        $map = [
            'Menstrual' => ['🌙', 'Period week — keep it light', [
                'Do low-effort admin: emails, tidy your to-do list',
                'Batch simple tasks you can do while resting',
                'Journal and plan the month ahead',
                'Prep easy meals in advance so you can rest',
                'Give yourself lighter deadlines this week',
            ]],
            'Follicular' => ['🌱', 'Rising energy — start things', [
                'Kick off a project you have been putting off',
                'Brainstorm and pitch new ideas',
                'Schedule your hardest or most creative work now',
                'Learn something new while energy is high',
            ]],
            'Ovulation' => ['☀️', 'Peak energy — go big', [
                'Book important meetings and presentations',
                'Have the tough conversations — communication peaks',
                'Network and collaborate with others',
                'Tackle your highest-visibility work',
            ]],
            'Luteal' => ['🍂', 'Winding down — finish and tidy', [
                'Do detail work: editing, organising, finishing',
                'Wrap up open tasks before your period',
                'Declutter and prep for a restful period week',
                'Avoid over-committing; protect your energy',
            ]],
            'Upcoming' => ['🔮', 'Log a cycle to unlock tailored picks', [
                'Add your recent periods on the Cycles page',
                'Log today\'s mood and activity',
            ]],
        ];
        return $map[$phase] ?? $map['Upcoming'];
    }
}
