USE pantry_buddy;

CREATE USER IF NOT EXISTS 'pb_app'@'%'
IDENTIFIED BY 'plz_change_me';

GRANT SELECT, INSERT, UPDATE, DELETE
ON pantry_buddy.User
TO 'pb_app'@'%';

GRANT SELECT
ON pantry_buddy.FoodCategory
TO 'pb_app'@'%';

GRANT SELECT, INSERT
ON pantry_buddy.Food
TO 'pb_app'@'%';

GRANT SELECT
ON pantry_buddy.Location
TO 'pb_app'@'%';

GRANT SELECT
ON pantry_buddy.Recipe
TO 'pb_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON pantry_buddy.FoodItem
TO 'pb_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON pantry_buddy.FoodConsumption
TO 'pb_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON pantry_buddy.Status
TO 'pb_app'@'%';

GRANT SELECT
ON pantry_buddy.RecipeIngredient
TO 'pb_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON pantry_buddy.Notifications
TO 'pb_app'@'%';

GRANT SELECT, INSERT, DELETE
ON pantry_buddy.RelatedTo
TO 'pb_app'@'%';

CREATE USER IF NOT EXISTS 'admin'@'%'
IDENTIFIED BY 'plz_change_me2';

GRANT ALL PRIVILEGES
ON pantry_buddy.*
TO 'admin'@'%';
