<?php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Book.php';
require_once __DIR__ . '/../src/Author.php';
require_once __DIR__ . '/../src/Category.php';
require_once __DIR__ . '/../src/Loan.php';

use Src\Database;
use Src\Book;
use Src\Author;
use Src\Category;
use Src\Loan;

// Inicializar base de datos y clases
$db = new Database();
$conn = $db->getConnection();
$book = new Book($conn);
$author = new Author($conn);
$category = new Category($conn);
$loan = new Loan($conn);

// Inicializar variables
$action = $_GET['action'] ?? 'list';
$message = '';

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'add_book') {
            $book->create(
                $_POST['title'],
                $_POST['author_id'],
                $_POST['category_id'],
                $_POST['isbn'] ?? null,
                $_POST['publication_year'] ?? null
            );
            $message = "Libro agregado exitosamente";
            $action = 'list';
        } elseif ($action === 'edit_book') {
            $book->update(
                $_POST['id'],
                $_POST['title'],
                $_POST['author_id'],
                $_POST['category_id'],
                $_POST['isbn'] ?? null,
                $_POST['publication_year'] ?? null
            );
            $message = "Libro actualizado exitosamente";
            $action = 'list';
        } elseif ($action === 'delete_book') {
            $book->delete($_POST['id']);
            $message = "Libro eliminado exitosamente";
            $action = 'list';
        } elseif ($action === 'loan_book') {
            if ($loan->create($_POST['book_id'], $_POST['user_name'])) {
                $message = "Préstamo registrado exitosamente";
            } else {
                $message = "Error: El libro no está disponible";
            }
            $action = 'loans';
        } elseif ($action === 'return_book') {
            if ($loan->returnBook($_POST['loan_id'])) {
                $message = "Libro devuelto exitosamente";
            } else {
                $message = "Error al procesar la devolución";
            }
            $action = 'loans';
        } elseif ($action === 'search') {
            $searchTerm = $_POST['search'] ?? '';
            $books = $book->search($searchTerm);
            $action = 'search_results';
        }
    } catch (PDOException $e) {
        $message = $e->getMessage();
        // Mantener en la misma página si hay error
    }
}

