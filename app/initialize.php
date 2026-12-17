<?php
declare(strict_types=1);

$dailyQuestionAccountId = ensureDailyQuestionAccount($db);

restoreRyuRememberedSession($db);
$user = currentUser($db);
$dailyQuestionStore = dailyQuestionPublishIfDue($db,$dailyQuestionAccountId);
$GLOBALS['daily_question_timezone'] = (string)($dailyQuestionStore['timezone'] ?? 'Asia/Tehran');
if ($user) {
    $activeId = (int)$user['id'];
    
    
    
    $legacyLinked = array_values(array_unique(array_filter(array_map('intval', is_array($_SESSION['linked_accounts'] ?? null) ? $_SESSION['linked_accounts'] : []), static fn($v)=>$v>0)));
    if (count($legacyLinked) === 2 && in_array($activeId, $legacyLinked, true)) {
        $legacyOther = $legacyLinked[0] === $activeId ? $legacyLinked[1] : $legacyLinked[0];
        try {
            $linkCheck = $db->prepare('SELECT COUNT(*) FROM account_links_v2 WHERE user_id IN (?,?) OR linked_user_id IN (?,?)');
            $linkCheck->execute([$activeId,$legacyOther,$activeId,$legacyOther]);
            if ((int)$linkCheck->fetchColumn() === 0) {
                $existsQ = $db->prepare('SELECT COUNT(*) FROM users WHERE id IN (?,?)');
                $existsQ->execute([$activeId,$legacyOther]);
                if ((int)$existsQ->fetchColumn() === 2) {
                    $db->beginTransaction();
                    $db->prepare('INSERT INTO account_links_v2(user_id,linked_user_id) VALUES(?,?),(?,?)')->execute([$activeId,$legacyOther,$legacyOther,$activeId]);
                    $db->commit();
                }
            }
        } catch (Throwable $legacyLinkError) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Ryu legacy account link migration failed: '.$legacyLinkError->getMessage());
        }
    }
    $linkedTarget = linkedAccountId($db,$activeId);
    $_SESSION['linked_accounts'] = $linkedTarget > 0 ? [$activeId,$linkedTarget] : [$activeId];
    if (empty($_COOKIE['ryu_remember']) || !refreshRyuRememberToken($db,(int)$user['id'])) issueRyuRememberToken($db,(int)$user['id']);
}
$page = requestString($_GET, 'page', 'home');

