<?php
namespace Src;

use PDO;
use PDOException;

class Book {
    private $conn;
    private $table = 'books';

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        $query = "SELECT b.*, a.name as author_name, c.name as category_name
                  FROM {$this->table} b
                  JOIN authors a ON b.author_id = a.id
                  JOIN categories c ON b.category_id = c.id
                  ORDER BY b.title";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $query = "SELECT b.*, a.name as author_name, c.name as category_name
                  FROM {$this->table} b
                  JOIN authors a ON b.author_id = a.id
                  JOIN categories c ON b.category_id = c.id
                  WHERE b.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function create($title, $authorId, $categoryId, $isbn = null, $publicationYear = null) {
        // Si el ISBN está vacío, ponerlo como NULL
        if (empty($isbn)) {
            $isbn = null;
        }
        
        try {
            $query = "INSERT INTO {$this->table} (title, author_id, category_id, isbn, publication_year) 
                      VALUES (:title, :author_id, :category_id, :isbn, :publication_year)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':author_id', $authorId, PDO::PARAM_INT);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindParam(':isbn', $isbn);
            $stmt->bindParam(':publication_year', $publicationYear, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            // Si el error es por ISBN duplicado, lanzar mensaje personalizado
            if (strpos($e->getMessage(), 'UNIQUE constraint failed: books.isbn') !== false) {
                throw new PDOException("Error: El ISBN ya existe en la base de datos. Por favor use otro ISBN o déjelo vacío.");
            }
            throw $e;
        }
    }

    public function update($id, $title, $authorId, $categoryId, $isbn = null, $publicationYear = null) {
        // Si el ISBN está vacío, ponerlo como NULL
        if (empty($isbn)) {
            $isbn = null;
        }
        
        try {
            $query = "UPDATE {$this->table} 
                      SET title = :title, author_id = :author_id, category_id = :category_id, 
                          isbn = :isbn, publication_year = :publication_year 
                      WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':author_id', $authorId, PDO::PARAM_INT);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindParam(':isbn', $isbn);
            $stmt->bindParam(':publication_year', $publicationYear, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'UNIQUE constraint failed: books.isbn') !== false) {
                throw new PDOException("Error: El ISBN ya existe en la base de datos. Por favor use otro ISBN o déjelo vacío.");
            }
            throw $e;
        }
    }

    public function delete($id) {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function search($searchTerm) {
        $query = "SELECT b.*, a.name as author_name, c.name as category_name
                  FROM {$this->table} b
                  JOIN authors a ON b.author_id = a.id
                  JOIN categories c ON b.category_id = c.id
                  WHERE b.title LIKE :search 
                     OR a.name LIKE :search 
                     OR c.name LIKE :search";
        $stmt = $this->conn->prepare($query);
        $searchParam = "%{$searchTerm}%";
        $stmt->bindParam(':search', $searchParam);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function isAvailable($id) {
        $query = "SELECT available FROM {$this->table} WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result && $result['available'] == 1;
    }

    public function setAvailability($id, $available) {
        $query = "UPDATE {$this->table} SET available = :available WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':available', $available, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getAvailableBooks() {
        $query = "SELECT b.*, a.name as author_name, c.name as category_name
                  FROM {$this->table} b
                  JOIN authors a ON b.author_id = a.id
                  JOIN categories c ON b.category_id = c.id
                  WHERE b.available = 1
                  ORDER BY b.title";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>