<?php
function runMatching($pdo, $newItemId, $type) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$newItemId]);
    $newItem = $stmt->fetch();
    if (!$newItem) return;

    $opposite   = ($type === 'lost') ? 'found' : 'lost';
    $candidates = $pdo->prepare("SELECT * FROM items WHERE type = ? AND status = 'open' AND id != ?");
    $candidates->execute([$opposite, $newItemId]);

    $stopWords = ['a','an','the','is','it','in','at','on','for','to','and','or','with','of','my','i','was','were','been','this','that'];

    foreach ($candidates->fetchAll() as $c) {
        $score = 0;

        if ($newItem['category'] && $c['category'] && strtolower($newItem['category']) === strtolower($c['category']))
            $score += 40;

        if ($newItem['location'] && $c['location']) {
            $a = strtolower(trim($newItem['location']));
            $b = strtolower(trim($c['location']));
            if ($a === $b) $score += 30;
            elseif (str_contains($a, $b) || str_contains($b, $a)) $score += 15;
        }

        if ($newItem['date_occurred'] && $c['date_occurred']) {
            $days = abs(strtotime($newItem['date_occurred']) - strtotime($c['date_occurred'])) / 86400;
            if ($days <= 7) $score += 20;
            elseif ($days <= 30) $score += 10;
        }

        $textA = strtolower($newItem['title'] . ' ' . $newItem['description']);
        $textB = strtolower($c['title'] . ' ' . $c['description']);
        $wA = array_unique(array_filter(preg_split('/\W+/', $textA), fn($w) => strlen($w) > 2 && !in_array($w, $stopWords)));
        $wB = array_unique(array_filter(preg_split('/\W+/', $textB), fn($w) => strlen($w) > 2 && !in_array($w, $stopWords)));
        $score += min(count(array_intersect($wA, $wB)) * 5, 20);

        if ($score >= 40) {
            $lostId  = ($type === 'lost')  ? $newItemId : $c['id'];
            $foundId = ($type === 'found') ? $newItemId : $c['id'];
            $exists  = $pdo->prepare("SELECT id FROM matches WHERE lost_id=? AND found_id=?");
            $exists->execute([$lostId, $foundId]);
            if (!$exists->fetch()) {
                $pdo->prepare("INSERT INTO matches (lost_id,found_id,score) VALUES (?,?,?)")->execute([$lostId,$foundId,$score]);
                if ($score >= 70)
                    $pdo->prepare("UPDATE items SET status='matched' WHERE id IN (?,?)")->execute([$lostId,$foundId]);
            }
        }
    }
}
?>
