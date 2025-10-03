<?php
namespace Src;

use PDO;
use DateTime;

class Loan {
    private $conn;
    private $table = 'loans';

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function create($bookId, $userName) {
        // Verificar si el libro está disponible
        $bookQuery = "SELECT available FROM books WHERE id = :book_id";
        $bookStmt = $this->conn->prepare($bookQuery);
        $bookStmt->bindParam(':book_id', $bookId, PDO::PARAM_INT);
        $bookStmt->execute();
        $book = $bookStmt->fetch();

        if (!$book || $book['available'] != 1) {
            return false;
        }

        // Crear el préstamo
        $query = "INSERT INTO {$this->table} (book_id, user_name, status) 
                  VALUES (:book_id, :user_name, 'active')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':book_id', $bookId, PDO::PARAM_INT);
        $stmt->bindParam(':user_name', $userName);
        
        if ($stmt->execute()) {
            // Actualizar disponibilidad del libro
            $updateBook = "UPDATE books SET available = 0 WHERE id = :book_id";
            $updateStmt = $this->conn->prepare($updateBook);
            $updateStmt->bindParam(':book_id', $bookId, PDO::PARAM_INT);
            $updateStmt->execute();
            return true;
        }

        return false;
    }

    public function returnBook($loanId) {
        // Obtener información del préstamo
        $query = "SELECT book_id FROM {$this->table} WHERE id = :id AND status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $loanId, PDO::PARAM_INT);
        $stmt->execute();
        $loan = $stmt->fetch();

        if (!$loan) {
            return false;
        }

        // Actualizar el préstamo
        $updateLoan = "UPDATE {$this->table} 
                       SET status = 'returned', return_date = CURRENT_TIMESTAMP 
                       WHERE id = :id";
        $updateStmt = $this->conn->prepare($updateLoan);
        $updateStmt->bindParam(':id', $loanId, PDO::PARAM_INT);
        
        if ($updateStmt->execute()) {
            // Actualizar disponibilidad del libro
            $updateBook = "UPDATE books SET available = 1 WHERE id = :book_id";
            $bookStmt = $this->conn->prepare($updateBook);
            $bookStmt->bindParam(':book_id', $loan['book_id'], PDO::PARAM_INT);
            $bookStmt->execute();
            return true;
        }

        return false;
    }

    public function getAll() {
        $query = "SELECT l.*, b.title as book_title, a.name as author_name
                  FROM {$this->table} l
                  JOIN books b ON l.book_id = b.id
                  JOIN authors a ON b.author_id = a.id
                  ORDER BY l.loan_date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getActiveLoans() {
        $query = "SELECT l.*, b.title as book_title, a.name as author_name
                  FROM {$this->table} l
                  JOIN books b ON l.book_id = b.id
                  JOIN authors a ON b.author_id = a.id
                  WHERE l.status = 'active'
                  ORDER BY l.loan_date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $query = "SELECT l.*, b.title as book_title, a.name as author_name
                  FROM {$this->table} l
                  JOIN books b ON l.book_id = b.id
                  JOIN authors a ON b.author_id = a.id
                  WHERE l.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getLoansByUser($userName) {
        $query = "SELECT l.*, b.title as book_title, a.name as author_name
                  FROM {$this->table} l
                  JOIN books b ON l.book_id = b.id
                  JOIN authors a ON b.author_id = a.id
                  WHERE l.user_name = :user_name
                  ORDER BY l.loan_date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_name', $userName);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>