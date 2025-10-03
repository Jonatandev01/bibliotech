CREATE TABLE IF NOT EXISTS authors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    biography TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS books (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    author_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    isbn TEXT,
    publication_year INTEGER,
    available INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES authors(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS loans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    book_id INTEGER NOT NULL,
    user_name TEXT NOT NULL,
    loan_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    return_date DATETIME,
    status TEXT DEFAULT 'active',
    FOREIGN KEY (book_id) REFERENCES books(id)
);

-- Datos iniciales
INSERT OR IGNORE INTO authors (id, name, biography) VALUES 
(1, 'Gabriel García Márquez', 'Escritor colombiano, Premio Nobel de Literatura 1982'),
(2, 'J.K. Rowling', 'Escritora británica, autora de la saga Harry Potter'),
(3, 'Jorge Luis Borges', 'Escritor argentino, maestro del cuento corto');

INSERT OR IGNORE INTO categories (id, name, description) VALUES 
(1, 'Novela', 'Obras narrativas extensas de ficción'),
(2, 'Fantasía', 'Literatura de género fantástico'),
(3, 'Cuento', 'Narrativa breve');

INSERT OR IGNORE INTO books (id, title, author_id, category_id, isbn, publication_year, available) VALUES
(1, 'Cien años de soledad', 1, 1, '978-0307474728', 1967, 1),
(2, 'Harry Potter y la piedra filosofal', 2, 2, '978-8498383447', 1997, 1),
(3, 'El amor en los tiempos del cólera', 1, 1, '978-0307387738', 1985, 1),
(4, 'Ficciones', 3, 3, '978-0802130303', 1944, 1);