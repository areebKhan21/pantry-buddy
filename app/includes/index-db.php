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
    WHERE fi.UID = ? AND fi.amount > 0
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

function flashAndRedirect(string $type, string $text, string $to = 'inventory.php')
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    header('Location: ' . $to, true, 303);
    exit;
}

function validateItemInput(array $in): array
{
    $errors = [];
    $name       = trim((string)($in['name'] ?? ''));
    $category   = (string)($in['category'] ?? '');
    $location   = (string)($in['location'] ?? '');
    $amount     = $in['amount'] ?? '';
    $unit       = trim((string)($in['unit'] ?? ''));
    $purchase   = (string)($in['purchase_date'] ?? '');
    $expiration = (string)($in['expiration_date'] ?? '');
    $favorite   = !empty($in['favorite']) ? 1 : 0;
 
    $validDate = function (string $d): bool {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    };
 
    if ($name === '' || mb_strlen($name) > 150) {
        $errors[] = 'Enter a food name';
    }
    if ($category === '') {
        $errors[] = 'No category selected.';
    }
    if ($location === '') {
        $errors[] = 'No location selected.';
    }
    if (!is_numeric($amount) || (float)$amount <= 0) {
        $errors[] = 'Enter a valid amount.';
    }
    if ($unit === '' || mb_strlen($unit) > 50) {
        $errors[] = 'Enter a unit (oz, g, lbs, etc.).';
    }
    if (!$validDate($purchase) || !$validDate($expiration)) {
        $errors[] = 'Enter valid purchase and expiration dates.';
    } elseif ($expiration < $purchase) {
        $errors[] = 'The expiration date cannot be before the purchase date.';
    }
 
    return [$errors, [
        'name'            => $name,
        'category'        => $category,
        'location'        => $location,
        'amount'          => (float)$amount,
        'unit'            => $unit,
        'purchase_date'   => $purchase,
        'expiration_date' => $expiration,
        'favorite'        => $favorite,
    ]];
}

function lookupId(PDO $db, string $sql, string $value, string $label): int
{
    $statement = $db->prepare($sql);
    $statement->execute([$value]);
    $id = $statement->fetchColumn();
    if ($id === false) {
        throw new InvalidArgumentException("unknown $label");
    }
    return (int)$id;
}

function getOrCreateFoodId(PDO $db, string $name): int
{
    $statement = $db->prepare('SELECT FID FROM Food WHERE FoodName = ?');
    $statement->execute([$name]);
    $fid = $statement->fetchColumn();
    if ($fid !== false) {
        return (int)$fid;
    }

    $statement = $db->prepare('INSERT INTO Food (FoodName, FoodPic, Calories) VALUES (?, ?, ?)');
    $statement->execute([$name, null, 0]);
    return (int)$db->lastInsertId();
}

function addItem(PDO $db, int $userId, array $d): int
{
    $db->beginTransaction();
    try {
        $fid = getOrCreateFoodId($db, $d['name']);
        $cid = lookupId($db, 'SELECT CID FROM FoodCategory WHERE Category = ?', $d['category'], 'category');
        $lid = lookupId($db, 'SELECT LID FROM Location WHERE Location = ?', $d['location'], 'location');
 
        $statement = $db->prepare(
            'INSERT INTO FoodItem
                (UID, FID, CID, LID, PurchaseDate, ExpirationDate, Amount, Unit)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $fid, $cid, $lid, $d['purchase_date'], $d['expiration_date'], $d['amount'], $d['unit']]);
        $iid = (int)$db->lastInsertId();
        if ($d['favorite']) {setFavorite($db, $userId, $iid, 1);}
        $db->commit();
        return $iid;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function setFavorite(PDO $db, int $userId, int $itemId, int $favorited): void
{
    $statement = $db->prepare(
        'UPDATE Status s
        JOIN FoodItem fi ON s.IID = fi.IID
        SET s.Favorited = ?
        WHERE s.IID = ? AND fi.UID = ?'
    );
    $statement->execute([$favorited, $itemId, $userId]);
}

function updateItem(PDO $db, int $userId, int $itemId, array $d): bool
{
    $statement = $db->prepare('SELECT IID FROM FoodItem WHERE IID = ? AND UID = ?');
    $statement->execute([$itemId, $userId]);
    if ($statement->fetchColumn() === false) {
        return false;
    }
 
    $db->beginTransaction();
    try {
        $fid = getOrCreateFoodId($db, $d['name']);
        $cid = lookupId($db, 'SELECT CID FROM FoodCategory WHERE Category = ?', $d['category'], 'category');
        $lid = lookupId($db, 'SELECT LID FROM Location WHERE Location = ?', $d['location'], 'location');
 
        $statement = $db->prepare(
            'UPDATE FoodItem
            SET FID = ?, CID = ?, LID = ?, PurchaseDate = ?, ExpirationDate = ?, Amount = ?, Unit = ?
            WHERE IID = ? AND UID = ?'
        );
        $statement->execute([
            $fid, $cid, $lid,
            $d['purchase_date'], $d['expiration_date'], $d['amount'], $d['unit'],
            $itemId, $userId
        ]);
        $statement = $db->prepare('INSERT IGNORE INTO Status (IID, Favorited, Updated) VALUES (?, 0, NOW())');
        $statement->execute([$itemId]);
        setFavorite($db, $userId, $itemId, $d['favorite']);
        $db->commit();
        return true;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function deleteItem(PDO $db, int $userId, int $itemId): bool
{
    $statement = $db->prepare('DELETE FROM FoodItem WHERE IID = ? AND UID = ?');
    $statement->execute([$itemId, $userId]);
    return $statement->rowCount() > 0;
}

function logConsumption(PDO $db, int $userId, int $itemId, float $amount, string $type): string
{
    $amountStr = number_format($amount, 2, '.', '');
    $db->beginTransaction();
    try {
        $statement = $db->prepare('SELECT Unit FROM FoodItem WHERE IID = ? AND UID = ? FOR UPDATE');
        $statement->execute([$itemId, $userId]);
        $unit = $statement->fetchColumn();
        if ($unit === false) {
            $db->rollBack();
            return 'not_found';
        }
         $statement = $db->prepare('UPDATE FoodItem SET Amount = Amount - ? WHERE IID = ? AND UID = ? AND Amount >= ?');
        $statement->execute([$amountStr, $itemId, $userId, $amountStr]);
        if ($statement->rowCount() !== 1) {
            $db->rollBack();
            return 'too_much';
        }
 
        $statement = $db->prepare('INSERT INTO FoodConsumption (IID, ConsumptionType, Unit, Amount) VALUES (?, ?, ?, ?)');
        $statement->execute([$itemId, $type, $unit, $amountStr]);
 
        $db->commit();
        return 'ok';
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
 
function getConsumptionLog(PDO $db, int $userId): array
{
    $sql = 'SELECT
        fc.FCID AS id,
        fc.`Date` AS date,
        f.FoodName AS name,
        c.Category AS category,
        fc.Amount AS amount,
        fc.Unit AS unit,
        fc.ConsumptionType  AS type
        FROM FoodConsumption fc
        JOIN FoodItem fi ON fi.IID = fc.IID
        JOIN Food f ON f.FID = fi.FID
        JOIN FoodCategory c  ON c.CID = fi.CID
        WHERE fi.UID = ?
        ORDER BY fc.`Date` DESC, fc.FCID DESC';
 
    $statement = $db->prepare($sql);
    $statement->execute([$userId]);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}