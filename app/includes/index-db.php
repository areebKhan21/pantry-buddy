<?php

function getUser(PDO $db, int $uid): ?array
{
    $statement = $db->prepare('SELECT Username FROM `TestUser` WHERE Uid = :uid');
    $statement->bindValue(':uid', $uid, PDO::PARAM_INT);
    $statement->execute();

    $user = $statement->fetch(PDO::FETCH_ASSOC);

    return $user === false ? null : $user;
}

function getItems(PDO $db, int $uid): array
{
    $sql = 'SELECT
        fi.IID AS id,
        f.FoodName AS name,
        fc.Category AS category,
        l.Location AS location,
        fi.PurchaseDate AS purchase_date,
        fi.ExpirationDate AS expiration_date,
        fi.Amount AS amount,
        fi.Unit AS unit,
        s.Favorited AS favorite
    FROM FoodItem fi
    JOIN Food f ON fi.FID = f.FID
    JOIN FoodCategory fc ON fi.CID = fc.CID
    JOIN Location l ON fi.LID = l.LID
    LEFT JOIN Status s ON fi.IID = s.IID
    WHERE fi.UID = ?
    ORDER BY fi.ExpirationDate ASC';

    $statement = $db->prepare($sql);
    $statement->execute([$uid]);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function getCategories(PDO $db): array
{
    $statement = $db->query('SELECT Category FROM FoodCategory ORDER BY Category');
    $result = $statement->fetchAll(PDO::FETCH_COLUMN);
    return $result;
}

function getLocations(PDO $db): array
{
    $statement = $db->query('SELECT Location FROM Location ORDER BY Location');
    $result = $statement->fetchAll(PDO::FETCH_COLUMN);
    return $result;
}