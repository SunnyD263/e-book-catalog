CREATE TABLE IF NOT EXISTS book (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  author VARCHAR(255) NOT NULL,
  year INT,
  description TEXT,
  rating DECIMAL(2,1)
);

INSERT INTO book (title, author, year, description, rating) VALUES
('Duna', 'Frank Herbert', 1965, 'Kultovní sci-fi o planetě Arrakis a boji o koření.', 5.0),
('Zaklínač: Poslední přání', 'Andrzej Sapkowski', 1993, 'Povídková kniha o zaklínači Geraltovi z Rivie.', 4.5),
('1984', 'George Orwell', 1949, 'Dystopický román o totalitní společnosti.', 5.0);