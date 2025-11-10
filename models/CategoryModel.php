<?php
class CategoryModel {
    private $conn;
    private $table_name = "categories";

    public $id;
    public $name;
    public $slug;
    public $parent_id;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Получить все категории
    public function read() {
        $query = "SELECT c.*, p.name as parent_name 
                  FROM " . $this->table_name . " c 
                  LEFT JOIN " . $this->table_name . " p ON c.parent_id = p.id 
                  ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Получить одну категорию по ID
    public function readOne() {
        $query = "SELECT c.*, p.name as parent_name 
                  FROM " . $this->table_name . " c 
                  LEFT JOIN " . $this->table_name . " p ON c.parent_id = p.id 
                  WHERE c.id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->name = $row['name'];
            $this->slug = $row['slug'];
            $this->parent_id = $row['parent_id'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        return false;
    }

    // Создать категорию
   
public function create() {
    $query = "INSERT INTO " . $this->table_name . " 
              SET name=:name, slug=:slug, parent_id=:parent_id";
    
    $stmt = $this->conn->prepare($query);

    // Очистка данных
    $this->name = htmlspecialchars(strip_tags($this->name));
    $this->slug = htmlspecialchars(strip_tags($this->slug));
    
    // Исправление для parent_id - преобразуем пустую строку в NULL
    if ($this->parent_id === '') {
        $this->parent_id = null;
    } else {
        $this->parent_id = htmlspecialchars(strip_tags($this->parent_id));
    }

    // Привязка параметров
    $stmt->bindParam(":name", $this->name);
    $stmt->bindParam(":slug", $this->slug);
    $stmt->bindParam(":parent_id", $this->parent_id);

    if ($stmt->execute()) {
        return true;
    }
    return false;
}
   
    // Обновить категорию
public function update() {
    $query = "UPDATE " . $this->table_name . " 
              SET name=:name, slug=:slug, parent_id=:parent_id 
              WHERE id=:id";
    
    $stmt = $this->conn->prepare($query);

    // Очистка данных
    $this->name = htmlspecialchars(strip_tags($this->name));
    $this->slug = htmlspecialchars(strip_tags($this->slug));
    $this->id = htmlspecialchars(strip_tags($this->id));
    
    // Исправление для parent_id - преобразуем пустую строку в NULL
    if ($this->parent_id === '') {
        $this->parent_id = null;
    } else {
        $this->parent_id = htmlspecialchars(strip_tags($this->parent_id));
    }

    // Привязка параметров
    $stmt->bindParam(":name", $this->name);
    $stmt->bindParam(":slug", $this->slug);
    $stmt->bindParam(":parent_id", $this->parent_id);
    $stmt->bindParam(":id", $this->id);

    if ($stmt->execute()) {
        return true;
    }
    return false;
}

    // Удалить категорию
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

   // Проверить существование категории
public function exists() {
    $query = "SELECT id FROM " . $this->table_name . " WHERE id = ? LIMIT 1";
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(1, $this->id);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}
}
?>