<?php
declare(strict_types=1);

restoreRyuRememberedSession($db);
$user = currentUser($db);
if ($user && !isAjaxRequest() && requestString($_GET,'page') !== 'message_updates') processRyuPushQueue($db,1);
$flash = takeFlash();
$GLOBALS['viewer'] = $user;
if (requestString($_GET,'page') === 'message_updates') {
    if (!$user) jsonResponse(['ok'=>false,'message'=>'Login required'],401);
    $viewerId = (int)$user['id'];
    if (!rateLimit($db, 'message-poll:'.$viewerId, 40, 60)) {
        jsonResponse(['ok'=>false,'message'=>'Polling rate limited'],429);
    }
    $seed = requestString($_GET,'seed') === '1';
    $afterRaw = requestString($_GET,'after','0');
    $after = ctype_digit($afterRaw) ? min((int)$afterRaw,PHP_INT_MAX) : 0;
    $with = max(0,(int)($_GET['with'] ?? 0));
    $latestQ = $db->prepare('SELECT COALESCE(MAX(id),0) FROM messages WHERE recipient_id=? AND hidden_for_recipient=0');
    $latestQ->execute([$viewerId]);
    $latestIncomingId = (int)$latestQ->fetchColumn();
    $newMessages = [];
    if (!$seed) {
        $mq = $db->prepare('SELECT m.id,m.sender_id,m.recipient_id,m.body,m.encryption_version,m.reply_to_id,m.created_at,u.username,u.display_name,u.avatar,u.role,u.verified,'
            .'parent.id AS reply_message_id,parent.body AS reply_body,parent.encryption_version AS reply_encryption_version,pu.display_name AS reply_sender_name '
            .'FROM messages m JOIN users u ON u.id=m.sender_id LEFT JOIN messages parent ON parent.id=m.reply_to_id LEFT JOIN users pu ON pu.id=parent.sender_id '
            .'WHERE m.recipient_id=? AND m.id>? AND m.hidden_for_recipient=0 AND u.banned=0 '
            .'AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=m.sender_id AND b.blocked_id=m.recipient_id) OR (b.blocker_id=m.recipient_id AND b.blocked_id=m.sender_id)) '
            .'ORDER BY m.id ASC LIMIT 30');
        $mq->execute([$viewerId,$after]);
        $chatKeyCache = [];
        $idsToMarkRead = [];
        foreach ($mq->fetchAll() as $row) {
            $senderId = (int)$row['sender_id'];
            if (!isset($chatKeyCache[$senderId])) $chatKeyCache[$senderId] = messageChatKey($db,$viewerId,$senderId);
            $chatKey = $chatKeyCache[$senderId];
            $plain = decryptStoredChatMessage($db,$row,$viewerId,$senderId,$chatKey);
            $reply = null;
            if (!empty($row['reply_message_id']) && isset($row['reply_body'])) {
                $parentRow = ['id'=>(int)$row['reply_message_id'],'body'=>(string)$row['reply_body'],'encryption_version'=>(int)$row['reply_encryption_version']];
                $parentText = decryptStoredChatMessage($db,$parentRow,$viewerId,$senderId,$chatKey);
                if ($parentText !== '[unreadable]') $reply = ['id'=>(int)$row['reply_message_id'],'sender'=>(string)($row['reply_sender_name'] ?? ''),'text'=>mb_substr($parentText,0,120,'UTF-8')];
            }
            $newMessages[] = ['id'=>(int)$row['id'],'sender_id'=>$senderId,'sender_name'=>(string)$row['display_name'],'username'=>(string)$row['username'],'avatar'=>avatarUrl($row['avatar'] ?? null),'body'=>$plain,'created_at'=>ryuMessageDateTime((string)$row['created_at'],'H:i'),'reply'=>$reply];
            if ($with === $senderId && !isBlockedBetween($db,$viewerId,$senderId)) $idsToMarkRead[] = (int)$row['id'];
        }
        if ($idsToMarkRead) {
            $marks = implode(',',array_fill(0,count($idsToMarkRead),'?'));
            $db->prepare('UPDATE messages SET read_at=CURRENT_TIMESTAMP WHERE recipient_id=? AND id IN ('.$marks.') AND read_at IS NULL')->execute(array_merge([$viewerId],$idsToMarkRead));
        }
    }
    if ($with > 0 && !isBlockedBetween($db,$viewerId,$with)) {
        $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND actor_id=? AND type='message' AND is_read=0")->execute([$viewerId,$with]);
    }
    $nq=$db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0'); $nq->execute([$viewerId]);
    $uq=$db->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id=? AND read_at IS NULL AND hidden_for_recipient=0'); $uq->execute([$viewerId]);
    jsonResponse(['ok'=>true,'seed'=>$seed,'latest_incoming_id'=>$latestIncomingId,'messages'=>$newMessages,
        'notification_count'=>(int)$nq->fetchColumn(),'unread_message_count'=>(int)$uq->fetchColumn()]);
}
