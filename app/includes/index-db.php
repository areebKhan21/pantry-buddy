<?php

function getUser(PDO $db, int $uid): ?array
{
    $statement = $db->prepare('SELECT Username FROM `TestUser` WHERE Uid = :uid');
    $statement->bindValue(':uid', $uid, PDO::PARAM_INT);
    $statement->execute();

    $user = $statement->fetch(PDO::FETCH_ASSOC);

    return $user === false ? null : $user;
}
