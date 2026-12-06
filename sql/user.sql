CREATE TABLE `TestUser` (
    Uid INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO `TestUser` (Username)
VALUES ('test-user');
