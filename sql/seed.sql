USE pantry_buddy;

INSERT INTO FoodCategory (Category, Description)
VALUES
('Fruits', 'Apples, Oranges, Bananas, you know the deal'),
('Vegetables', 'Anything you would put in a salad'),
('Dairy', '(almost) Anything from a cow that is not the cow'),
('Meat', 'Beef, chicken, pork, and other meats'),
('Seafood', 'Fish and other fishy items'),
('Carbs', 'Anything that comes from a grain'),
('Snacks', 'guilty pleasures'),
('Beverages', 'Drinks of all flavors and colors');

INSERT INTO Location (Location)
VALUES
('Refrigerator'),
('Freezer'),
('Pantry'),
('Cabinet'),
('Counter');

INSERT INTO Food (FDCID, Calories, FoodName, FoodPic)
VALUES
(171688, 52, 'Apple', NULL),
(169097, 47, 'Orange', NULL),
(170393, 41, 'Carrot', NULL),
(170457, 18, 'Tomato', NULL),
(171477, 165, 'Chicken Breast', NULL),
(171287, 143, 'Egg', NULL),
(23572, 254, 'Ground Beef', NULL),
(171265, 61, 'Milk', NULL),
(170886, 63, 'Yogurt', NULL),
(172818, 266, 'White Bread', NULL),
(168878, 130, 'White Rice', NULL),
(169736, 371, 'Pasta', NULL);

INSERT INTO Recipe (RecipeName, Instructions, CookingTime)
VALUES
('Scrambled Eggs and Toast',
'Beat eggs and cook in a pan over medium heat. Toast bread and serve together.',
10),
('Chicken and Rice',
'Cook rice according to package instructions. Season and cook chicken thoroughly. Serve together.',
30);