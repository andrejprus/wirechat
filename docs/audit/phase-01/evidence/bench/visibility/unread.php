<?php

// Raw timing of the unread statements as written, and with the read-date condition as a range.
[$script, $log, $db] = $argv;
$lines = file($log, FILE_IGNORE_NEW_LINES);
$pdo = new PDO('sqlite:'.$db);
$old = '("auth_participant"."conversation_read_at" is null or "wirechat_messages"."created_at" > "auth_participant"."conversation_read_at")';
$new = '"wirechat_messages"."created_at" > coalesce("auth_participant"."conversation_read_at", \'1000-01-01 00:00:00\')';
foreach ($lines as $i => $line) {
    if (! preg_match('/^--- (unread count|total unread)/', $line)) {
        continue;
    }
    $sql = $lines[$i + 1];
    $bindings = json_decode($lines[$i + 2]);
    foreach (['as written' => false, 'all read' => true] as $data => $allRead) {
        $pdo->beginTransaction();
        if ($allRead) {
            $pdo->exec("update wirechat_participants set conversation_read_at = '2027-01-01 00:00:00' where participantable_id = 1");
        }
        foreach (['or' => $sql, 'coalesce' => str_replace($old, $new, $sql)] as $name => $q) {
            $ms = [];
            foreach (range(0, 9) as $n) {
                $t = hrtime(true);
                $s = $pdo->prepare($q);
                $s->execute($bindings);
                $rows = $s->fetchAll(PDO::FETCH_NUM);
                if ($n) {
                    $ms[] = (hrtime(true) - $t) / 1e6;
                }
            }
            sort($ms);
            printf("%-28s %-10s %-8s median %8.2f min %8.2f result %s\n", $line, $data, $name, $ms[4], $ms[0], substr(md5(json_encode($rows)), 0, 8));
        }
        $pdo->rollBack();
    }
}