// Obtener datos según la acción
if ($action === 'list') {
    $books = $book->getAll();
} elseif ($action === 'add_book' || $action === 'edit_book') {
    $authors = $author->getAll();
    $categories = $category->getAll();
    if ($action === 'edit_book' && isset($_GET['id'])) {
        $currentBook = $book->getById($_GET['id']);
    }
} elseif ($action === 'loans') {
    $activeLoans = $loan->getActiveLoans();
    $availableBooks = $book->getAvailableBooks();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliotech - Gestión de Libros</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        nav {
            background: #f8f9fa;
            padding: 15px 30px;
            border-bottom: 2px solid #e9ecef;
        }
        
        nav a {
            text-decoration: none;
            color: #667eea;
            padding: 10px 20px;
            margin-right: 10px;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
        }
        
        nav a:hover {
            background: #667eea;
            color: white;
        }
        
        .content {
            padding: 30px;
        }
        
        .message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .book-card {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .book-card h3 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .book-info {
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .book-status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .available {
            background: #d4edda;
            color: #155724;
        }
        
        .unavailable {
            background: #f8d7da;
            color: #721c24;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 1em;
            transition: background 0.3s;
            margin-right: 5px;
        }
        
        .btn:hover {
            background: #5568d3;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #495057;
            font-weight: 600;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 1em;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .loan-card {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        th {
            background: #667eea;
            color: white;
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📚 Bibliotech</h1>
            <p>Sistema de Gestión de Biblioteca</p>
        </header>
        
        <nav>
            <a href="?action=list">📖 Todos los Libros</a>
            <a href="?action=add_book">➕ Agregar Libro</a>
            <a href="?action=loans">📋 Préstamos</a>
            <a href="?action=search">🔍 Buscar</a>
        </nav>
        
        <div class="content">
            <?php if (!empty($message)): ?>
                <div class="message <?= strpos($message, 'Error') === 0 ? 'error' : '' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($action === 'list'): ?>
                <h2>Catálogo de Libros</h2>
                <?php foreach ($books as $b): ?>
                    <div class="book-card">
                        <h3><?= htmlspecialchars($b['title']) ?></h3>
                        <p class="book-info"><strong>Autor:</strong> <?= htmlspecialchars($b['author_name']) ?></p>
                        <p class="book-info"><strong>Categoría:</strong> <?= htmlspecialchars($b['category_name']) ?></p>
                        <?php if (!empty($b['isbn'])): ?>
                            <p class="book-info"><strong>ISBN:</strong> <?= htmlspecialchars($b['isbn']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($b['publication_year'])): ?>
                            <p class="book-info"><strong>Año:</strong> <?= htmlspecialchars($b['publication_year']) ?></p>
                        <?php endif; ?>
                        <span class="book-status <?= $b['available'] ? 'available' : 'unavailable' ?>">
                            <?= $b['available'] ? '✓ Disponible' : '✗ Prestado' ?>
                        </span>
                        <div style="margin-top: 15px;">
                            <a href="?action=edit_book&id=<?= $b['id'] ?>" class="btn">Editar</a>
                            <form method="POST" action="?action=delete_book" style="display: inline; background: none; padding: 0;" onsubmit="return confirm('¿Eliminar este libro?')">
                                <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                <button type="submit" class="btn btn-danger">Eliminar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                
            <?php elseif ($action === 'add_book'): ?>
                <h2>Agregar Nuevo Libro</h2>
                <form method="POST" action="?action=add_book">
                    <div class="form-group">
                        <label for="title">Título *</label>
                        <input type="text" id="title" name="title" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="author_id">Autor *</label>
                        <select id="author_id" name="author_id" required>
                            <option value="">Seleccione un autor</option>
                            <?php foreach ($authors as $a): ?>
                                <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Categoría *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Seleccione una categoría</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="isbn">ISBN (opcional)</label>
                        <input type="text" id="isbn" name="isbn" placeholder="Ejemplo: 978-1234567890">
                    </div>
                    
                    <div class="form-group">
                        <label for="publication_year">Año de Publicación</label>
                        <input type="number" id="publication_year" name="publication_year" min="1000" max="<?= date('Y') ?>">
                    </div>
                    
                    <button type="submit" class="btn">Agregar Libro</button>
                    <a href="?action=list" class="btn btn-danger">Cancelar</a>
                </form>
                
            <?php elseif ($action === 'edit_book' && isset($currentBook)): ?>
                <h2>Editar Libro</h2>
                <form method="POST" action="?action=edit_book">
                    <input type="hidden" name="id" value="<?= $currentBook['id'] ?>">
                    
                    <div class="form-group">
                        <label for="title">Título *</label>
                        <input type="text" id="title" name="title" value="<?= htmlspecialchars($currentBook['title']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="author_id">Autor *</label>
                        <select id="author_id" name="author_id" required>
                            <?php foreach ($authors as $a): ?>
                                <option value="<?= $a['id'] ?>" <?= $a['id'] == $currentBook['author_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($a['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Categoría *</label>
                        <select id="category_id" name="category_id" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $c['id'] == $currentBook['category_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="isbn">ISBN (opcional)</label>
                        <input type="text" id="isbn" name="isbn" value="<?= htmlspecialchars($currentBook['isbn'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="publication_year">Año de Publicación</label>
                        <input type="number" id="publication_year" name="publication_year" 
                               value="<?= htmlspecialchars($currentBook['publication_year'] ?? '') ?>" 
                               min="1000" max="<?= date('Y') ?>">
                    </div>
                    
                    <button type="submit" class="btn">Actualizar Libro</button>
                    <a href="?action=list" class="btn btn-danger">Cancelar</a>
                </form>
                
            <?php elseif ($action === 'loans'): ?>
                <h2>Gestión de Préstamos</h2>
                
                <div style="background: #e7f3ff; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                    <h3>Registrar Nuevo Préstamo</h3>
                    <form method="POST" action="?action=loan_book">
                        <div class="form-group">
                            <label for="book_id">Libro Disponible *</label>
                            <select id="book_id" name="book_id" required>
                                <option value="">Seleccione un libro</option>
                                <?php foreach ($availableBooks as $ab): ?>
                                    <option value="<?= $ab['id'] ?>">
                                        <?= htmlspecialchars($ab['title']) ?> - <?= htmlspecialchars($ab['author_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="user_name">Nombre del Usuario *</label>
                            <input type="text" id="user_name" name="user_name" required placeholder="Nombre completo">
                        </div>
                        
                        <button type="submit" class="btn btn-success">Registrar Préstamo</button>
                    </form>
                </div>
                
                <h3>Préstamos Activos</h3>
                <?php if (empty($activeLoans)): ?>
                    <p style="color: #6c757d; font-style: italic;">No hay préstamos activos en este momento.</p>
                <?php else: ?>
                    <?php foreach ($activeLoans as $l): ?>
                        <div class="loan-card">
                            <h4><?= htmlspecialchars($l['book_title']) ?></h4>
                            <p><strong>Autor:</strong> <?= htmlspecialchars($l['author_name']) ?></p>
                            <p><strong>Usuario:</strong> <?= htmlspecialchars($l['user_name']) ?></p>
                            <p><strong>Fecha de préstamo:</strong> <?= date('d/m/Y H:i', strtotime($l['loan_date'])) ?></p>
                            <form method="POST" action="?action=return_book" style="background: none; padding: 0; margin-top: 10px;">
                                <input type="hidden" name="loan_id" value="<?= $l['id'] ?>">
                                <button type="submit" class="btn btn-success">Registrar Devolución</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
            <?php elseif ($action === 'search'): ?>
                <h2>Buscar Libros</h2>
                <div class="search-box">
                    <form method="POST" action="?action=search">
                        <div class="form-group">
                            <label for="search">Buscar por título, autor o categoría</label>
                            <input type="text" id="search" name="search" placeholder="Ingrese su búsqueda..." required>
                        </div>
                        <button type="submit" class="btn">🔍 Buscar</button>
                    </form>
                </div>
                
            <?php elseif ($action === 'search_results'): ?>
                <h2>Resultados de Búsqueda</h2>
                <p style="margin-bottom: 20px;">
                    <a href="?action=search" class="btn">← Nueva Búsqueda</a>
                </p>
                
                <?php if (empty($books)): ?>
                    <p style="color: #6c757d; font-style: italic;">No se encontraron resultados para tu búsqueda.</p>
                <?php else: ?>
                    <p style="color: #6c757d; margin-bottom: 20px;">
                        Se encontraron <?= count($books) ?> resultado(s)
                    </p>
                    <?php foreach ($books as $b): ?>
                        <div class="book-card">
                            <h3><?= htmlspecialchars($b['title']) ?></h3>
                            <p class="book-info"><strong>Autor:</strong> <?= htmlspecialchars($b['author_name']) ?></p>
                            <p class="book-info"><strong>Categoría:</strong> <?= htmlspecialchars($b['category_name']) ?></p>
                            <?php if (!empty($b['isbn'])): ?>
                                <p class="book-info"><strong>ISBN:</strong> <?= htmlspecialchars($b['isbn']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($b['publication_year'])): ?>
                                <p class="book-info"><strong>Año:</strong> <?= htmlspecialchars($b['publication_year']) ?></p>
                            <?php endif; ?>
                            <span class="book-status <?= $b['available'] ? 'available' : 'unavailable' ?>">
                                <?= $b['available'] ? '✓ Disponible' : '✗ Prestado' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>